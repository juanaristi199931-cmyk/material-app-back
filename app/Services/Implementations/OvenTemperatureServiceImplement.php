<?php
    namespace App\Services\Implementations;

    use Carbon\Carbon;
    use DomainException;
    use Illuminate\Support\Facades\Auth;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\Batterie;
    use App\Models\Flue;
    use App\Models\FlueReading;
    use App\Models\Oven;
    use App\Models\OvenReading;
    use App\Models\Production;
    use App\Models\User;
    use App\Models\Yard;
    use App\Services\Interfaces\OvenTemperatureServiceInterface;
    use App\Traits\OvenSupport;

    /** Temperaturas de hornos en cocción, chimeneas y ductos. Cada toma se guarda completa o no se guarda. */
    class OvenTemperatureServiceImplement implements OvenTemperatureServiceInterface
    {
        use OvenSupport;

        /** Límites para atajar errores de digitación, no de operación. */
        private const TEMPERATURE = 'numeric|min:20|max:1600';
        private const HISTORY_DAYS = 30;

        function list(int $yard) {
            try {
                $yards = Yard::whereIn('id', $this->userYards())->orderBy('name')->get();
                $batteries = Batterie::whereIn('yard', $yards->pluck('id'))->get();
                if (!$yards->contains('id', $yard)) {
                    $yard = $batteries->pluck('yard')->sort()->last() ?? $yards->first()?->id;
                }
                $settings = $this->temperatureSettings($yards->firstWhere('id', $yard));
                $batteries = $batteries->where('yard', $yard)->sort(fn ($a, $b) => strnatcasecmp($a->name, $b->name))->keyBy('id');
                $ovens = Oven::whereIn('batterie', $batteries->keys())->get()
                    ->sort(fn ($a, $b) => strnatcasecmp($batteries[$a->batterie]->name, $batteries[$b->batterie]->name) ?: strnatcasecmp($a->name, $b->name));
                $productions = Production::whereIn('oven', $ovens->where('load', 1)->pluck('id'))
                    ->where('finalized', 0)->orderByDesc('id')->get()->groupBy('oven');
                $cycles = $ovens->where('load', 1)
                    ->mapWithKeys(fn ($oven) => [$oven->id => $this->openCycle($oven, $productions->get($oven->id, collect()))])->filter();
                $readings = OvenReading::whereIn('production', $cycles->pluck('id'))->orderBy('measured_at')->get()->groupBy('production');

                $flues = Flue::where('yard', $yard)->get()->sort(fn ($a, $b) => strcmp($a->type, $b->type) ?: strnatcasecmp($a->name, $b->name));
                $history = FlueReading::whereIn('flue', $flues->pluck('id'))
                    ->where('measured_at', '>=', Carbon::now($this->timezone)->subDays(self::HISTORY_DAYS)->format('Y-m-d H:i:s'))
                    ->orderByDesc('measured_at')->limit(300)->get();
                $users = User::whereIn('id', $history->pluck('user')->merge($readings->flatten()->pluck('user'))->unique())->pluck('name', 'id');

                return response()->json([
                    'data' => [
                        'now' => Carbon::now($this->timezone)->format('Y-m-d H:i:s'),
                        'settings' => $settings,
                        'yards' => $yards->map(fn ($y) => $y->only(['id', 'name']))->values(),
                        'yard' => $yard,
                        'ovens' => $ovens->map(fn ($oven) => [
                            'id' => $oven->id,
                            'name' => $oven->name,
                            'batterie' => $batteries[$oven->batterie]->name,
                            'temp_min' => $batteries[$oven->batterie]->temp_min,
                            'temp_max' => $batteries[$oven->batterie]->temp_max,
                            'flue' => $oven->flue,
                            'cycle' => isset($cycles[$oven->id]) ? [
                                'date' => $cycles[$oven->id]->date,
                                'time' => $cycles[$oven->id]->time ?? '00:00:00',
                                'readings' => $readings->get($cycles[$oven->id]->id, collect())->map(fn ($r) => [
                                    'id' => $r->id,
                                    'measured_at' => $r->measured_at,
                                    'hours' => (float) $r->hours,
                                    'point' => $r->point,
                                    'temperature' => (float) $r->temperature,
                                    'alert' => $this->temperatureAlert($settings, $batteries[$oven->batterie], $r),
                                    'observation' => $r->observation,
                                    'user' => $users->get($r->user),
                                ])->values(),
                            ] : null,
                        ])->values(),
                        'flues' => $flues->map(fn ($flue) => $flue->only(['id', 'type', 'name', 'chimney', 'temp_min', 'temp_max']) + ['active' => (int) $flue->active])->values(),
                        'history' => $history->map(fn ($r) => [
                            'id' => $r->id,
                            'flue' => $r->flue,
                            'measured_at' => $r->measured_at,
                            'values' => collect([$r->start, $r->middle, $r->end])->map(fn ($v) => $v === null ? null : (float) $v),
                            'observation' => $r->observation,
                            'user' => $users->get($r->user),
                        ]),
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                report($e);
                return $this->message('No se pudieron cargar las temperaturas', 'Intente de nuevo', Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function saveOvens(array $data) {
            return $this->save('No se guardaron las temperaturas', $data, [
                'date' => 'required|date_format:Y-m-d',
                'time' => 'required|date_format:H:i',
                'items' => 'required|array|min:1|max:200',
                'items.*.oven' => 'required|integer|distinct',
                'items.*.temperature' => 'required|' . self::TEMPERATURE,
                'items.*.point' => 'nullable|integer',
                'items.*.observation' => 'nullable|string|max:200',
            ], function (array $data) {
                $at = $this->moment($data['date'], $data['time'], 'la toma');
                $items = collect($data['items'])->keyBy('oven');
                [$ovens, $batteries] = $this->lockOvens($items->keys()->all());
                $settings = Yard::whereIn('id', $batteries->pluck('yard'))->get()->keyBy('id')->map(fn ($yard) => $this->temperatureSettings($yard) + ['name' => $yard->name]);
                foreach ($settings as $setting) {
                    if (!$setting['ovens']) {
                        throw new DomainException("{$setting['name']} no toma temperaturas de hornos.");
                    }
                }
                $productions = Production::whereIn('oven', $ovens->pluck('id'))->where('finalized', 0)
                    ->orderByDesc('id')->get()->groupBy('oven');

                $errors = [];
                $rows = [];
                foreach ($ovens as $oven) {
                    $cycle = (int) $oven->load === 1 ? $this->openCycle($oven, $productions->get($oven->id, collect())) : null;
                    if (!$cycle) {
                        $errors[] = "$oven->name no está en cocción.";
                        continue;
                    }
                    $start = Carbon::parse("$cycle->date " . ($cycle->time ?? '00:00:00'), $this->timezone);
                    if ($at->lt($start)) {
                        $errors[] = "$oven->name se cargó después, el " . $start->format('d/m/Y H:i') . '.';
                        continue;
                    }
                    $item = $items[$oven->id];
                    $point = $item['point'] ?? null;
                    $readings = OvenReading::where('production', $cycle->id)->get();
                    if ($point && !in_array((int) $point, $settings[$batteries[$oven->batterie]->yard]['points'], true)) {
                        $errors[] = "La toma de $point h no se usa en esta planta.";
                    } elseif ($point && $readings->contains('point', $point)) {
                        $errors[] = "$oven->name ya tiene la toma de las $point h.";
                    } elseif ($readings->contains('measured_at', $at->format('Y-m-d H:i:s'))) {
                        $errors[] = "$oven->name ya tiene una toma con esa fecha y hora.";
                    }
                    $rows[] = [
                        'production' => $cycle->id,
                        'oven' => $oven->id,
                        'measured_at' => $at->format('Y-m-d H:i:s'),
                        'hours' => round($start->diffInMinutes($at) / 60, 2),
                        'point' => $point,
                        'temperature' => $item['temperature'],
                        'observation' => trim($item['observation'] ?? '') ?: null,
                        'user' => Auth::id(),
                    ];
                }
                $this->failIf($errors);
                foreach ($rows as $row) {
                    OvenReading::create($row);
                }
                return count($rows) === 1 ? '1 temperatura guardada' : count($rows) . ' temperaturas guardadas';
            });
        }

        function saveFlues(array $data) {
            return $this->save('No se guardaron las temperaturas', $data, [
                'date' => 'required|date_format:Y-m-d',
                'time' => 'required|date_format:H:i',
                'items' => 'required|array|min:1|max:200',
                'items.*.flue' => 'required|integer|distinct',
                'items.*.start' => 'nullable|' . self::TEMPERATURE,
                'items.*.middle' => 'nullable|' . self::TEMPERATURE,
                'items.*.end' => 'nullable|' . self::TEMPERATURE,
                'items.*.observation' => 'nullable|string|max:200',
            ], function (array $data) {
                $at = $this->moment($data['date'], $data['time'], 'la toma')->format('Y-m-d H:i:s');
                $items = collect($data['items'])->keyBy('flue');
                $flues = Flue::whereIn('id', $items->keys())->whereIn('yard', $this->userYards())->lockForUpdate()->get();
                if ($flues->count() !== $items->count()) {
                    throw new DomainException('Uno de los ductos o chimeneas no existe o no es de su patio.');
                }
                $off = Yard::whereIn('id', $flues->pluck('yard'))->where('flue_temperatures', 0)->value('name');
                if ($off) {
                    throw new DomainException("$off no toma temperaturas de ductos ni chimeneas.");
                }
                $repeated = FlueReading::whereIn('flue', $flues->pluck('id'))->where('measured_at', $at)->pluck('flue');

                $errors = [];
                foreach ($flues as $flue) {
                    $item = $items[$flue->id];
                    if (!$flue->active) {
                        $errors[] = "$flue->name está inactivo.";
                    } elseif (!isset($item['start']) && !isset($item['middle']) && !isset($item['end'])) {
                        $errors[] = "$flue->name no tiene ninguna temperatura.";
                    } elseif ($repeated->contains($flue->id)) {
                        $errors[] = "$flue->name ya tiene una toma con esa fecha y hora.";
                    }
                }
                $this->failIf($errors);
                foreach ($flues as $flue) {
                    $item = $items[$flue->id];
                    FlueReading::create([
                        'flue' => $flue->id,
                        'measured_at' => $at,
                        'start' => $item['start'] ?? null,
                        'middle' => $item['middle'] ?? null,
                        'end' => $item['end'] ?? null,
                        'observation' => trim($item['observation'] ?? '') ?: null,
                        'user' => Auth::id(),
                    ]);
                }
                return $flues->count() === 1 ? '1 toma guardada' : $flues->count() . ' tomas guardadas';
            });
        }

        function deleteReading(string $type, int $id) {
            return $this->save('No se borró la temperatura', ['type' => $type], ['type' => 'required|in:oven,flue'], function () use ($type, $id) {
                $reading = $type === 'oven' ? OvenReading::find($id) : FlueReading::find($id);
                $yard = !$reading ? null : ($type === 'oven'
                    ? Batterie::where('id', Oven::where('id', $reading->oven)->value('batterie'))->value('yard')
                    : Flue::where('id', $reading->flue)->value('yard'));
                if (!$yard || !$this->userYards()->contains($yard)) {
                    throw new DomainException('Esa temperatura no existe o no es de su patio.');
                }
                $reading->delete();
                return 'Temperatura borrada';
            });
        }
    }
?>
