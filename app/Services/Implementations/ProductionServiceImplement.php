<?php
    namespace App\Services\Implementations;
    use Carbon\Carbon;
    use DomainException;
    use App\Services\Interfaces\ProductionServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\Adjustment;
    use App\Models\Oven;
    use App\Models\OvenReading;
    use App\Models\Production;
    use App\Traits\OvenSupport;
    use Illuminate\Support\Facades\Auth;

    class ProductionServiceImplement implements ProductionServiceInterface {

        use OvenSupport;

        private $production;

        function __construct(){
            $this->production = new Production;
        }

        function list() {
            try {
                $sql = $this->production->select(
                    'productions.id',
                    'productions.capacity',
                    'productions.performance',
                    'productions.performance_ton',
                    'productions.oven',
                    'ovens.name as oven_name',
                    'batteries.name as batterie_name',
                    'yards.name as yard_name',
                    'starting_materials.name as starting_name',
                    'medium_materials.name as medium_name',
                    'finished_materials.name as finished_name',
                    'productions.date',
                    'productions.date_download',
                    'productions.time',
                    'productions.time_download',
                    'productions.hours',
                    'productions.finalized',
                    'productions.created_at',
                    'productions.updated_at'
                )
                ->join('ovens', 'productions.oven', '=', 'ovens.id')
                ->join('batteries', 'ovens.batterie', '=', 'batteries.id')
                ->join('yards', 'batteries.yard', '=', 'yards.id')
                ->join('materials as starting_materials', 'productions.starting', '=', 'starting_materials.id')
                ->join('materials as medium_materials', 'productions.medium', '=', 'medium_materials.id')
                ->join('materials as finished_materials', 'productions.finished', '=', 'finished_materials.id')
                ->orderBy('productions.date', 'desc')
                ->get();
        
                $productions = [];
                foreach ($sql as $production) {
                    $prod = [
                        'id' => $production->id,
                        'capacity' => $production->capacity,
                        'created_at' => $production->created_at,
                        'date' => $production->date,
                        'date_download' => $production->date_download,
                        'finalized' => $production->finalized,
                        'finished_name' => $production->finished_name,
                        'hours' => $production->hours,
                        'medium_name' => $production->medium_name,
                        'oven_name' => $production->oven_name,
                        'batterie_name' => $production->batterie_name,
                        'yard_name' => $production->yard_name,
                        'performance' => $production->performance,
                        'performance_ton' => $production->performance_ton,
                        'starting_name' => $production->starting_name,
                        'time' => $production->time,
                        'time_download' => $production->time_download,
                    ];
        
                    $productions[] = $prod;
                }
        
                if (count($sql) > 0) {
                    return response()->json([
                        'data' => $productions
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay producciones para mostrar',
                                'detail' => 'Aun no ha registrado ninguna produccion'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar las producciones',
                            'detail' => $e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        /** Corrige una producción junto con sus movimientos de inventario, su horno y sus temperaturas. */
        function update(array $data, int $id) {
            return $this->save('No se guardó la producción', $data, [
                'date' => 'required|date_format:Y-m-d',
                'time' => 'required|date_format:H:i',
                'capacity' => 'required|numeric|gt:0|max:1000',
                'starting' => 'required|integer',
                'medium' => 'required|integer|different:starting',
                'finished' => 'required|integer|different:starting|different:medium',
                'hours' => 'nullable|integer|min:1|max:1000',
                'date_download' => 'nullable|date_format:Y-m-d',
                'time_download' => 'nullable|date_format:H:i',
                'performance_ton' => 'nullable|numeric|gt:0|max:1000',
            ] + $this->chargeDetailRules() + $this->dischargeDetailRules(), function (array $data) use ($id) {
                [$production, $oven, $movements] = $this->lockProduction($id);
                if (!$movements) {
                    throw new DomainException('Sus movimientos de inventario no están enlazados, así que no se puede corregir desde aquí.');
                }
                $start = $this->moment($data['date'], $data['time'], 'cargue');
                $materials = [(int) $data['starting'], (int) $data['medium'], (int) $data['finished']];
                if ($materials !== [(int) $production->starting, (int) $production->medium, (int) $production->finished]) {
                    $this->checkMaterials($materials);
                }
                $charged = round((float) $data['capacity'], 2);
                if ($production->finalized) {
                    if (empty($data['date_download']) || empty($data['time_download']) || empty($data['performance_ton'])) {
                        throw new DomainException('Faltan los datos del descargue.');
                    }
                    $end = $this->moment($data['date_download'], $data['time_download'], 'descargue');
                    $produced = round((float) $data['performance_ton'], 2);
                    if ($end->lte($start)) {
                        throw new DomainException('El descargue debe ser posterior al cargue.');
                    }
                    if ($produced > $charged) {
                        throw new DomainException("No pueden salir $produced t si entraron $charged t.");
                    }
                    $hours = (int) round($start->diffInMinutes($end) / 60);
                    $performance = round($produced / $charged * 100, 2);
                } else {
                    if (empty($data['hours'])) {
                        throw new DomainException('Faltan las horas estimadas.');
                    }
                    $hours = (int) $data['hours'];
                    $end = $start->copy()->addHours($hours);
                    $performance = $production->performance;
                    $produced = round($charged * $performance / 100, 2);
                }

                foreach (OvenReading::where('production', $id)->get() as $reading) {
                    $measured = Carbon::parse($reading->measured_at, $this->timezone);
                    if ($measured->lt($start) || ($production->finalized && $measured->gt($end))) {
                        throw new DomainException('Hay temperaturas tomadas por fuera de esas fechas. Corríjalas primero.');
                    }
                    $reading->forceFill(['hours' => round($start->diffInMinutes($measured) / 60, 2)])->save();
                }

                $values = [
                    'capacity' => $charged,
                    'performance_ton' => $produced,
                    'starting' => $materials[0],
                    'medium' => $materials[1],
                    'finished' => $materials[2],
                    'date' => $start->format('Y-m-d'),
                    'time' => $start->format('H:i:s'),
                    'hours' => $hours,
                    'date_download' => $end->format('Y-m-d'),
                    'time_download' => $end->format('H:i:s'),
                ];
                if ($this->isCurrent($production, $oven)) {
                    $oven->forceFill($values)->save();
                }
                $rules = $this->chargeDetailRules() + ($production->finalized ? $this->dischargeDetailRules() : []);
                $production->forceFill($values + $this->details($data, $rules) + ['performance' => $performance])->save();
                $lines = [
                    [$materials[0], $charged, $values['date']],
                    [$materials[1], $charged, $values['date']],
                    [$materials[1], $charged, $values['date_download']],
                    [$materials[2], $produced, $values['date_download']],
                ];
                foreach ($movements as $index => $movement) {
                    [$material, $amount, $date] = $lines[$index];
                    $movement->forceFill(['material' => $material, 'amount' => $amount, 'date' => $date])->save();
                }
                return 'Producción corregida';
            });
        }

        /** Borra la producción y sus movimientos. Si el horno seguía cargado con ella, queda vacío. */
        function delete(int $id) {
            return $this->save('No se borró la producción', [], [], function () use ($id) {
                [$production, $oven, $movements] = $this->lockProduction($id);
                $movements = $movements ?? $this->previousMovements($production);
                if (!$movements) {
                    throw new DomainException('No se encontraron sus movimientos de inventario completos.');
                }
                foreach ($movements as $movement) {
                    $movement->delete();
                }
                if ($this->isCurrent($production, $oven)) {
                    $oven->forceFill(['load' => 0])->save();
                }
                $production->delete();
                return 'Producción y movimientos borrados';
            });
        }

        /** Producción, horno y movimientos enlazados en orden: cargue y, si terminó, descargue. Null si no están completos. */
        private function lockProduction(int $id): array {
            // Primero el horno, en el mismo orden que el mapa, para que no se bloqueen entre sí.
            $oven = Oven::lockForUpdate()->find(Production::where('id', $id)->value('oven'));
            $production = Production::lockForUpdate()->find($id);
            if (!$production || !$oven) {
                throw new DomainException('La producción ya no existe. Actualice la lista.');
            }
            $movements = Adjustment::where('production', $id)->orderBy('id')->get();
            $complete = $movements->pluck('type')->implode('') === ($production->finalized ? 'DADA' : 'DA');
            return [$production, $oven, $complete ? $movements->all() : null];
        }

        private function isCurrent(Production $production, Oven $oven): bool {
            return !$production->finalized && (int) $oven->load === 1 && $oven->date === $production->date;
        }

        /** Las producciones anteriores al mapa se reconocen por usuario, fecha y horno. */
        private function previousMovements(Production $production): ?array {
            $all = [];
            foreach ([$production->date, $production->date_download] as $date) {
                $uuid = md5(Auth::id() . '/' . Carbon::parse($date)->format('m-d-Y') . '/' . $production->oven);
                $found = Adjustment::where('uuid', $uuid)->get();
                if ($found->count() !== 2) {
                    return null;
                }
                $all = array_merge($all, $found->all());
            }
            return $all;
        }

        function get(int $id){
            try {
                $sql = $this->production::select(
                    'productions.id',
                    'productions.capacity',
                    'productions.performance',
                    'productions.performance_ton',                    
                    'productions.oven',
                    'ovens.name as oven_name',
                    'productions.starting',
                    'starting_materials.name as starting_name',
                    'productions.medium',
                    'medium_materials.name as medium_name',
                    'productions.finished',
                    'finished_materials.name as finished_name',
                    'productions.date',
                    'productions.date_download',
                    'productions.time',
                    'productions.time_download',
                    'productions.hours',
                    'productions.finalized',
                    'productions.created_at',
                    'productions.updated_at',
                    ...array_map(
                        fn ($column) => "productions.$column",
                        array_keys($this->chargeDetailRules() + $this->dischargeDetailRules())
                    )
                )
                ->join('ovens', 'productions.oven', '=', 'ovens.id')
                ->join('materials as starting_materials', 'productions.starting', '=', 'starting_materials.id')
                ->join('materials as medium_materials', 'productions.medium', '=', 'medium_materials.id')
                ->join('materials as finished_materials', 'productions.finished', '=', 'finished_materials.id')
                ->where('productions.id', $id)
                ->first();
        
                if(!empty($sql)) {
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'La producción no existe',
                                'detail' => 'Por favor, recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar la producción',
                            'detail' => $e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
        
    }
?>