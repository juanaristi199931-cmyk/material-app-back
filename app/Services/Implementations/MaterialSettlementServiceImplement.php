<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\MaterialSettlementServiceInterface;
    use App\Support\RuleException;
    use App\Support\SettlementAmounts;
    use App\Support\YardAccess;
    use Symfony\Component\HttpFoundation\Response;
    use App\Validator\SettlementAditionalInformationValidator;
    use App\Models\{ Ticket, Settlement, Movement };
    use App\Traits\{ Commons, RatedSettlements, Settlements };
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Log;

    class MaterialSettlementServiceImplement implements MaterialSettlementServiceInterface {

        use Commons, RatedSettlements, Settlements;

        private const KIND = 'material';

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
                        DB::Raw('FORMAT(s.royalties, 2) as royalties'),
                        DB::Raw('FORMAT(s.total_settle, 2) as totalSettle'),
                        's.invoice as invoice',
                        's.internal_document as internalDocument'
                    )
                    ->leftJoin('thirds as t', 's.third', 't.id')
                    ->where('s.type', 'M')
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
                                'text' => 'No hay liquidaciones de material para mostrar',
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

        function getTickets(string $type, string $startDate, string $finalDate, int $third, int $material, string $materialType){
            try {
                $tickets = $this->pendingTickets($type, $third, fn ($query) => $query
                    ->whereBetween('t.date', [$startDate, $finalDate])
                    ->when($material !== 0, fn ($q) => $q->where('t.material', $material))
                    ->when($material === 0, fn ($q) => $q->where('m.unit', $materialType)));
                if (count($tickets) > 0) {
                    //get parameters
                    $parameters = $this->getParameterValue([
                        'MaterialSettlementsIVAType',
                        'MaterialSettlementsIVAValue',
                        'MaterialSettlementsIVADefaultValue',
                        'MaterialSettlementsRetentionDefaultValue'
                    ]);
                    $IVATypeParameter = $parameters['MaterialSettlementsIVAType'];
                    $IVAvalueParameter = $parameters['MaterialSettlementsIVAValue'];
                    $IVADefaultValueParameter = $parameters['MaterialSettlementsIVADefaultValue'];
                    $RetentionDefaultValueParameter = $parameters['MaterialSettlementsRetentionDefaultValue'];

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
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        /** Viajes de compra (C) o venta (V) sin liquidar de un tercero, con la tarifa aprobada más reciente. $limit recibe la consulta. */
        private function pendingTickets(string $type, int $third, \Closure $limit) {
            return $this->ticket::from('tickets as t')
            ->select(
                't.id as id',
                DB::Raw('CASE t.type WHEN "C" THEN "COMPRA" WHEN "V" THEN "VENTA" END as typeName'),
                't.type as type',
                DB::Raw('DATE_FORMAT(t.date, "%d/%m/%Y") as date'),
                DB::Raw('IF(t.type = "C", t.receipt_number, "") as receiptNumber'),
                't.referral_number as referralNumber',
                'm.name as material',
                'm.apply_conversion_factor as applyConversionFactor',
                DB::Raw('0 as auxNetWeight'),
                DB::Raw('IF(t.type = "C", ts.name,  oy.name) as originYard'),
                DB::Raw('IF(t.type = "V", tc.name,  dy.name) as destinyYard'),
                DB::Raw('IF(m.unit = "U", 1, FORMAT(t.net_weight, 2)) as netWeight'),
                // En compras se paga el material; en ventas se cobra el valor total por tonelada.
                DB::Raw('FORMAT(CAST(IF(t.type = "C", COALESCE(r.material_price, 0), COALESCE(r.total_price, 0)) AS DECIMAL(15,2)) * CAST(IF(m.unit = "U", 1, t.net_weight) AS DECIMAL(15,2)), 2) as netPrice'),
                'm.unit as materialUnit',
                DB::Raw('FORMAT(IF(t.type = "C", COALESCE(r.material_price, 0), COALESCE(r.total_price, 0)), 2) as materialPrice'),
                'r.id as rateId',
                DB::raw($this->rateErrorSql('IF(t.type = "C", r.material_price, r.total_price)'))
            )
            ->join('materials as m', 't.material', '=', 'm.id')
            ->leftJoin('thirds as ts', 't.supplier', '=', 'ts.id')
            ->leftJoin('thirds as tc', 't.customer', '=', 'tc.id')
            ->leftJoin('yards as oy', 't.origin_yard', '=', 'oy.id')
            ->leftJoin('yards as dy', 't.destiny_yard', '=', 'dy.id')
            ->leftJoin('rates as r', function($join) use($type) {
                $join->on('t.type', '=', 'r.movement');
                $join->when($type === 'C', function ($q) {
                    return $q->on('t.destiny_yard', 'r.destiny_yard')
                            ->on('t.supplier', 'r.supplier');
                });
                $join->when($type === 'V', function ($q) {
                    return $q->on('t.origin_yard', 'r.origin_yard')
                            ->on('t.customer', 'r.customer');
                });
                $join->on('t.date', '>=', 'r.start_date');
                $join->whereRaw('t.date <= COALESCE(r.final_date, CURDATE())');
                $join->on('t.material', '=', 'r.material');
                $join->whereRaw('r.id = (
                    SELECT r2.id 
                    FROM rates as r2 
                    WHERE r2.status = "A"
                    AND r2.movement = t.type 
                    AND r2.material = t.material
                    AND t.date >= r2.start_date 
                    AND t.date <= COALESCE(r2.final_date, CURDATE())
                    ' . ($type === 'C' 
                            ? 'AND r2.destiny_yard = t.destiny_yard AND r2.supplier = t.supplier'
                            : 'AND r2.origin_yard = t.origin_yard AND r2.customer = t.customer'
                        ) . '
                    ORDER BY r2.start_date DESC, COALESCE(r2.final_date, CURDATE()) ASC, r2.id DESC
                    LIMIT 1
                )');
            })
            ->where('t.type', '=', $type)
            ->whereRaw('IF(t.type = "C", t.supplier, t.customer) = ?', [$third])
            ->whereNull('t.material_settlement')
            ->tap($limit)
            ->orderBy('t.date', 'ASC')
            ->get();
        }

        function settle(array $data) {
            try {
                $trips = $this->sentTrips($data);
                $ticketIds = $trips->keys()->all();
                if (!app(YardAccess::class)->seesTickets($ticketIds)) {
                    return app(YardAccess::class)->denied('No se realizó la liquidación', 'No tiene asignado ese patio');
                }
                $settlementId = DB::transaction(function () use ($data, $trips, $ticketIds) {
                    $this->ticket::whereIn('id', $ticketIds)->orderBy('id')->lockForUpdate()->pluck('id');
                    $type = $this->ticket::whereIn('id', $ticketIds)->value('type');
                    if (!in_array($type, ['C', 'V'], true)) {
                        $this->stop('Solo se liquida material de compras y ventas');
                    }
                    $lines = $this->ratedLines($trips, $this->pendingTickets($type, (int) $data['third'], fn ($query) => $query->whereIn('t.id', $ticketIds))->keyBy('id'));
                    $totals = SettlementAmounts::totals($lines, $data);
                    SettlementAmounts::mustMatch($data['totalSettled'] ?? null, $totals['total']);

                    $consecutive = $this->settlement::withoutGlobalScopes()->selectRaw('MAX(CAST(consecutive AS UNSIGNED)) as consecutive')->value('consecutive');
                    $settlement = $this->settlement::create($this->settlementValues($totals, $data) + [
                        'type' => 'M',
                        'date' => date('Y-m-d'),
                        'third' => $data['third'],
                        'start_date' => $data['startDate'],
                        'final_date' => $data['finalDate'],
                        'consecutive' => str_pad(($consecutive ?: 0) + 1, 10, '0', STR_PAD_LEFT),
                    ]);
                    $this->saveLines($lines, $totals, $settlement->id);
                    return $settlement->id;
                });
                return response()->json([
                    'data' => $this->getSettlementToPrint($settlementId),
                    'message' => [
                        [
                            'text' => 'Liquidación finalizada con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (RuleException $e) {
                return $e->toResponse();
            } catch (\Throwable $e) {
                report($e);
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al liquidar materiales',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        private function settlementValues(array $totals, array $data): array {
            return [
                'subtotal_amount' => $totals['weight'],
                'subtotal_settlement' => $totals['subtotal'],
                'iva_percentage' => $totals['iva'],
                'iva_subtotal' => $totals['ivaValue'],
                'retentions_percentage' => $totals['retention'],
                'retentions' => $totals['retentionValue'],
                'ica_retentions_percentage' => $totals['ica'],
                'ica_retentions' => $totals['icaValue'],
                'conversion_factor' => $totals['factor'],
                'royalties_weight' => $totals['royaltiesWeight'],
                'unit_royalties' => $totals['baseRoyalties'],
                'royalties' => $totals['royalties'],
                'total_settle' => $totals['total'],
                'observation' => $data['observation'] ?? null,
            ];
        }

        /** Guarda los valores en cada tiquete. Con $settlementId los une a una liquidación nueva; sin él, solo los actualiza. */
        private function saveLines(array $lines, array $totals, ?int $settlementId = null): void {
            foreach ($lines as $id => $line) {
                $values = [
                    'material_settlement_iva_percentage' => $totals['iva'],
                    'material_settlement_retention_percentage' => $totals['retention'],
                    'material_settlement_ica_retention_percentage' => $totals['ica'],
                    'material_settlement_unit_value' => $line['price'],
                    'material_settlement_net_value' => $line['net'],
                    'material_settle_receipt_weight' => (int) $line['receipt'],
                    'material_weight_settled' => $line['weight'],
                    'material_settlement_royalties' => $totals['baseRoyalties'],
                    'material_apply_conversion_factor' => (int) $line['conversion'],
                    'material_weight_royalties' => bcadd(SettlementAmounts::royaltiesWeight($line['weight'], $line['conversion'], $totals['factor']), '0', 7),
                ];
                if ($settlementId !== null) {
                    $values['material_settlement'] = $settlementId;
                    $values['material_settlement_rate'] = $line['rate'];
                }
                $this->ticket::withoutGlobalScopes()->whereKey($id)->update($values);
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
                Log::info($e->getMessage());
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
                    DB::Raw('FORMAT(iva_percentage, 2)'),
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
                        ->where('material_settlement', $id)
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
                $settlement = $this->settlement::select(
                    'id',
                    'consecutive',
                    'observation',
                    'conversion_factor',
                    'iva_percentage',
                    'retentions_percentage',
                    'ica_retentions_percentage',
                    DB::raw('FORMAT(unit_royalties, 2) as unit_royalties'),
                    'start_date',
                    'final_date',
                    'third',
                )
                ->find($id);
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
                $tickets = $this->ticket::from('tickets as t')->select(
                    't.id as id',
                    't.type as type',
                    DB::Raw('CASE t.type WHEN "C" THEN "COMPRA" WHEN "V" THEN "VENTA" END as typeName'),
                    DB::Raw('FORMAT(IF(t.material_settle_receipt_weight = 0, 0, t.material_weight_settled), 2) as auxNetWeight'),
                    DB::Raw('DATE_FORMAT(t.date, "%d/%m/%Y") as date'),
                    DB::Raw('IF(t.type = "V", tc.name,  dy.name) as destinyYard'),
                    'm.name as material',
                    DB::Raw('IF(t.material_apply_conversion_factor = 1, t.material_apply_conversion_factor, m.apply_conversion_factor) as applyConversionFactor'),
                    DB::Raw('FORMAT(t.material_settlement_unit_value, 2) as materialPrice'),
                    't.material_settlement_rate as rateId',
                    'm.unit as materialUnit',
                    DB::Raw('FORMAT(t.material_weight_royalties, 2) as royaltiesWeight'),
                    DB::Raw('FORMAT(t.material_settlement_net_value, 2) as netPrice'),
                    DB::Raw('IF(m.unit = "U", 1, FORMAT(t.net_weight, 2)) as netWeight'),
                    DB::Raw('IF(t.type = "C", ts.name,  oy.name) as originYard'),
                    DB::Raw('IF(t.type = "C", t.receipt_number, "") as receiptNumber'),
                    't.referral_number as referralNumber',
                    't.material_settle_receipt_weight as settleReceiptWeight'
                )
                ->join('materials as m', 't.material', '=', 'm.id')
                ->leftJoin('thirds as ts', 't.supplier', '=', 'ts.id')
                ->leftJoin('thirds as tc', 't.customer', '=', 'tc.id')
                ->leftJoin('yards as oy', 't.origin_yard', '=', 'oy.id')
                ->leftJoin('yards as dy', 't.destiny_yard', '=', 'dy.id')
                ->where('material_settlement', $id)
                ->orderBy('t.date', 'ASC')
                ->get();
                
                $settlement = [
                    'id' => $settlement->id,
                    'consecutive' => $settlement->consecutive,
                    'observation' => $settlement->observation,
                    'conversionFactor' => $settlement->conversion_factor,
                    'iva' => $settlement->iva_percentage,
                    'retention' => $settlement->retentions_percentage,
                    'ICARetentions' => $settlement->ica_retentions_percentage,
                    'royalties' => $settlement->unit_royalties,
                    'startDateSettled' => $settlement->start_date,
                    'finalDateSettled' => $settlement->final_date,
                    'thirdSettled' => $settlement->third
                ];
                //GET PARAMETERS
                $parameters = $this->getParameterValue([
                    'MaterialSettlementsIVAType',
                    'MaterialSettlementsIVAValue'
                ]);
                $IVATypeParameter = $parameters['MaterialSettlementsIVAType'];
                $IVAvalueParameter = $parameters['MaterialSettlementsIVAValue'];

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
                $trips = $this->sentTrips($data);
                if (!app(YardAccess::class)->seesTickets($trips->keys()->all())) {
                    return app(YardAccess::class)->denied('No se actualizó la liquidación', 'No tiene asignado ese patio');
                }
                DB::transaction(function () use ($data, $trips, $settlement, $id) {
                    $lines = $this->settledLines($trips, $id);
                    $totals = SettlementAmounts::totals($lines, $data);
                    SettlementAmounts::mustMatch($data['totalSettled'] ?? null, $totals['total']);
                    foreach ($this->settlementValues($totals, $data) as $column => $value) {
                        $settlement->$column = $value;
                    }
                    $settlement->updated_at = NOW();
                    $settlement->save();
                    $this->saveLines($lines, $totals);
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
            } catch (RuleException $e) {
                return $e->toResponse();
            } catch (\Throwable $e) {
                report($e);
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
                    $this->ticket::where('material_settlement', $id)
                    ->update([
                        'material_settlement' => null,
                        'material_settlement_rate' => null,
                        'material_settlement_iva_percentage' => 0,
                        'material_settlement_retention_percentage' => 0,
                        'material_settlement_ica_retention_percentage' => 0,
                        'material_settlement_royalties' => 0,
                        'material_settlement_unit_value' => 0,
                        'material_settlement_net_value' => 0,
                        'material_settle_receipt_weight' => 0,
                        'material_weight_settled' => 0,
                        'material_apply_conversion_factor' => 0,
                        'material_weight_royalties' => 0,
                        'updated_at' => NOW(),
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
                Log::info($e->getMessage());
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