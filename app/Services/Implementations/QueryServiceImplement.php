<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\QueryServiceInterface;
    use App\Support\YardAccess;
    use Symfony\Component\HttpFoundation\Response;
    use Illuminate\Support\Facades\DB;

    class QueryServiceImplement implements QueryServiceInterface {

        private const FORBIDDEN_KEYWORDS = [
            'insert', 'update', 'delete', 'drop', 'truncate', 'alter', 'create',
            'replace', 'rename', 'grant', 'revoke', 'call', 'exec', 'execute',
            'merge', 'load', 'handler', 'do', 'lock', 'unlock', 'use',
            'show', 'describe', 'explain', 'analyze', 'optimize',
            'repair', 'purge', 'reset', 'kill', 'flush', 'shutdown',
            'outfile', 'dumpfile', 'infile', 'benchmark', 'sleep',
            'into', 'prepare', 'deallocate', 'declare', 'cursor',
        ];

        function execute(array $payload){
            try {
                $sql = isset($payload['sql']) ? trim((string) $payload['sql']) : '';

                if ($sql === '') {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'La consulta SQL es requerida',
                                'detail' => 'Envíe el campo "sql" con una sentencia SELECT'
                            ]
                        ]
                    ], Response::HTTP_BAD_REQUEST);
                }

                // Una consulta libre no se puede filtrar por patio.
                if (app(YardAccess::class)->limit() !== null) {
                    return app(YardAccess::class)->denied('Consulta no permitida', 'Su rol solo ve los patios asignados. Use los reportes de la aplicación');
                }
                $validation = $this->validateSelectOnly($sql);
                if ($validation['valid'] === false) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Consulta no permitida',
                                'detail' => $validation['detail']
                            ]
                        ]
                    ], Response::HTTP_BAD_REQUEST);
                }

                $results = DB::select($sql);

                return response()->json([
                    'data' => $results,
                    'meta' => [
                        'rows' => count($results),
                    ],
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Error al ejecutar la consulta',
                            'detail' => $e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        private function validateSelectOnly(string $sql): array
        {
            $withoutComments = $this->stripComments($sql);
            $normalized = trim($withoutComments);
            $normalized = rtrim($normalized, "; \t\n\r\0\x0B");

            if ($normalized === '') {
                return [
                    'valid' => false,
                    'detail' => 'La consulta está vacía o solo contiene comentarios',
                ];
            }

            if ($this->hasMultipleStatements($normalized)) {
                return [
                    'valid' => false,
                    'detail' => 'Solo se permite una sentencia SQL por solicitud',
                ];
            }

            $lower = strtolower($normalized);
            $lowerWithoutLiterals = $this->stripStringLiterals($lower);

            if (!preg_match('/^(select|with)\b/', $lowerWithoutLiterals)) {
                return [
                    'valid' => false,
                    'detail' => 'Solo se permiten consultas que inicien con SELECT o WITH',
                ];
            }

            if (preg_match('/\binto\s+(outfile|dumpfile)\b/', $lowerWithoutLiterals)) {
                return [
                    'valid' => false,
                    'detail' => 'No se permite SELECT INTO OUTFILE/DUMPFILE',
                ];
            }

            if (preg_match('/\bfor\s+update\b/', $lowerWithoutLiterals) || preg_match('/\block\s+in\s+share\s+mode\b/', $lowerWithoutLiterals)) {
                return [
                    'valid' => false,
                    'detail' => 'No se permiten bloqueos (FOR UPDATE / LOCK IN SHARE MODE)',
                ];
            }

            foreach (self::FORBIDDEN_KEYWORDS as $keyword) {
                if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/', $lowerWithoutLiterals)) {
                    return [
                        'valid' => false,
                        'detail' => 'La consulta contiene la palabra no permitida: ' . strtoupper($keyword),
                    ];
                }
            }

            return [
                'valid' => true,
                'detail' => null,
            ];
        }

        private function stripComments(string $sql): string
        {
            $withoutBlock = preg_replace('/\/\*.*?\*\//s', ' ', $sql);
            $withoutLine = preg_replace('/--[^\n\r]*/', ' ', $withoutBlock ?? $sql);
            $withoutHash = preg_replace('/#[^\n\r]*/', ' ', $withoutLine ?? $sql);

            return $withoutHash ?? $sql;
        }

        private function stripStringLiterals(string $sql): string
        {
            $withoutSingle = preg_replace("/'(?:\\\\'|[^'])*'/", "''", $sql);
            $withoutDouble = preg_replace('/"(?:\\\\"|[^"])*"/', '""', $withoutSingle ?? $sql);
            $withoutBacktick = preg_replace('/`(?:\\\\`|[^`])*`/', '``', $withoutDouble ?? $sql);

            return $withoutBacktick ?? $sql;
        }

        private function hasMultipleStatements(string $sql): bool
        {
            $inSingle = false;
            $inDouble = false;
            $inBacktick = false;
            $length = strlen($sql);

            for ($i = 0; $i < $length; $i++) {
                $char = $sql[$i];
                $prev = $i > 0 ? $sql[$i - 1] : '';

                if ($char === "'" && !$inDouble && !$inBacktick && $prev !== '\\') {
                    $inSingle = !$inSingle;
                    continue;
                }

                if ($char === '"' && !$inSingle && !$inBacktick && $prev !== '\\') {
                    $inDouble = !$inDouble;
                    continue;
                }

                if ($char === '`' && !$inSingle && !$inDouble) {
                    $inBacktick = !$inBacktick;
                    continue;
                }

                if ($char === ';' && !$inSingle && !$inDouble && !$inBacktick) {
                    $rest = trim(substr($sql, $i + 1));
                    if ($rest !== '') {
                        return true;
                    }
                }
            }

            return false;
        }
    }
?>
