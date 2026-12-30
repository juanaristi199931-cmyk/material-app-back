<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\ProductionServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\Production;
    use App\Models\Adjustment;
    use App\Models\Oven;
    use App\Models\Yard;
    use App\Validator\ProductionValidator;
    use App\Traits\Commons;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Log;
    
    class ProductionServiceImplement implements ProductionServiceInterface {

        use Commons;

        private $production;
        private $validator;

        function __construct(ProductionValidator $validator){
            $this->production = new Production;
            $this->validator = $validator;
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
        
        


        function create(array $production){
            try {
                $validation = $this->validate($this->validator, $production, null, 'registrar', 'produccion', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $production['user'] = Auth::id();
                $status = $this->production::create([                    
                    'capacity' => $production['capacity'],
                    'performance' => $production['performance'],
                    'performance_ton' => $production['performance_ton'],                    
                    'oven' => $production['oven'],
                    'starting' => $production['starting'],
                    'medium' => $production['medium'],
                    'finished' => $production['finished'],
                    'date' => $production['date'],
                    'date_download' => $production['date_download'],
                    'time' => $production['time'],
                    'time_download' => $production['time_download'],
                    'hours' => $production['hours'],
                    'finalized' => $production['finalized'],
                    'user' => $production['user']
                                        
                ]);
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Produccion registrada con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar la Produccion',
                            'detail' => $e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $production, int $id){
            try {
                $validation = $this->validate($this->validator, $production, $id, 'actualizar', 'produccion', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->production::find($id);
                if(!empty($sql)) {
                    $sql->capacity = $production['capacity'];
                    $sql->performance = $production['performance'];
                    $sql->performance_ton = $production['performance_ton'];                    
                    $sql->oven = $production['oven'];
                    $sql->starting = $production['starting'];
                    $sql->medium = $production['medium'];
                    $sql->finished = $production['finished'];
                    $sql->date = $production['date'];
                    $sql->date_download = $production['date_download'];
                    $sql->time = $production['time'];
                    $sql->time_download = $production['time_download'];
                    $sql->hours = $production['hours'];
                    $sql->finalized = $production['finalized'];
                    $sql->save();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Produccion actualizada con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar la produccion',
                                'detail' => 'La produccion no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar la produccion',
                            'detail' => $e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }   

        function delete(int $id) {
            try {
                // Buscar la producción por ID
                $production = $this->production::find($id);
            
                // Verificar si existe la producción
                if (!empty($production)) {
                    // Generar el UUID para date y date_download
                    $now = new \DateTime($production->date);
                    $uuid1 = md5(Auth::id() . '/' . $now->format("m-d-Y") . '/' . $production->oven);
                
                    $nowDownload = new \DateTime($production->date_download);
                    $uuid2 = md5(Auth::id() . '/' . $nowDownload->format("m-d-Y") . '/' . $production->oven);
                
                    // Buscar los registros en adjustments con los UUIDs generados
                    $adjustments1 = Adjustment::where('uuid', $uuid1)->get();
                    $adjustments2 = Adjustment::where('uuid', $uuid2)->get();
                
                    // Validar que ambos UUIDs traigan los registros correctos
                    if ($adjustments1->count() != 2 || $adjustments2->count() != 2) {
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'Advertencia al eliminar la producción',
                                    'detail' => 'No se encontraron los ajustes correspondientes para eliminar.'
                                ]
                            ]
                        ], Response::HTTP_BAD_REQUEST);
                    }
                
                    // Eliminar los registros encontrados en adjustments
                    $adjustments1->each(function ($adjustment) {
                        $adjustment->delete(); // Aquí eliminamos correctamente el ajuste
                    });
                
                    $adjustments2->each(function ($adjustment) {
                        $adjustment->delete(); // Aquí también eliminamos correctamente el ajuste
                    });
                
                    // Eliminar la producción
                    $production->delete();
                
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Producción y ajustes eliminados con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar la producción',
                                'detail' => 'La producción no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                // Loguear el error con detalles
                Log::error('Error al eliminar la producción', [
                    'exception' => $e,
                    'production_id' => $id,
                    'message' => $e->getMessage(),
                    'code' => $e->getCode()
                ]);
            
                // Si ocurre un error
                if ($e->getCode() !== "23000") {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar la producción',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el registro',
                                'detail' => 'La producción se encuentra asociada a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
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
                    'productions.updated_at'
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