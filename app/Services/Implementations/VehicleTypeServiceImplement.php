<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\VehicleTypeServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\VehicleType;
    use App\Validator\VehicleTypeValidator;
    use App\Traits\Commons;
    
    class VehicleTypeServiceImplement implements VehicleTypeServiceInterface {

        use Commons;

        private $vehicleType;
        private $validator;

        function __construct(VehicleTypeValidator $validator){
            $this->vehicleType = new VehicleType();
            $this->validator = $validator;
        }    

        function list(string $vehicleType, int $displayAll){
            try {
                $vehicleTypes = explode(',', $vehicleType);
                $sql = $this->vehicleType->select('id', 'name', 'code', 'active')
                    ->when($displayAll === 0, function ($query) use ($vehicleTypes) {
                        return $query->where(function ($query) use ($vehicleTypes) {
                            $query->where('active', 1)
                                ->orWhereIn('id', $vehicleTypes);
                        });
                    })
                    ->get();

                if (count($sql) > 0){
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay tipos de vehículo para mostrar',
                                'detail' => 'Aun no ha registrado ningun tipo de vehículo'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los tipos de vehículo',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }


        function create(array $vehicleType){
            try {
                $validation = $this->validate($this->validator, $vehicleType, null, 'registrar', 'tipo de vehículo', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $status = $this->vehicleType::create([
                    'code' => $vehicleType['code'],
                    'name' => $vehicleType['name'],
                    'active' => $vehicleType['active']
                ]);
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Tipo de vehículo registrado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar el tipo de vehículo',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $vehicleType, int $id){
            try {
                $validation = $this->validate($this->validator, $vehicleType, $id, 'actualizar', 'tipo de vehículo', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->vehicleType::find($id);
                if(!empty($sql)) {
                    $sql->name = $vehicleType['name'];
                    $sql->code = $vehicleType['code'];
                    $sql->active = $vehicleType['active'];
                    $sql->save();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Tipo de vehículo actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el tipo de vehículo',
                                'detail' => 'El tipo de vehículo no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el tipo de vehículo',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $sql = $this->vehicleType::find($id);
                if(!empty($sql)) {
                    $deleted = $sql->delete();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Tipo de vehículo eliminado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el tipo de vehículo',
                                'detail' => 'El tipo de vehículo no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                if ($e->getCode() !== "23000") {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el tipo de vehículo',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el tipo de vehículo',
                                'detail' => 'El tipo de vehículo se encuentra asociado a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->vehicleType::select('id', 'code', 'name', 'active')
                            ->where('id', $id)   
                            ->first();
                if(!empty($sql)) {
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El tipo de vehículo no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar el tipo de vehículo',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>