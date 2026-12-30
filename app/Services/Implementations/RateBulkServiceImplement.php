<?php
    namespace App\Services\Implementations;

    use Illuminate\Support\Facades\DB;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\Material;
    use App\Models\Rate;
    use App\Models\Third;
    use App\Models\Yard;
    use App\Services\Interfaces\RateBulkServiceInterface;
    use App\Validator\RateValidator;

    /**
     * Carga masiva de tarifas. Usa las reglas de la tarifa individual (RateValidator)
     * y guarda todas las filas o ninguna.
     */
    class RateBulkServiceImplement implements RateBulkServiceInterface
    {
        private const MAX_ROWS = 200;
        private const MAX_AMOUNT = 99999999.99;
        private const FIELDS = [
            'movement', 'originYard', 'destinyYard', 'supplier', 'customer', 'startDate', 'finalDate', 'material',
            'conveyorCompany', 'materialPrice', 'freightPrice', 'totalPrice', 'observation', 'roundTrip',
        ];
        /** Campos que no corresponden a cada tipo: se guardan vacíos, igual que en el formulario individual. */
        private const NOT_APPLICABLE = [
            'T' => ['supplier', 'customer', 'materialPrice', 'totalPrice'],
            'C' => ['originYard', 'customer', 'conveyorCompany', 'roundTrip'],
            'V' => ['destinyYard', 'supplier', 'conveyorCompany', 'materialPrice', 'roundTrip'],
        ];

        private $validator;

        function __construct(RateValidator $validator) {
            $this->validator = $validator;
        }

        /** Revisa las filas sin guardar nada. */
        function check(array $data) {
            return $this->run($data, false);
        }

        function create(array $data) {
            return $this->run($data, true);
        }

        private function run(array $data, bool $save) {
            try {
                $rows = $data['rates'] ?? null;
                if (!is_array($rows) || !$rows) {
                    return $this->message('No hay tarifas para revisar', 'Agregue al menos una fila.', Response::HTTP_BAD_REQUEST);
                }
                if (count($rows) > self::MAX_ROWS) {
                    return $this->message('Son demasiadas filas', 'Cargue máximo ' . self::MAX_ROWS . ' tarifas a la vez.', Response::HTTP_BAD_REQUEST);
                }
                $rates = array_map(fn ($row) => $this->normalize(is_array($row) ? $row : []), array_values($rows));
                $errors = $this->errors($rates);
                $wrong = count(array_filter($errors));
                if ($wrong) {
                    $text = $wrong === 1 ? 'Hay 1 fila por corregir' : "Hay $wrong filas por corregir";
                    return $this->message($text, 'No se guardó ninguna tarifa.', $save ? Response::HTTP_BAD_REQUEST : Response::HTTP_OK, $errors);
                }
                $total = count($rates);
                if (!$save) {
                    return $this->message($total === 1 ? 'La tarifa está lista para guardar' : "Las $total tarifas están listas para guardar", null, Response::HTTP_OK, $errors);
                }
                DB::transaction(function () use ($rates) {
                    foreach ($rates as $rate) {
                        Rate::create([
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
                            'round_trip' => $rate['roundTrip'],
                        ]);
                    }
                });
                return $this->message($total === 1 ? 'Se guardó 1 tarifa' : "Se guardaron $total tarifas", $total === 1 ? 'Queda pendiente de aprobación' : 'Quedan pendientes de aprobación', Response::HTTP_OK, $errors);
            } catch (\Throwable $e) {
                report($e);
                return $this->message('No se cargaron las tarifas', 'No se guardó ninguna. Si este problema persiste, contacte con un administrador.', Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        private function normalize(array $row): array {
            $rate = [];
            foreach (self::FIELDS as $field) {
                $value = $row[$field] ?? null;
                $value = is_scalar($value) ? $value : null;
                $rate[$field] = is_string($value) && trim($value) === '' ? null : $value;
            }
            foreach (self::NOT_APPLICABLE[$rate['movement']] ?? [] as $field) {
                $rate[$field] = null;
            }
            $rate['roundTrip'] = $rate['roundTrip'] ?? 0;
            if ($rate['movement'] !== 'T') {
                $rate['freightPrice'] = $rate['freightPrice'] ?? 0;
            }
            if ($rate['movement'] === 'C' && is_numeric($rate['materialPrice']) && is_numeric($rate['freightPrice'])) {
                $rate['totalPrice'] = round($rate['materialPrice'] + $rate['freightPrice'], 2);
            }
            return $rate;
        }

        /** Una lista de errores por fila, en el mismo orden en que llegaron. */
        private function errors(array $rates): array {
            $active = [
                'originYard' => ['El patio de origen está inactivo', Yard::where('active', 1)->pluck('id')->flip()],
                'supplier' => ['El proveedor está inactivo o no es proveedor', Third::where('active', 1)->where('associated', 1)->pluck('id')->flip()],
                'customer' => ['El cliente está inactivo o no es cliente', Third::where('active', 1)->where('customer', 1)->pluck('id')->flip()],
                'conveyorCompany' => ['La transportadora está inactiva o no es transportadora', Third::where('active', 1)->where('contractor', 1)->pluck('id')->flip()],
                'material' => ['El material está inactivo', Material::where('active', 1)->pluck('id')->flip()],
            ];
            $active['destinyYard'] = ['El patio de destino está inactivo', $active['originYard'][1]];

            $errors = [];
            $seen = [];
            foreach ($rates as $index => $rate) {
                $list = [];
                foreach (['startDate' => 'inicio', 'finalDate' => 'fin'] as $field => $name) {
                    if ($rate[$field] !== null && !$this->isDate($rate[$field])) {
                        $list[] = "La fecha de $name no es válida";
                    }
                }
                if (!$list) {
                    $list = $this->validator->validate($rate, null)->errors()->all();
                }
                if (!$list) {
                    foreach ($active as $field => [$text, $ids]) {
                        if ($rate[$field] !== null && !$ids->has((int) $rate[$field])) {
                            $list[] = $text;
                        }
                    }
                    foreach (['materialPrice', 'freightPrice', 'totalPrice'] as $field) {
                        if ($rate[$field] > self::MAX_AMOUNT) {
                            $list[] = 'Hay un valor demasiado grande';
                            break;
                        }
                    }
                }
                if (!$list) {
                    $key = $this->key($rate);
                    if (isset($seen[$key])) {
                        $list[] = 'Es igual a la fila ' . ($seen[$key] + 1);
                    }
                    $seen[$key] = $seen[$key] ?? $index;
                }
                $errors[$index] = array_values(array_unique($list));
            }

            // Evita cargar dos veces el mismo lote.
            $existing = Rate::whereIn('start_date', collect($rates)->pluck('startDate')->filter(fn ($date) => $this->isDate($date))->unique())->get();
            foreach ($existing as $rate) {
                $key = $this->key([
                    'movement' => $rate->movement, 'originYard' => $rate->origin_yard, 'destinyYard' => $rate->destiny_yard,
                    'supplier' => $rate->supplier, 'customer' => $rate->customer, 'startDate' => $rate->start_date,
                    'material' => $rate->material, 'conveyorCompany' => $rate->conveyor_company, 'roundTrip' => $rate->round_trip,
                ]);
                if (isset($seen[$key]) && !$errors[$seen[$key]]) {
                    $errors[$seen[$key]][] = 'Ya existe una tarifa igual con esa fecha de inicio. Corríjala en Tarifas o use otra fecha';
                }
            }
            return $errors;
        }

        private function isDate($value): bool {
            return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $part)
                && $part[1] >= 2000 && checkdate((int) $part[2], (int) $part[3], (int) $part[1]);
        }

        /** Dos tarifas con la misma clave aplicarían a los mismos tiquetes desde el mismo día. */
        private function key(array $rate): string {
            return implode('|', [
                $rate['movement'], (int) $rate['originYard'], (int) $rate['destinyYard'], (int) $rate['supplier'], (int) $rate['customer'],
                (int) $rate['material'], (int) $rate['conveyorCompany'], $rate['startDate'], (int) $rate['roundTrip'],
            ]);
        }

        private function message(string $text, ?string $detail, int $status, ?array $rows = null) {
            $body = ['message' => [['text' => $text, 'detail' => $detail]]];
            if ($rows !== null) {
                $body['data'] = ['rows' => $rows];
            }
            return response()->json($body, $status);
        }
    }
