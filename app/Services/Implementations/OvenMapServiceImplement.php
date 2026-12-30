<?php
    namespace App\Services\Implementations;

    use Carbon\Carbon;
    use DomainException;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Str;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\Adjustment;
    use App\Models\Batterie;
    use App\Models\Material;
    use App\Models\Oven;
    use App\Models\Production;
    use App\Models\OvenReading;
    use App\Models\Yard;
    use App\Services\Interfaces\OvenMapServiceInterface;
    use App\Traits\OvenSupport;

    /**
     * Mapa de hornos: cargue y descargue por lote.
     * El horno, la producción y los movimientos de inventario se guardan juntos:
     * si un horno del lote no cumple, no se guarda ninguno.
     */
    class OvenMapServiceImplement implements OvenMapServiceInterface
    {
        use OvenSupport;

        function list() {
            try {
                $yards = Yard::whereIn('id', $this->userYards())->orderBy('name')->get();
                $settings = $yards->keyBy('id')->map(fn ($yard) => $this->temperatureSettings($yard));
                $batteries = Batterie::whereIn('yard', $yards->pluck('id'))->get();
                $ovens = Oven::whereIn('batterie', $batteries->pluck('id'))->get();
                $productions = Production::whereIn('oven', $ovens->pluck('id'))
                    ->where('finalized', 0)->orderByDesc('id')->get()->groupBy('oven');
                $temperatures = OvenReading::whereIn('production', $productions->flatten()->pluck('id'))
                    ->orderBy('measured_at')->get()->keyBy('production');

                $byName = fn ($a, $b) => strnatcasecmp($a['name'], $b['name']);
                $data = $batteries->map(function ($batterie) use ($ovens, $productions, $temperatures, $settings, $byName) {
                    $setting = $settings[$batterie->yard];
                    return [
                        'id' => $batterie->id,
                        'name' => $batterie->name,
                        'yard' => $batterie->yard,
                        'active' => (int) $batterie->active,
                        'capacity' => $batterie->capacity,
                        'performance' => $batterie->performance,
                        'cycle_hours' => $batterie->cycle_hours,
                        'ovens' => $ovens->where('batterie', $batterie->id)->map(function ($oven) use ($productions, $temperatures, $setting, $batterie) {
                            $loaded = (int) $oven->load === 1;
                            $cycle = $loaded ? $this->openCycle($oven, $productions->get($oven->id, collect())) : null;
                            $reading = $cycle && $setting['ovens'] ? $temperatures->get($cycle->id) : null;
                            return [
                                'id' => $oven->id,
                                'name' => $oven->name,
                                'active' => (int) $oven->active,
                                'load' => (int) $oven->load,
                                'performance' => $oven->performance,
                                'starting' => $oven->starting,
                                'medium' => $oven->medium,
                                'finished' => $oven->finished,
                                'cycle' => $loaded ? [
                                    'date' => $cycle->date ?? $oven->date,
                                    'time' => $cycle->time ?? $oven->time,
                                    'hours' => $cycle->hours ?? $oven->hours,
                                    'tons' => $cycle->capacity ?? $oven->capacity,
                                    'temperature' => $reading?->temperature,
                                    'alert' => $reading ? $this->temperatureAlert($setting, $batterie, $reading) : false,
                                ] : null,
                            ];
                        })->sort($byName)->values(),
                    ];
                })->sort($byName)->values();

                return response()->json([
                    'data' => [
                        'now' => Carbon::now($this->timezone)->format('Y-m-d H:i:s'),
                        'yards' => $yards->map(fn ($yard) => $yard->only(['id', 'name']))->values(),
                        'batteries' => $data,
                        'materials' => Material::where('active', 1)->where('unit', 'T')->orderBy('name')->get(['id', 'name']),
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                report($e);
                return $this->message('No se pudo cargar el mapa de hornos', 'Intente de nuevo', Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function charge(array $data) {
            return $this->save('No se registró el cargue', $data, [
                'ovens' => 'required|array|min:1|max:200',
                'ovens.*' => 'required|integer|distinct',
                'date' => 'required|date_format:Y-m-d',
                'time' => 'required|date_format:H:i',
                'tons' => 'required|numeric|gt:0|max:1000',
                'hours' => 'required|integer|min:1|max:1000',
                'starting' => 'required|integer',
                'medium' => 'required|integer|different:starting',
                'finished' => 'required|integer|different:starting|different:medium',
            ] + $this->chargeDetailRules(), function (array $data) {
                $start = $this->moment($data['date'], $data['time'], 'cargue');
                $this->checkMaterials([$data['starting'], $data['medium'], $data['finished']]);
                [$ovens, $batteries] = $this->lockOvens($data['ovens']);

                $lastDownloads = Production::whereIn('oven', $ovens->pluck('id'))->where('finalized', 1)
                    ->whereNotNull('date_download')
                    ->selectRaw('oven, MAX(CONCAT(date_download, " ", COALESCE(time_download, "00:00:00"))) as last')
                    ->groupBy('oven')->pluck('last', 'oven');

                $errors = [];
                foreach ($ovens as $oven) {
                    $last = $lastDownloads->get($oven->id);
                    if ((int) $oven->load === 1) {
                        $errors[] = "$oven->name ya está cargado.";
                    } elseif ((int) $oven->active === 2) {
                        $errors[] = "$oven->name está en mantenimiento.";
                    } elseif ((int) $oven->active !== 1) {
                        $errors[] = "$oven->name está inactivo.";
                    } elseif ((int) $batteries[$oven->batterie]->active !== 1) {
                        $errors[] = "La batería de $oven->name está inactiva.";
                    } elseif ($last && $start->lt(Carbon::parse($last, $this->timezone))) {
                        $errors[] = "$oven->name se descargó después, el " . Carbon::parse($last)->format('d/m/Y H:i') . '.';
                    }
                }
                $this->failIf($errors);

                $tons = round((float) $data['tons'], 2);
                $estimated = $start->copy()->addHours((int) $data['hours']);
                foreach ($ovens as $oven) {
                    $values = [
                        'capacity' => $tons,
                        'performance_ton' => round($tons * $oven->performance / 100, 2),
                        'starting' => $data['starting'],
                        'medium' => $data['medium'],
                        'finished' => $data['finished'],
                        'date' => $start->format('Y-m-d'),
                        'time' => $start->format('H:i:s'),
                        'hours' => (int) $data['hours'],
                        'date_download' => $estimated->format('Y-m-d'),
                        'time_download' => $estimated->format('H:i:s'),
                    ];
                    $oven->forceFill($values + ['load' => 1])->save();
                    $production = new Production;
                    $production->forceFill($values + $this->details($data, $this->chargeDetailRules()) + [
                        'oven' => $oven->id,
                        'performance' => $oven->performance,
                        'finalized' => 0,
                        'user' => Auth::id(),
                    ])->save();
                    $this->move($oven, $batteries[$oven->batterie]->yard, $production->id, $start, [
                        ['D', $data['starting'], $tons],
                        ['A', $data['medium'], $tons],
                    ]);
                }
                return $ovens->count() === 1 ? '1 horno cargado' : $ovens->count() . ' hornos cargados';
            });
        }

        function discharge(array $data) {
            return $this->save('No se registró el descargue', $data, [
                'items' => 'required|array|min:1|max:200',
                'items.*.oven' => 'required|integer|distinct',
                'items.*.tons' => 'required|numeric|gt:0|max:1000',
                'date' => 'required|date_format:Y-m-d',
                'time' => 'required|date_format:H:i',
            ] + $this->dischargeDetailRules(), function (array $data) {
                $end = $this->moment($data['date'], $data['time'], 'descargue');
                $produced = collect($data['items'])->pluck('tons', 'oven');
                [$ovens, $batteries] = $this->lockOvens($produced->keys()->all());
                $productions = Production::whereIn('oven', $ovens->pluck('id'))->where('finalized', 0)
                    ->orderByDesc('id')->lockForUpdate()->get()->groupBy('oven');

                $errors = [];
                $cycles = [];
                foreach ($ovens as $oven) {
                    if ((int) $oven->load !== 1) {
                        $errors[] = "$oven->name no está cargado.";
                        continue;
                    }
                    $cycle = $this->openCycle($oven, $productions->get($oven->id, collect())) ?? new Production;
                    $date = $cycle->date ?? $oven->date;
                    $time = $cycle->time ?? $oven->time ?? '00:00:00';
                    if (!$date) {
                        $errors[] = "$oven->name no tiene fecha de cargue.";
                        continue;
                    }
                    $start = Carbon::parse("$date $time", $this->timezone);
                    $charged = (float) ($cycle->capacity ?? $oven->capacity);
                    if ($end->lte($start)) {
                        $errors[] = "$oven->name se cargó el " . $start->format('d/m/Y H:i') . '. El descargue debe ser posterior.';
                    }
                    if (round((float) $produced[$oven->id], 2) > round($charged, 2)) {
                        $errors[] = "$oven->name: no pueden salir " . $produced[$oven->id] . " t si entraron $charged t.";
                    }
                    $cycles[$oven->id] = [$cycle, $start, $charged];
                }
                $this->failIf($errors);

                foreach ($ovens as $oven) {
                    [$cycle, $start, $charged] = $cycles[$oven->id];
                    $tons = round((float) $produced[$oven->id], 2);
                    $materials = [
                        'starting' => $cycle->starting ?? $oven->starting,
                        'medium' => $cycle->medium ?? $oven->medium,
                        'finished' => $cycle->finished ?? $oven->finished,
                    ];
                    $values = $materials + [
                        'capacity' => $charged,
                        'performance_ton' => $tons,
                        'date' => $start->format('Y-m-d'),
                        'time' => $start->format('H:i:s'),
                        'hours' => (int) round($start->diffInMinutes($end) / 60),
                        'date_download' => $end->format('Y-m-d'),
                        'time_download' => $end->format('H:i:s'),
                    ];
                    $cycle->forceFill($values + $this->details($data, $this->dischargeDetailRules()) + [
                        'oven' => $oven->id,
                        'performance' => round($tons / $charged * 100, 2),
                        'finalized' => 1,
                        'user' => Auth::id(),
                    ])->save();
                    // El rendimiento esperado del horno no cambia; el real queda en la producción.
                    $oven->forceFill($values + ['load' => 0])->save();
                    $this->move($oven, $batteries[$oven->batterie]->yard, $cycle->id, $end, [
                        ['D', $materials['medium'], $charged],
                        ['A', $materials['finished'], $tons],
                    ]);
                }
                return $ovens->count() === 1 ? '1 horno descargado' : $ovens->count() . ' hornos descargados';
            });
        }

        /** 1 disponible, 2 mantenimiento, 0 inactivo. */
        function state(array $data) {
            return $this->save('No se cambió el estado', $data, [
                'ovens' => 'required|array|min:1|max:200',
                'ovens.*' => 'required|integer|distinct',
                'active' => 'required|integer|in:0,1,2',
            ], function (array $data) {
                [$ovens, $batteries] = $this->lockOvens($data['ovens']);
                $errors = [];
                foreach ($ovens as $oven) {
                    if ((int) $oven->load === 1) {
                        $errors[] = "$oven->name está cargado: descárguelo primero.";
                    } elseif ((int) $data['active'] === 1 && (int) $batteries[$oven->batterie]->active !== 1) {
                        $errors[] = "La batería de $oven->name está inactiva. Actívela en Plantas y hornos.";
                    }
                }
                $this->failIf($errors);
                foreach ($ovens as $oven) {
                    if ((int) $oven->active !== (int) $data['active']) {
                        $oven->forceFill(['active' => $data['active']])->save();
                    }
                }
                return $ovens->count() === 1 ? 'Estado cambiado' : 'Estado cambiado en ' . $ovens->count() . ' hornos';
            });
        }

        private function move(Oven $oven, int $yard, int $production, Carbon $date, array $lines): void {
            $uuid = md5(Str::uuid());
            foreach ($lines as [$type, $material, $amount]) {
                (new Adjustment)->forceFill([
                    'origin' => 'O',
                    'type' => $type,
                    'yard' => $yard,
                    'material' => $material,
                    'oven' => $oven->id,
                    'amount' => $amount,
                    'date' => $date->format('Y-m-d'),
                    'production' => $production,
                    'uuid' => $uuid,
                ])->save();
            }
        }
    }
?>
