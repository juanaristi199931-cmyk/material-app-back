<?php
    namespace App\Services\Implementations;

    use DomainException;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\Adjustment;
    use App\Models\Batterie;
    use App\Models\Flue;
    use App\Models\FlueReading;
    use App\Models\Oven;
    use App\Models\OvenReading;
    use App\Models\Production;
    use App\Models\Yard;
    use App\Services\Interfaces\PlantServiceInterface;
    use App\Traits\OvenSupport;

    /** Configuración de cada planta: baterías, hornos, chimeneas, ductos y tomas. Solo las plantas asignadas al usuario. */
    class PlantServiceImplement implements PlantServiceInterface
    {
        use OvenSupport;

        private const TEMPERATURE = 'integer|min:20|max:1600';

        function list(int $yard) {
            try {
                $yards = Yard::whereIn('id', $this->userYards())->orderBy('name')->get();
                if (!$yards->contains('id', $yard)) {
                    $yard = Batterie::whereIn('yard', $yards->pluck('id'))->max('yard') ?? $yards->first()?->id;
                }
                $byName = fn ($a, $b) => strnatcasecmp($a->name, $b->name);
                $batteries = Batterie::where('yard', $yard)->get()->sort($byName);
                $ovens = Oven::whereIn('batterie', $batteries->pluck('id'))->get()->sort($byName);
                $flues = Flue::where('yard', $yard)->get()->sort(fn ($a, $b) => strcmp($a->type, $b->type) ?: strnatcasecmp($a->name, $b->name));

                return response()->json([
                    'data' => [
                        'yards' => $yards->map(fn ($y) => $y->only(['id', 'name']))->values(),
                        'yard' => $yard,
                        'settings' => $this->temperatureSettings($yards->firstWhere('id', $yard)),
                        'batteries' => $batteries->map(fn ($b) => $b->only([
                            'id', 'name', 'description', 'capacity', 'performance', 'cycle_hours', 'temp_min', 'temp_max',
                        ]) + ['active' => (int) $b->active])->values(),
                        'ovens' => $ovens->map(fn ($o) => $o->only(['id', 'name', 'batterie', 'performance', 'flue']) + [
                            'active' => (int) $o->active,
                            'load' => (int) $o->load,
                        ])->values(),
                        'flues' => $flues->map(fn ($f) => $f->only(['id', 'type', 'name', 'chimney', 'temp_min', 'temp_max']) + ['active' => (int) $f->active])->values(),
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                report($e);
                return $this->message('No se pudo cargar la planta', 'Intente de nuevo', Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function saveBatterie(array $data) {
            return $this->save('No se guardó la batería', $data, [
                'id' => 'nullable|integer',
                'yard' => 'required|integer',
                'name' => 'required|string|max:30',
                'description' => 'nullable|string|max:150',
                'capacity' => 'required|numeric|gt:0|max:1000',
                'performance' => 'required|numeric|gt:0|max:100',
                'cycle_hours' => 'nullable|integer|min:1|max:1000',
                'temp_min' => 'nullable|' . self::TEMPERATURE,
                'temp_max' => 'nullable|' . self::TEMPERATURE,
                'active' => 'required|boolean',
            ], function (array $data) {
                $batterie = empty($data['id']) ? new Batterie : $this->ownBatterie($data['id']);
                if (!$this->userYards()->contains($data['yard']) || ($batterie->exists && (int) $batterie->yard !== (int) $data['yard'])) {
                    throw new DomainException('Esa planta no existe o no la tiene asignada.');
                }
                $name = trim($data['name']);
                $min = $data['temp_min'] ?? null;
                $max = $data['temp_max'] ?? null;
                $errors = [];
                if ($name === '' || Batterie::where('yard', $data['yard'])->where('name', $name)->where('id', '!=', $batterie->id ?? 0)->exists()) {
                    $errors[] = 'Ya hay una batería con ese nombre en la planta.';
                }
                if (($min === null) !== ($max === null) || ($min !== null && $min >= $max)) {
                    $errors[] = 'Revise la temperatura mínima y la máxima.';
                }
                if ($batterie->exists && !$data['active'] && Oven::where('batterie', $batterie->id)->where('load', 1)->exists()) {
                    $errors[] = 'Tiene hornos cargados: descárguelos antes de inactivarla.';
                }
                $this->failIf($errors);

                // Los hornos que usaban el rendimiento de la batería siguen usándolo.
                if ($batterie->exists && (float) $batterie->performance !== (float) $data['performance']) {
                    $previous = $batterie->performance;
                    foreach (Oven::where('batterie', $batterie->id)->where('performance', $previous)->lockForUpdate()->get() as $oven) {
                        $oven->forceFill(['performance' => $data['performance']])->save();
                    }
                }
                $batterie->forceFill([
                    'yard' => $data['yard'],
                    'name' => $name,
                    'description' => trim($data['description'] ?? '') ?: null,
                    'capacity' => $data['capacity'],
                    'performance' => $data['performance'],
                    'cycle_hours' => $data['cycle_hours'] ?? null,
                    'temp_min' => $min,
                    'temp_max' => $max,
                    'active' => $data['active'],
                ])->save();
                return 'Batería guardada';
            });
        }

        function deleteBatterie(int $id) {
            return $this->save('No se borró la batería', [], [], function () use ($id) {
                $batterie = $this->ownBatterie($id);
                if (Oven::where('batterie', $id)->exists()) {
                    throw new DomainException("$batterie->name tiene hornos. Bórrelos primero o deje la batería inactiva.");
                }
                $batterie->delete();
                return "$batterie->name borrada";
            });
        }

        function createOvens(array $data) {
            return $this->save('No se agregaron los hornos', $data, [
                'batterie' => 'required|integer',
                'names' => 'required|array|min:1|max:100',
                'names.*' => 'required|string|max:30|distinct:ignore_case',
                'flue' => 'nullable|integer',
            ], function (array $data) {
                $batterie = $this->ownBatterie($data['batterie']);
                $flue = $this->ductOf($batterie, $data['flue'] ?? null);
                $names = array_map('trim', $data['names']);
                $repeated = Oven::where('batterie', $batterie->id)->whereIn('name', $names)->pluck('name');
                if (in_array('', $names, true)) {
                    throw new DomainException('Falta el nombre de un horno.');
                }
                if ($repeated->isNotEmpty()) {
                    throw new DomainException('Ya existen en la batería: ' . $repeated->implode(', ') . '.');
                }
                foreach ($names as $name) {
                    (new Oven)->forceFill([
                        'name' => $name,
                        'batterie' => $batterie->id,
                        'active' => 1,
                        'capacity' => $batterie->capacity,
                        'performance' => $batterie->performance,
                        'flue' => $flue,
                    ])->save();
                }
                return count($names) === 1 ? '1 horno agregado' : count($names) . ' hornos agregados';
            });
        }

        function saveOven(array $data) {
            return $this->save('No se guardó el horno', $data, [
                'id' => 'required|integer',
                'name' => 'required|string|max:30',
                'performance' => 'required|numeric|gt:0|max:100',
                'flue' => 'nullable|integer',
            ], function (array $data) {
                [$ovens, $batteries] = $this->lockOvens([(int) $data['id']]);
                $oven = $ovens->first();
                $name = trim($data['name']);
                if ($name === '' || Oven::where('batterie', $oven->batterie)->where('name', $name)->where('id', '!=', $oven->id)->exists()) {
                    throw new DomainException('Ya hay un horno con ese nombre en la batería.');
                }
                $oven->forceFill([
                    'name' => $name,
                    'performance' => $data['performance'],
                    'flue' => $this->ductOf($batteries[$oven->batterie], $data['flue'] ?? null),
                ])->save();
                return 'Horno guardado';
            });
        }

        function deleteOven(int $id) {
            return $this->save('No se borró el horno', [], [], function () use ($id) {
                [$ovens] = $this->lockOvens([$id]);
                $oven = $ovens->first();
                if ((int) $oven->load === 1 || Production::where('oven', $id)->exists() || Adjustment::where('oven', $id)->exists() || OvenReading::where('oven', $id)->exists()) {
                    throw new DomainException("$oven->name ya tiene cargues registrados. Déjelo inactivo desde el mapa para conservarlos.");
                }
                $oven->delete();
                return "$oven->name borrado";
            });
        }

        function saveFlue(array $data) {
            return $this->save('No se guardó', $data, [
                'id' => 'nullable|integer',
                'yard' => 'required|integer',
                'type' => 'required|in:C,D',
                'name' => 'required|string|max:100',
                'chimney' => 'nullable|integer',
                'temp_min' => 'required|integer|min:20|max:1600',
                'temp_max' => 'required|integer|min:20|max:1600',
                'active' => 'required|boolean',
                'ovens' => 'present|array|max:500',
                'ovens.*' => 'integer|distinct',
            ], function (array $data) {
                $flue = empty($data['id']) ? new Flue : Flue::lockForUpdate()->find($data['id']);
                if (!$flue || !$this->userYards()->contains($data['yard']) || ($flue->exists && (int) $flue->yard !== (int) $data['yard'])) {
                    throw new DomainException('Ese ducto o chimenea no existe o no es de su patio.');
                }
                $name = trim($data['name']);
                $duct = $data['type'] === 'D';
                $errors = [];
                if ((int) $data['temp_min'] >= (int) $data['temp_max']) {
                    $errors[] = 'La temperatura mínima debe ser menor que la máxima.';
                }
                if ($name === '' || Flue::where('yard', $data['yard'])->where('name', $name)->where('id', '!=', $flue->id ?? 0)->exists()) {
                    $errors[] = 'Ya hay otro con ese nombre en el patio.';
                }
                if ($duct && !empty($data['chimney']) && !Flue::where('id', $data['chimney'])->where('yard', $data['yard'])->where('type', 'C')->where('id', '!=', $flue->id ?? 0)->exists()) {
                    $errors[] = 'La chimenea escogida no es de este patio.';
                }
                if ($duct && $flue->exists && Flue::where('chimney', $flue->id)->exists()) {
                    $errors[] = 'Tiene ductos conectados: no puede dejar de ser chimenea.';
                }
                $batteries = Batterie::where('yard', $data['yard'])->pluck('id');
                $ids = $duct ? $data['ovens'] : [];
                if (Oven::whereIn('id', $ids)->whereIn('batterie', $batteries)->count() !== count($ids)) {
                    $errors[] = 'Uno de los hornos no es de este patio.';
                }
                $this->failIf($errors);

                $flue->fill([
                    'yard' => $data['yard'],
                    'type' => $data['type'],
                    'name' => $name,
                    'chimney' => $duct ? ($data['chimney'] ?? null) ?: null : null,
                    'temp_min' => $data['temp_min'],
                    'temp_max' => $data['temp_max'],
                    'active' => $data['active'],
                ])->save();
                foreach (Oven::where('flue', $flue->id)->orWhereIn('id', $ids)->lockForUpdate()->get() as $oven) {
                    $oven->forceFill(['flue' => in_array($oven->id, $ids) ? $flue->id : null]);
                    if ($oven->isDirty()) {
                        $oven->save();
                    }
                }
                return $duct ? 'Ducto guardado' : 'Chimenea guardada';
            });
        }

        function saveSettings(array $data) {
            return $this->save('No se guardó la configuración', $data, [
                'yard' => 'required|integer',
                'ovens' => 'required|boolean',
                'flues' => 'required|boolean',
                'points' => 'present|array|max:20',
                'points.*' => 'integer|min:1|max:500|distinct',
                'alert_hours' => 'nullable|integer|min:0|max:500',
            ], function (array $data) {
                $yard = Yard::whereIn('id', $this->userYards())->lockForUpdate()->find($data['yard']);
                if (!$yard) {
                    throw new DomainException('Esa planta no existe o no la tiene asignada.');
                }

                $yard->forceFill([
                    'oven_temperatures' => $data['ovens'],
                    'flue_temperatures' => $data['flues'],
                    'temperature_points' => collect($data['points'])->map(fn ($p) => (int) $p)->sort()->implode(','),
                    'temperature_alert_hours' => $data['alert_hours'] ?? null,
                ])->save();
                return 'Configuración guardada';
            });
        }

        function deleteFlue(int $id) {
            return $this->save('No se borró', [], [], function () use ($id) {
                $flue = Flue::whereIn('yard', $this->userYards())->lockForUpdate()->find($id);
                if (!$flue) {
                    throw new DomainException('Ese ducto o chimenea no existe o no es de su patio.');
                }
                if (Flue::where('chimney', $id)->exists()) {
                    throw new DomainException("$flue->name tiene ductos conectados.");
                }
                if (FlueReading::where('flue', $id)->exists()) {
                    throw new DomainException("$flue->name tiene temperaturas guardadas. Déjelo inactivo para conservarlas.");
                }
                $flue->delete();
                return "$flue->name borrado";
            });
        }

        private function ownBatterie(int $id): Batterie {
            $batterie = Batterie::whereIn('yard', $this->userYards())->lockForUpdate()->find($id);
            if (!$batterie) {
                throw new DomainException('Esa batería no existe o no es de una planta asignada.');
            }
            return $batterie;
        }

        private function ductOf(Batterie $batterie, ?int $flue): ?int {
            if ($flue && !Flue::where('id', $flue)->where('yard', $batterie->yard)->where('type', 'D')->exists()) {
                throw new DomainException('El ducto escogido no es de esta planta.');
            }
            return $flue ?: null;
        }
    }
?>
