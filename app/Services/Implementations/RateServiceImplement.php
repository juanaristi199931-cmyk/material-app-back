<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\RateServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\Rate;
    use App\Support\RuleException;
    use App\Validator\RateValidator;
    use App\Traits\Commons;
    use App\Traits\Generals;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log as FacadesLog;

    class RateServiceImplement implements RateServiceInterface {

        use Commons, Generals;

        private $rate;
        private $validator;

        function __construct(RateValidator $validator){
            $this->rate = new Rate;
            $this->validator = $validator;
        }    

        function list(){
            try {
                $sql = $this->rate
                ->from('rates as r')
                ->select(
                    'r.id',
                    DB::Raw(
                        '(CASE r.movement
                            WHEN "T" THEN "TRASLADO"
                            WHEN "C" THEN "COMPRA"
                            WHEN "V" THEN "VENTA"
                        END) as movement'
                    ),
                    DB::Raw('DATE_FORMAT(r.start_date, "%d/%m/%Y") as startDate'),
                    DB::Raw('DATE_FORMAT(r.final_date, "%d/%m/%Y") as finalDate'),
                    DB::Raw(
                        '(CASE r.movement
                            WHEN "C" THEN ts.name
                            ELSE oy.name 
                        END) as originYard'
                    ),
                    DB::Raw(
                        '(CASE r.movement
                            WHEN "V" THEN tc.name
                            ELSE dy.name
                        END) as destinyYard'
                    ),
                    DB::Raw('COALESCE(m.name, "TODOS") as material'),
                    DB::Raw("DATE_FORMAT(r.created_at, '%d/%m/%Y') as creationDate"),
                    'tcc.name as conveyorCompany',
                    DB::Raw('FORMAT(r.material_price, 2) as materialPrice'),
                    DB::Raw('FORMAT(r.freight_price, 2) as freightPrice'),
                    DB::Raw('FORMAT(r.total_price, 2) as totalPrice'),
                    'r.status',
                    DB::Raw('(r.final_date IS NULL OR r.final_date >= CURDATE()) as inForce'),
                    'uc.name as createdBy',
                    'ua.name as approvedBy',
                    DB::Raw("DATE_FORMAT(r.approved_at, '%d/%m/%Y %H:%i') as approvedAt"),
                    // Quien la creó o la editó no la puede aprobar.
                    DB::Raw('EXISTS (SELECT 1 FROM rate_histories as e WHERE e.rate = r.id AND e.action IN ("C", "U") AND e.user = ' . (int) Auth::id() . ') as own'),
                    // Cambia con cada movimiento: así no se aprueba algo distinto de lo que se vio.
                    DB::Raw('COALESCE((SELECT MAX(h.id) FROM rate_histories as h WHERE h.rate = r.id), 0) as version')
                )
                ->leftJoin('yards as oy', 'r.origin_yard', '=', 'oy.id')
                ->leftJoin('yards as dy', 'r.destiny_yard', '=', 'dy.id')
                ->leftJoin('thirds as ts', 'r.supplier', '=', 'ts.id')
                ->leftJoin('thirds as tc', 'r.customer', '=', 'tc.id')
                ->leftJoin('thirds as tcc', 'r.conveyor_company', '=', 'tcc.id')
                ->leftJoin('materials as m', 'r.material', '=', 'm.id')
                ->leftJoin('users as uc', 'r.created_by', '=', 'uc.id')
                ->leftJoin('users as ua', 'r.approved_by', '=', 'ua.id')
                ->orderBy('r.created_at', 'desc')
                ->get();

                if (count($sql) > 0){
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay tarifas para mostrar',
                                'detail' => 'Aun no ha registrado ninguna tarifa'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar las tarifas',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function create(array $rate){
            try {
                $filled = $this->camelArrayFromModel($this->rate);
                $validation = $this->validate($this->validator, $rate, null, 'registrar', 'tarifa', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $rate = array_merge($filled, $rate);
                DB::transaction(fn () => $this->rate::create([
                    'movement' => $rate['movement'],
                    'origin_yard' => $rate['originYard'],
                    'destiny_yard' => $rate['destinyYard'],
                    'supplier' => $rate['supplier'],
                    'customer' => $rate['customer'],
                    'start_date' => $rate['startDate'],
                    'final_date' => $rate['finalDate'],
                    'material' => $rate['material'],
                    'conveyor_company' => $rate['conveyorCompany'],
                    'material_price' => $rate['materialPrice'],
                    'freight_price' => $rate['freightPrice'],
                    'total_price' => $rate['totalPrice'],
                    'observation' => $rate['observation'],
                    'round_trip' => !empty($rate['roundTrip']) ? $rate['roundTrip'] : 0
                ]));
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Tarifa registrada con éxito',
                            'detail' => 'Queda pendiente de aprobación'
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar la tarifa',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $rate, int $id){
            try {
                $filled = $this->camelArrayFromModel($this->rate);
                $validation = $this->validate($this->validator, $rate, $id, 'actualizar', 'tarifa', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $rate = array_merge($filled, $rate);
                DB::transaction(function () use ($rate, $id) {
                    // Se bloquea para que nadie la apruebe mientras se está cambiando.
                    $sql = $this->rate::lockForUpdate()->findOrFail($id);
                    $sql->movement = $rate['movement'];
                    $sql->origin_yard = $rate['originYard'];
                    $sql->destiny_yard = $rate['destinyYard'];
                    $sql->supplier = $rate['supplier'];
                    $sql->customer = $rate['customer'];
                    $sql->start_date = $rate['startDate'];
                    $sql->final_date = $rate['finalDate'];
                    $sql->material = $rate['material'];
                    $sql->conveyor_company = $rate['conveyorCompany'];
                    $sql->material_price = $rate['materialPrice'];
                    $sql->freight_price = $rate['freightPrice'];
                    $sql->total_price = $rate['totalPrice'];
                    $sql->observation = $rate['observation'];
                    $sql->round_trip = empty($rate['roundTrip']) ? 0 : $rate['roundTrip'];
                    $sql->save();
                });
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Tarifa actualizada con éxito',
                            'detail' => 'Queda pendiente de aprobación'
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (RuleException $e) {
                return $e->toResponse();
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar la tarifa',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $deleted = DB::transaction(fn () => $this->rate::lockForUpdate()->find($id)?->delete());
                if($deleted) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Tarifa eliminada con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar la tarifa',
                                'detail' => 'La tarifa no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (RuleException $e) {
                return $e->toResponse();
            } catch (\Throwable $e) {
                if ($e->getCode() !== "23000") {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar la tarifa',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el registro',
                                'detail' => 'La tarifa se encuentra asociada a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->rate::select(
                    'id',
                    'movement',
                    'origin_yard as originYard',
                    'destiny_yard as destinyYard',
                    'supplier',
                    'customer',
                    DB::Raw("DATE_FORMAT(start_date, '%d/%m/%Y') as startDate"),
                    DB::Raw("DATE_FORMAT(final_date, '%d/%m/%Y') as finalDate"),
                    'material',
                    'conveyor_company as conveyorCompany',
                    DB::Raw('FORMAT(material_price, 2) as materialPrice'),
                    DB::Raw('FORMAT(freight_price,2) as freightPrice'),
                    DB::Raw('FORMAT(total_price, 2) as totalPrice'),
                    'observation',
                    'round_trip as roundTrip'
                )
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
                                'text' => 'La tarifa no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar la tarifa',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>