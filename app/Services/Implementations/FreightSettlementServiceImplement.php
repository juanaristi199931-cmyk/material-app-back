<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\FreightSettlementServiceInterface;
    use App\Support\YardAccess;
    use Symfony\Component\HttpFoundation\Response;
    use App\Validator\SettlementAditionalInformationValidator;
    use App\Models\{ Ticket, Settlement, Movement };
    use App\Traits\{ Commons, Settlements };
    use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

    class FreightSettlementServiceImplement implements FreightSettlementServiceInterface {

        use Commons, Settlements;

        private $ticket;
        private $settlement;
        private $movement;
        private $validator;

        function __construct(SettlementAditionalInformationValidator $validator){
            $this->ticket = new Ticket;
            $this->settlement = new Settlement;
            $this->movement = new Movement;
            $this->validator =  $validator;
        }    

        function list () {
            try {
                $settlement = $this->settlement::from('settlements as s')
                    ->select(
                        's.id as id',
                        's.consecutive as consecutive',
                        DB::Raw('DATE_FORMAT(s.date, "%d/%m/%Y") as date'),
                        DB::Raw('CONCAT(t.nit, " / ", t.name) as third'),
                        DB::Raw('FORMAT(s.subtotal_settlement, 2) as subtotalSettlement'),
                        DB::Raw('FORMAT(s.iva_subtotal, 2) as iva'),
                        DB::Raw('FORMAT(s.retentions, 2) as retentions'),
                        DB::Raw('FORMAT(s.ica_retentions, 2) as ICARetentions'),
                        DB::Raw('FORMAT(s.total_settle, 2) as totalSettle'),
                        's.invoice as invoice',
                        's.internal_document as internalDocument'
                    )
                    ->leftJoin('thirds as t', 's.third', 't.id')
                    ->where('s.type', 'F')
                    ->orderBy('s.date', 'DESC')
                    ->get();
                if (count($settlement) > 0) {
                    return response()->json([
                        'data' => $settlement
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay liquidaciones de flete para mostrar',
                                'detail' => 'Aún no se ha realizado ninguna liquidación'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar las liquidaciones',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function getTickets(string $startDate, string $finalDate, int $conveyorCompany){
            try {
                $transferTickets = $this->ticket::from('tickets as t1')
                ->select(
                    't1.id as id',
                    DB::raw('"TRASLADO" as typeName'),
                    DB::raw('"T" as type'),
                    DB::raw('DATE_FORMAT(t1.date, "%d/%m/%Y") as date'),
                    't1.referral_number as referralNumber',
                    't2.receipt_number as receiptNumber',
                    'm.name as material',
                    'tcc.name as conveyorCompany',
                    'oy.name as originYard',
                    'dy.name as destinyYard',
                    DB::raw('IF(m.unit = "U", 1, FORMAT(t1.net_weight, 2)) as netWeight'),
                    DB::raw('IF(m.unit = "U", 0, t2.net_weight) as auxNetWeight'),
                    DB::raw('FORMAT(COALESCE(r.freight_price, 0), 2) as freightPrice'),
                    'm.unit as materialUnit',
                    DB::raw('IF(t1.round_trip = 0, t2.round_trip, t1.round_trip) as roundTrip'),
                    DB::raw('FORMAT(COALESCE(r.freight_price, 0) * IF(m.unit = "U", 1, t1.net_weight), 2) as netPrice')
                )
                ->join('tickets as t2', function($join) {
                    $join->on('t1.referral_number', 't2.referral_number')
                        ->where('t2.type', 'R');
                })
                ->join('thirds as tcc', 't1.conveyor_company', 'tcc.id')
                ->join('materials as m', 't1.material', 'm.id')
                ->join('yards as oy', 't1.origin_yard', 'oy.id')
                ->join('yards as dy', 't1.destiny_yard', 'dy.id')
                ->leftJoin('rates as r', function($join) {
                    $join->on('t1.type', DB::raw('IF(r.movement = "T", "D", "")'));
                    $join->on('t1.origin_yard', 'r.origin_yard');
                    $join->on('t1.destiny_yard', 'r.destiny_yard');
                    $join->whereRaw('(t1.material = r.material OR r.material IS NULL)');
                    $join->whereRaw('(t1.conveyor_company = r.conveyor_company OR r.conveyor_company IS NULL)');
                    $join->on(DB::Raw('IF(t1.round_trip = 0, t2.round_trip, t1.round_trip)'), 'r.round_trip');
                    $join->on('t1.date', '>=', 'r.start_date');
                    $join->whereRaw('t1.date <= COALESCE(r.final_date, CURDATE())');
                    $join->whereRaw('r.id = (
                        SELECT r2.id 
                        FROM rates as r2 
                        WHERE t1.type = IF(r2.movement = "T", "D", "") 
                        AND t1.origin_yard = r2.origin_yard 
                        AND t1.destiny_yard = r2.destiny_yard 
                        AND (t1.material = r2.material OR r2.material IS NULL)
                        AND (t1.conveyor_company = r2.conveyor_company OR r2.conveyor_company IS NULL)
                        AND IF(t1.round_trip = 0, t2.round_trip, t1.round_trip) = r2.round_trip 
                        AND t1.date >= r2.start_date 
                        AND t1.date <= COALESCE(r2.final_date, CURDATE())
                        ORDER BY
                            r2.start_date DESC, 
                            (r2.conveyor_company IS NOT NULL) DESC,
                            (r2.material IS NOT NULL) DESC,
                            COALESCE(r2.final_date, CURDATE()) ASC,
                            r2.id DESC
                        LIMIT 1
                    )');
                })
                ->where('t1.type', 'D')
                ->whereNull('t1.freight_settlement')
                ->where('t1.conveyor_company', $conveyorCompany)
                ->whereBetween('t1.date', [$startDate, $finalDate]);
                
                $saleTickets = $this->ticket::from('tickets as t')
                ->select(
                    't.id as t',
                    DB::raw('"VENTA" as typeName'),
                    DB::raw('"V" as type'),
                    DB::raw('DATE_FORMAT(t.date, "%d/%m/%Y") as date'),
                    't.referral_number as referralNumber',
                    't.receipt_number as receiptNumber',
                    'm.name as material',
                    'tcc.name as conveyorCompany',
                    'oy.name as originYard',
                    'tc.name as destinyYard',
                    DB::raw('IF(m.unit = "U", 1, FORMAT(t.net_weight, 2)) as netWeight'),
                    DB::raw('0 as auxNetWeight'),
                    DB::raw('FORMAT(COALESCE(r.freight_price, 0), 2) as freightPrice'),
                    'm.unit as materialUnit',
                    DB::raw('0 as roundTrip'),
                    DB::raw('FORMAT(COALESCE(r.freight_price, 0) * IF(m.unit = "U", 1, t.net_weight), 2) as netPrice')
                )
                ->join('thirds as tcc', 't.conveyor_company', 'tcc.id')
                ->join('thirds as tc', 't.customer', 'tc.id')
                ->join('materials as m', 't.material', 'm.id')
                ->join('yards as oy', 't.origin_yard', 'oy.id')
                ->leftjoin('rates as r', function($join) {
                    $join->on('t.type', 'r.movement');
                    $join->on('t.origin_yard', 'r.origin_yard');
                    $join->on('t.customer', 'r.customer');
                    $join->on('t.date', '>=', 'r.start_date');
                    $join->whereRaw('t.date <= COALESCE(r.final_date, CURDATE())');
                    $join->whereRaw('r.id = (
                        SELECT r2.id 
                        FROM rates as r2 
                        WHERE r2.movement = t.type 
                        AND r2.origin_yard = t.origin_yard 
                        AND r2.customer = t.customer 
                        AND t.date >= r2.start_date 
                        AND t.date <= COALESCE(r2.final_date, CURDATE())
                        ORDER BY r2.start_date DESC, COALESCE(r2.final_date, CURDATE()) ASC
                        LIMIT 1
                    )');
                })
                ->where('t.type', 'V')
                ->whereNull('t.freight_settlement')
                ->where('t.conveyor_company', '=', $conveyorCompany)
                ->whereBetween('t.date', [$startDate, $finalDate]);

                $purchaseTickets = $this->ticket::from('tickets as t')
                ->select(
                    't.id as t',
                    DB::raw('"COMPRA" as typeName'),
                    DB::raw('"C" as type'),
                    DB::raw('DATE_FORMAT(t.date, "%d/%m/%Y") as date'),
                    't.referral_number as referralNumber',
                    't.receipt_number as receiptNumber',
                    'm.name as material',
                    'tcc.name as conveyorCompany',
                    'ts.name as originYard',
                    'dy.name as destinyYard',
                    DB::raw('IF(m.unit = "U", 1, FORMAT(t.net_weight, 2)) as netWeight'), 
                    DB::raw('0 as auxNetWeight'),
                    DB::raw('FORMAT(COALESCE(r.freight_price, 0), 2) as freightPrice'),
                    'm.unit as materialUnit', 
                    DB::raw('0 as roundTrip'),
                    DB::raw('FORMAT(COALESCE(r.freight_price, 0) * IF(m.unit = "U", 1, t.net_weight), 2) as netPrice')
                )
                ->join('thirds as tcc', 't.conveyor_company', 'tcc.id')
                ->join('thirds as ts', 't.supplier', 'ts.id')
                ->join('materials as m', 't.material', 'm.id')
                ->join('yards as dy', 't.destiny_yard', 'dy.id')
                ->leftjoin('rates as r', function($join) {
                    $join->on('t.type', 'r.movement');
                    $join->on('t.destiny_yard', 'r.destiny_yard');
                    $join->on('t.supplier', 'r.supplier');
                    $join->on('t.date', '>=', 'r.start_date');
                    $join->whereRaw('t.date <= COALESCE(r.final_date, CURDATE())');
                    $join->whereRaw('r.id = (
                        SELECT r2.id 
                        FROM rates as r2 
                        WHERE r2.movement = t.type 
                        AND r2.destiny_yard = t.destiny_yard 
                        AND r2.supplier = t.supplier 
                        AND t.date >= r2.start_date 
                        AND t.date <= COALESCE(r2.final_date, CURDATE())
                        ORDER BY r2.start_date DESC, COALESCE(r2.final_date, CURDATE()) ASC
                        LIMIT 1
                    )');
                })
                ->where('t.type', 'C')
                ->whereNull('t.freight_settlement')
                ->where('t.conveyor_company', '=', $conveyorCompany)
                ->whereBetween('t.date', [$startDate, $finalDate]);

                $tickets = $transferTickets
                    ->union($saleTickets)
                    ->union($purchaseTickets)
                    ->orderBy('date', 'ASC')
                    ->get();
                
                if (count($tickets) > 0) {

                    $parameters = $this->getParameterValue([
                        'FreightSettlementsIVAType',
                        'FreightSettlementsIVAValue',
                        'FreightSettlementsIVADefaultValue',
                        'FreightSettlementsRetentionDefaultValue'
                    ]);
                    $IVATypeParameter = $parameters['FreightSettlementsIVAType'];
                    $IVAvalueParameter = $parameters['FreightSettlementsIVAValue'];
                    $IVADefaultValueParameter = $parameters['FreightSettlementsIVADefaultValue'];
                    $RetentionDefaultValueParameter = $parameters['FreightSettlementsRetentionDefaultValue'];

                    return response()->json([
                        'data' => [
                            'tickets' => $tickets,
                            'IVATypeParameter' => $IVATypeParameter,
                            'IVAvalueParameter' => $IVAvalueParameter,
                            'IVADefaultValueParameter' => $IVADefaultValueParameter,
                            'RetentionDefaultValueParameter' => $RetentionDefaultValueParameter,
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se pudieron obtener tiquetes',
                                'detail' => 'No hay tiquetes pendientes a liquidar'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los tiquetes para liquidar',
                            'detail' => /*'intente recargando la página'*/$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function settle(array $data) {
            try {
                $tickets = $data['tickets'];
                $ticketIds = array_column($tickets, 'id');
                if (!app(YardAccess::class)->seesTickets($ticketIds)) {
                    return app(YardAccess::class)->denied('No se realizó la liquidación', 'No tiene asignado ese patio');
                }
                $settleds = $this->ticket::select('id')
                    ->whereNotNull('freight_settlement')
                    ->whereIn('id', $ticketIds)
                    ->get();
                $settlementToPrint = [];
                if(count($settleds) === 0) {
                    DB::transaction(function () use ($data, $tickets, $ticketIds, &$settlementToPrint) {
                        $searchConsecutive = $this->settlement::withoutGlobalScopes()->select(DB::Raw('MAX(CAST(consecutive AS UNSIGNED)) as consecutive'))
                            ->get()
                            ->first();             
                        $consecutive = $searchConsecutive->consecutive;
                        $consecutive = str_pad(((!empty($consecutive) ? $consecutive : 0) + 1), 10, "0", STR_PAD_LEFT);
                        $date = date('Y-m-d');
                        $settlement = $this->settlement::create([
                            'type' => $data['type'],
                            'date' => $date,
                            'third' => $data['third'],
                            'subtotal_amount' => $data['weightSubtotal'],
                            'subtotal_settlement' => $data['settledSubtotal'],
                            'iva_percentage' => $data['IVAPercentage'],
                            'iva_subtotal' => $data['IVASubtotal'],
                            'retentions_percentage' => $data['retentionPercentage'],
                            'retentions' => $data['retention'],
                            'ica_retentions_percentage' => $data['ICARetentionsPercentage'],
                            'ica_retentions' => $data['ICARetentions'],
                            'total_settle' => $data['totalSettled'],
                            'start_date' => $data['startDate'],
                            'final_date' => $data['finalDate'],
                            'observation' => $data['observation'],
                            'consecutive' => $consecutive
                        ]);
                        $settlementId = $settlement->id;
                        $ticketsToUpdate = $this->ticket::whereIn('id', $ticketIds)
                            ->get()
                            ->toArray();
                        
                        foreach ($ticketsToUpdate as $index => $ticket) {
                            $key = array_search($ticket['id'], array_column($tickets, 'id'));
                            if($key !== false) {
                                $ticketsToUpdate[$index]['freight_settlement'] = $settlementId;
                                $ticketsToUpdate[$index]['freight_settlement_iva_percentage'] = $data['IVAPercentage'];
                                $ticketsToUpdate[$index]['freight_settlement_retention_percentage'] = $data['retentionPercentage'];
                                $ticketsToUpdate[$index]['freight_settlement_ica_retention_percentage'] = $data['ICARetentionsPercentage'];
                                $ticketsToUpdate[$index]['freight_settlement_unit_value'] = $tickets[$key]['unitValue'];
                                $ticketsToUpdate[$index]['freight_settlement_net_value'] = $tickets[$key]['netValue'];
                                $ticketsToUpdate[$index]['freight_settle_receipt_weight'] = $tickets[$key]['settleReceiptWeight'];
                                $ticketsToUpdate[$index]['freight_weight_settled'] = $tickets[$key]['weightSettled'];
                                $ticketsToUpdate[$index]['created_at'] = null;
                                $ticketsToUpdate[$index]['updated_at'] = null;
                            }
                        }
                        $this->ticket::upsert($ticketsToUpdate,
                            ['id'], [
                                'freight_settlement',
                                'freight_settlement_iva_percentage',
                                'freight_settlement_retention_percentage',
                                'freight_settlement_ica_retention_percentage',
                                'freight_settlement_unit_value',
                                'freight_settlement_net_value',
                                'freight_settle_receipt_weight',
                                'freight_weight_settled'
                            ]
                        );

                        $settlementToPrint = $this->getSettlementToPrint($settlementId);
                    });
                    return response()->json([
                        'data' => $settlementToPrint,
                        'message' => [
                            [
                                'text' => 'Liquidación finalizada con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'La liquidación no se ha logrado completar',
                                'detail' => 'Uno o varios de los tiquetes que intenta liquidar ya cuentan con una liquidación de material'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            } catch (\Throwable $e) {
                Log::info($e->getMessage());
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al liquidar fletes',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function print(int $id) {
            try {
                $settlementToPrint = $this->getSettlementToPrint($id);
                if ($settlementToPrint !== null) {
                    return response()->json([
                        'data' => $settlementToPrint
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Error al imprimir la liquidación',
                                'detail' => 'la liquidación seleccionada no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al imprimir la liquidación',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function get(int $id) {
            try {
                $sql = $this->settlement::from('settlements as s')
                    ->select(
                        's.id as id',
                        's.consecutive as consecutive',
                        DB::Raw('DATE_FORMAT(s.date, "%d/%m/%Y") as date'),
                        DB::Raw('CONCAT(t.nit, " / ", t.name) as third'),
                        DB::Raw('FORMAt(s.total_settle, 2) as totalSettled'),
                        's.invoice as invoice',
                        DB::Raw('DATE_FORMAT(s.invoice_date, "%d/%m/%Y") as invoiceDate'),
                        's.internal_document as internalDocument'
                    )
                ->join('thirds as t', 's.third', 't.id')
                ->where('s.id', $id)   
                ->first();
                if(!empty($sql)) {
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Error al cargar la liquidación',
                                'detail' => 'El registro no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                //dd($e->getMessage());
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al obtener la liquidación',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function addInformation(array $data, int $id){
            try {
                $validation = $this->validate($this->validator, $data, $id, 'agregar', 'información de liquidación', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->settlement::find($id);
                if(!empty($sql)) {
                    $sql->invoice = $data['invoice'];
                    $sql->invoice_date = $data['invoiceDate'];
                    $sql->internal_document = $data['internalDocument'];
                    $sql->save();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Información de liquidación actualizada con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar información de liquidación',
                                'detail' => 'La liquidación no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                //dd($e->getMessage());
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar información de liquidación',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function validateMovements(int $id){
            try {
                $settlement = $this->settlement::select(
                    'id',
                    'consecutive',
                    'observation',
                    DB::Raw('FORMAT(retentions_percentage, 2)'),
                    DB::Raw('FORMAT(unit_royalties, 2)'),
                    'start_date',
                    'final_date',
                    'third'
                )
                ->where('id', $id)
                ->first();
                if (!empty($settlement)) {
                    $tickets = $this->ticket->select('id')
                        ->where('freight_settlement', $id)
                        ->get()
                        ->toArray();
                    if (count($tickets) > 0) {
                        $ticketIds = array_column($tickets, 'id');
                        $movements = $this->movement->from('movements as m')
                            ->select('m.id')
                            ->join('movements_tickets as mt', 'm.id', 'mt.movement')
                            ->whereIn('mt.ticket', $ticketIds)
                            ->distinct()
                            ->get()
                            ->toArray();
                        $movementIds = array_column($movements, 'id');
                        return response()->json([
                           'data' => $movementIds
                        ], Response::HTTP_OK);
                    } else {
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'Advertencia al validar movimientos',
                                    'detail' => 'Esta liquidación no tiene tiquetes asociados'
                                ]
                            ]
                        ], Response::HTTP_NOT_FOUND);
                    }
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al validar movimientos',
                                'detail' => 'La liquidación seleccionada no existe'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al validar movimientos',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function getSettledTickets(int $id) {
            try {
                $settlement = $this->settlement::find($id);
                if(empty($settlement)) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se ha podido obtener la información de la liquidación',
                                'detail' => 'Esta liquidación no existe'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
                $tickets = $this->ticket::from('tickets as t1')->select(
                    't1.id as id',
                    DB::Raw('IF(t1.type = "D", "T", t1.type) as type'),
                    DB::Raw('CASE t1.type
                        WHEN "C" THEN "COMPRA"
                        WHEN "V" THEN "VENTA"
                        ELSE "TRASLADO"
                    END as typeName'),
                    DB::Raw('FORMAT(IF(t1.freight_settle_receipt_weight = 0, COALESCE(t2.net_weight, "0"), t1.freight_weight_settled), 2) as auxNetWeight'),
                    'tcc.name as conveyorCompany',
                    DB::Raw('DATE_FORMAT(t1.date, "%d/%m/%Y") as date'),
                    DB::Raw('IF(t1.type = "V", tc.name,  dy.name) as destinyYard'),
                    DB::Raw('FORMAT(t1.freight_settlement_unit_value, 2) as freightPrice'),
                    'm.name as material',
                    'm.unit as materialUnit',
                    DB::Raw('FORMAT(t1.freight_settlement_net_value, 2) as netPrice'),
                    DB::Raw('FORMAT(t1.net_weight, 2) as netWeight'),
                    DB::Raw('IF(t1.type = "C", ts.name,  oy.name) as originYard'),
                    DB::Raw('FORMAT(IF(t1.type = "D", t2.net_weight, 0), 2) as originalAuxNetWeight'),
                    DB::Raw('IF(t1.type = "D", t2.receipt_number, COALESCE(t1.receipt_number, "")) as receiptNumber'),
                    DB::Raw('COALESCE(t1.referral_number, "") as referralNumber'),
                    DB::Raw('IF(t2.round_trip = 1, t2.round_trip, t1.round_trip) as roundTrip'),
                    't1.freight_settle_receipt_weight as settleReceiptWeight'
                )
                ->leftJoin('tickets as t2', function($join) {
                    $join->on('t1.referral_number', 't2.referral_number');
                    $join->on('t2.type', DB::raw('"R"'));
                })
                ->join('materials as m', 't1.material', '=', 'm.id')
                ->leftJoin('thirds as ts', 't1.supplier', '=', 'ts.id')
                ->leftJoin('thirds as tc', 't1.customer', '=', 'tc.id')
                ->leftJoin('thirds as tcc', 't1.conveyor_company', 'tcc.id')
                ->leftJoin('yards as oy', 't1.origin_yard', '=', 'oy.id')
                ->leftJoin('yards as dy', 't1.destiny_yard', '=', 'dy.id')
                ->whereIn('t1.type', ['C', 'V', 'D'])
                ->where('t1.freight_settlement', $id)
                ->orderBy('t1.date', 'ASC')
                ->get();
                
                $settlement = [
                    'id' => $settlement->id,
                    'consecutive' => $settlement->consecutive,
                    'observation' => $settlement->observation,
                    'iva' => $settlement->iva_percentage,
                    'retention' => $settlement->retentions_percentage,
                    'ICARetentions' => $settlement->ica_retentions_percentage,
                    'startDateSettled' => $settlement->start_date,
                    'finalDateSettled' => $settlement->final_date,
                    'thirdSettled' => $settlement->third
                ];

                //GET PARAMETERS
                $parameters = $this->getParameterValue([
                    'FreightSettlementsIVAType',
                    'FreightSettlementsIVAValue'
                ]);
                $IVATypeParameter = $parameters['FreightSettlementsIVAType'];
                $IVAvalueParameter = $parameters['FreightSettlementsIVAValue'];

                $data = [
                    'tickets' => $tickets,
                    'settlement' => $settlement,
                    'IVATypeParameter' => $IVATypeParameter,
                    'IVAvalueParameter' => $IVAvalueParameter,
                ];

                return response()->json([
                    'data' => $data
                 ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al obtener los tiquetes de la liquidación',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $data, int $id) {
            try {
                $settlement = $this->settlement::find($id);
                if(empty($settlement)) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se ha podido obtener la información de la liquidación',
                                'detail' => 'Esta liquidación no existe'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
                if(count($data) === 0) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se ha podido actualizar la liquidación',
                                'detail' => 'Faltan datos para completar el proceso'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
                $tickets = $data['tickets'];
                $ticketIds = array_column($tickets, 'id');
                if (!app(YardAccess::class)->seesTickets($ticketIds)) {
                    return app(YardAccess::class)->denied('No se actualizó la liquidación', 'No tiene asignado ese patio');
                }
                $ticketsToUpdate = $this->ticket::whereIn('id', $ticketIds)
                    ->get()
                    ->toArray();
                if(count($ticketsToUpdate) === 0) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se ha podido actualizar la liquidación',
                                'detail' => 'No se han proporcionado datos de tiquetes'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
                $settlementToPrint = [];
                $settlement->subtotal_amount = $data['weightSubtotal'];
                $settlement->subtotal_settlement = $data['settledSubtotal'];
                $settlement->iva_percentage = $data['IVAPercentage'];
                $settlement->iva_subtotal = $data['IVASubtotal'];
                $settlement->retentions_percentage = $data['retentionPercentage'];
                $settlement->retentions = $data['retention'];
                $settlement->ica_retentions_percentage = $data['ICARetentionsPercentage'];
                $settlement->ica_retentions = $data['ICARetentions'];
                $settlement->total_settle = $data['totalSettled'];
                $settlement->observation = $data['observation'];
                $settlement->updated_at = NOW();
                foreach ($ticketsToUpdate as $index => $ticket) {
                    $key = array_search($ticket['id'], array_column($tickets, 'id'));
                    if($key !== false) {
                        $ticketsToUpdate[$index]['freight_settlement_iva_percentage'] = $data['IVAPercentage'];
                        $ticketsToUpdate[$index]['freight_settlement_retention_percentage'] = $data['retentionPercentage'];
                        $ticketsToUpdate[$index]['freight_settlement_ica_retention_percentage'] = $data['ICARetentionsPercentage'];
                        $ticketsToUpdate[$index]['freight_settlement_unit_value'] = $tickets[$key]['unitValue'];
                        $ticketsToUpdate[$index]['freight_settlement_net_value'] = $tickets[$key]['netValue'];
                        $ticketsToUpdate[$index]['freight_settle_receipt_weight'] = $tickets[$key]['settleReceiptWeight'];
                        $ticketsToUpdate[$index]['freight_weight_settled'] = $tickets[$key]['weightSettled'];
                        $ticketsToUpdate[$index]['updated_at'] = NOW();
                    }
                }
                DB::transaction(function () use($settlement, $ticketsToUpdate) {
                    $settlement->save();
                    $this->ticket::upsert($ticketsToUpdate,
                        ['id'], [
                            'freight_settlement_iva_percentage',
                            'freight_settlement_retention_percentage',
                            'freight_settlement_ica_retention_percentage',
                            'freight_settlement_unit_value',
                            'freight_settlement_net_value',
                            'freight_settle_receipt_weight',
                            'freight_weight_settled',
                            'updated_at',
                        ]
                    );
                });
                $settlementToPrint = $this->getSettlementToPrint($id);
                return response()->json([
                    'data' => $settlementToPrint,
                    'message' => [
                        [
                            'text' => 'Actualización finalizada con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al actualizar la liquidación',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id) {
            try {
                $settlement = $this->settlement::find($id);
                if(is_null($settlement)) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se ha podido obtener la información de la liquidación',
                                'detail' => 'Esta liquidación no existe'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
                DB::transaction(function () use($id, $settlement) {
                    $this->ticket::where('freight_settlement', $id)
                    ->update([
                        'freight_settlement' => null,
                        'freight_settlement_retention_percentage' => 0,
                        'freight_settlement_unit_value' => 0,
                        'freight_settlement_net_value' => 0,
                        'freight_settle_receipt_weight' => 0,
                        'freight_weight_settled' => 0
                    ]);
                    $settlement->delete();
                });
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Liquidación eliminada con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al eliminar la liquidación',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>