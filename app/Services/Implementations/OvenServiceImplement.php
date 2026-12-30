<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\OvenServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Traits\Commons;
    use App\Models\Oven;
    use App\Models\Production;
    use App\Validator\OvenValidator;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Log;

    class OvenServiceImplement implements OvenServiceInterface {

        use Commons;

        private $oven;
        private $validator;

        function __construct(OvenValidator $validator){
            $this->oven = new Oven;
            $this->validator = $validator;
        }

        function list() {
            try {
                $sql = $this->oven->select(
                    'ovens.id as oven_id', // Alias para la columna id de ovens
                    'ovens.id', // Columna id original
                    'ovens.name',
                    'ovens.active',
                    'ovens.capacity',
                    'ovens.performance',
                    'ovens.starting',
                    'ovens.medium',
                    'ovens.finished',
                    'ovens.load',
                    'ovens.date',
                    'ovens.time',
                    'ovens.hours',
                    'productions.date_download',
                    'productions.time_download',
                    'productions.performance_ton',
                    'ovens.batterie'
                )
                ->join('productions', 'ovens.id', '=', 'productions.oven') // Asegúrate de que 'oven_id' es el campo correcto en tu tabla productions
                ->orderBy('productions.date', 'desc') // Ordena por fecha de forma descendente
                ->get();
                
                if (count($sql) > 0) {
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay hornos para mostrar',
                                'detail' => 'Aun no ha registrado ninguna horno'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los hornos',
                            'detail' => $e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function create(array $oven){
            try {
                $validation = $this->validate($this->validator, $oven, null, 'registrar', 'horno', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $status = $this->oven::create([
                    'name' => $oven['name'],
                    'active' => $oven['active'],
                    'batterie' => $oven['batterie'],
                    'capacity' => $oven['capacity'],
                    'performance' => $oven['performance'],                    
                ]);
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Horno registrado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar el horno',
                            'detail' => $e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $oven){
            try {
                // Validación
                $validation = $this->validate($this->validator, $oven, $oven['id'], 'actualizar', 'horno', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $oven['user'] = Auth::id();
                // Ahora 'oven' ya tiene el horno a actualizar, así que no es necesario buscarlo
                $sql = $this->oven::find($oven['id']);
                if (!empty($sql)) {
                    $oldLoad = $sql->load;        
                    // Actualizamos el horno con los datos nuevos
                    $sql->name = $oven['name'];
                    $sql->active = $oven['active'];
                    $sql->batterie = $oven['batterie'];
                    $sql->capacity = $oven['capacity'];
                    $sql->performance = $oven['performance'];
                    $sql->performance_ton = $oven['performance_ton'];
                    $sql->starting = $oven['starting'];
                    $sql->medium = $oven['medium'];
                    $sql->finished = $oven['finished'];
                    $sql->load = $oven['load'];
                    $sql->date = $oven['date'];
                    $sql->time = $oven['time'];
                    $sql->hours = $oven['hours'];
                    $sql->date_download = $oven['date_download'];
                    $sql->time_download = $oven['time_download'];   
                    $sql->save();

                    // Si ha cambiado el valor de 'load', entonces actualizamos o creamos un registro en 'production'
                    if ($oldLoad != $oven['load']) {
                        $production = Production::where('oven', $oven['id'])
                                                ->where('finalized', 0)
                                                ->where('date', $oven['date'])
                                                ->first();          
                        
                        if ($production) {
                            // Si existe, actualiza el registro
                            $production->capacity = $oven['capacity'];
                            $production->performance = $oven['performance'];
                            $production->performance_ton = $oven['performance_ton'];                            
                            $production->oven = $oven['id'];
                            $production->starting = $oven['starting'];
                            $production->medium = $oven['medium'];
                            $production->finished = $oven['finished'];
                            $production->date = $oven['date'];
                            $production->date_download = $oven['date_download'];
                            $production->time = $oven['time'];
                            $production->time_download = $oven['time_download'];
                            $production->hours = $oven['hours'];                            
                            $production->finalized = 1;
                            $production->user = $oven['user'];
                            $production->save();
                        } else {
                            // Si no existe, crea un nuevo registro en production con el user_id proporcionado
                            Production::create([
                                'oven' => $oven['id'],
                                'capacity' => $oven['capacity'],
                                'performance' => $oven['performance'],
                                'performance_ton' => $oven['performance_ton'],
                                'starting' => $oven['starting'],
                                'medium' => $oven['medium'],
                                'finished' => $oven['finished'],
                                'date' => $oven['date'],
                                'date_download' => $oven['date_download'],
                                'time' => $oven['time'],
                                'time_download' => $oven['time_download'],
                                'hours' => $oven['hours'],
                                'finalized' => 0,   
                                'user' => $oven['user']
                            ]);
                        }
                    }
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Horno actualizado con éxito.',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el horno',
                                'detail' => 'El horno no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el horno',
                            'detail' => $e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $sql = $this->oven::find($id);
                if(!empty($sql)) {
                    $deleted = $sql->delete();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Horno eliminado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el horno',
                                'detail' => 'El horno no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                if ($e->getCode() !== "23000") {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el horno',
                                'detail' => $e->getMessage()
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el registro',
                                'detail' => 'El horno se encuentra asociada a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                /*$sql = $this->batterie::select(
                    'id',
                    'description',
                    'batterie',
                    'capacity',
                    'performance',
                    'starting',
                    'medium',
                    'finished',
                    'load',
                    'date',
                    'time',
                    'hours',
                    'date_download',
                    'time_download',
                    'performance_ton',
                    'active')->where('id', $id)
                            ->first();
                if(!empty($sql)) {
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El horno no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }*/
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar el horno',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>