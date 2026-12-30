<?php
    namespace App\Services\Implementations;

    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\Rate;
    use App\Models\RateHistory;
    use App\Models\Settlement;
    use App\Models\Ticket;
    use App\Services\Interfaces\RateApprovalServiceInterface;
    use App\Support\RuleException;

    /**
     * Aprueba tarifas y les quita la aprobación. Los cambios de estado van directo a la tabla
     * porque el modelo no deja modificar una tarifa aprobada.
     */
    class RateApprovalServiceImplement implements RateApprovalServiceInterface
    {
        private const MAX_RATES = 2000;
        private const MAX_REASON = 300;

        /** Aprueba todas las tarifas recibidas o ninguna. */
        function approve(array $data) {
            return $this->run('No se aprobaron las tarifas', function () use ($data) {
                $versions = $this->versions($data['rates'] ?? null);
                $note = $this->text($data['note'] ?? null);
                DB::transaction(function () use ($versions, $note) {
                    $ids = array_keys($versions);
                    $rates = Rate::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
                    if ($rates->count() !== count($ids)) {
                        $this->stop('Alguna ya no existe o no es de sus patios. Recargue la página');
                    }
                    if ($rates->contains('status', Rate::APPROVED)) {
                        $this->stop('Alguna ya estaba aprobada. Recargue la página');
                    }
                    if (RateHistory::whereIn('rate', $ids)->whereIn('action', [RateHistory::CREATED, RateHistory::UPDATED])->where('user', Auth::id())->exists()) {
                        $this->stop('Quien crea o edita una tarifa no la puede aprobar. Debe hacerlo otra persona');
                    }
                    $current = RateHistory::whereIn('rate', $ids)->groupBy('rate')->selectRaw('rate, MAX(id) as version')->pluck('version', 'rate');
                    foreach ($versions as $id => $version) {
                        if ((int) ($current[$id] ?? 0) !== $version) {
                            $this->stop("La tarifa $id cambió después de abrir la lista. Recargue la página y revísela");
                        }
                    }
                    DB::table('rates')->whereIn('id', $ids)->update([
                        'status' => Rate::APPROVED,
                        'approved_by' => Auth::id(),
                        'approved_at' => now(),
                    ]);
                    RateHistory::record($ids, RateHistory::APPROVED, $note);
                });
                $total = count($versions);
                return $this->message($total === 1 ? 'Se aprobó 1 tarifa' : "Se aprobaron $total tarifas");
            });
        }

        function remove(array $data, int $id) {
            return $this->run('No se quitó la aprobación', function () use ($data, $id) {
                $reason = $this->text($data['reason'] ?? null);
                if ($reason === null || mb_strlen($reason) < 5) {
                    $this->stop('Escriba el motivo');
                }
                DB::transaction(function () use ($id, $reason) {
                    $rate = Rate::lockForUpdate()->find($id);
                    if (!$rate || $rate->status !== Rate::APPROVED) {
                        $this->stop('La tarifa no está aprobada. Recargue la página');
                    }
                    if ($this->usedTickets($id)->exists()) {
                        $this->stop('Ya se usó en una liquidación. Para cambiar el valor, cree otra tarifa con una fecha de inicio más reciente');
                    }
                    DB::table('rates')->where('id', $id)->update(['status' => Rate::REMOVED, 'approved_by' => null, 'approved_at' => null]);
                    RateHistory::record([$id], RateHistory::REMOVED, $reason);
                });
                return $this->message('Se quitó la aprobación', 'La tarifa ya se puede corregir. No sirve para liquidar hasta que la aprueben otra vez');
            });
        }

        /** Movimientos de la tarifa y liquidaciones donde se aplicó. */
        function history(int $id) {
            return $this->run('No se cargó el historial', function () use ($id) {
                if (!Rate::whereKey($id)->exists()) {
                    $this->stop('La tarifa no existe o no es de sus patios');
                }
                $events = RateHistory::where('rate', $id)->orderByDesc('id')->get()->map(fn ($event) => [
                    'id' => $event->id,
                    'action' => $event->action,
                    'user' => $event->user_name,
                    'date' => $event->created_at->format('d/m/Y H:i'),
                    'reason' => $event->reason,
                    'data' => json_decode($event->data, true),
                ]);
                $settlements = [];
                foreach (['freight', 'material'] as $kind) {
                    $trips = Ticket::withoutGlobalScopes()->where("{$kind}_settlement_rate", $id)->whereNotNull("{$kind}_settlement")
                        ->groupBy("{$kind}_settlement")->selectRaw("{$kind}_settlement as settlement, COUNT(*) as trips")->pluck('trips', 'settlement');
                    foreach (Settlement::whereIn('id', $trips->keys())->orderByDesc('id')->get(['id', 'consecutive', 'date', 'type']) as $settlement) {
                        $settlements[] = [
                            'id' => $settlement->id,
                            'type' => $settlement->type,
                            'consecutive' => $settlement->consecutive,
                            'date' => date('d/m/Y', strtotime($settlement->date)),
                            'trips' => $trips[$settlement->id],
                        ];
                    }
                }
                return response()->json(['data' => ['events' => $events, 'settlements' => $settlements]], Response::HTTP_OK);
            });
        }

        private function usedTickets(int $id) {
            return Ticket::withoutGlobalScopes()->where(fn ($query) => $query
                ->where('freight_settlement_rate', $id)->orWhere('material_settlement_rate', $id));
        }

        /** Versión que vio el usuario por cada id de tarifa. */
        private function versions($rates): array {
            if (!is_array($rates) || !$rates) {
                $this->stop('Escoja al menos una tarifa');
            }
            if (count($rates) > self::MAX_RATES) {
                $this->stop('Apruebe máximo ' . self::MAX_RATES . ' tarifas a la vez');
            }
            $versions = [];
            foreach ($rates as $rate) {
                if (!is_array($rate) || !is_numeric($rate['id'] ?? null) || !is_numeric($rate['version'] ?? null)) {
                    $this->stop('Faltan datos. Recargue la página');
                }
                $versions[(int) $rate['id']] = (int) $rate['version'];
            }
            return $versions;
        }

        private function text($value): ?string {
            $value = is_string($value) ? trim($value) : '';
            if (mb_strlen($value) > self::MAX_REASON) {
                $this->stop('El texto debe tener máximo ' . self::MAX_REASON . ' caracteres');
            }
            return $value === '' ? null : $value;
        }

        private string $title = '';

        private function stop(string $detail): never {
            throw new RuleException($this->title, $detail);
        }

        private function run(string $title, \Closure $action) {
            $this->title = $title;
            try {
                return $action();
            } catch (RuleException $e) {
                return $e->toResponse();
            } catch (\Throwable $e) {
                report($e);
                return $this->message($title, 'Si este problema persiste, contacte con un administrador', Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        private function message(string $text, ?string $detail = null, int $status = Response::HTTP_OK) {
            return response()->json(['message' => [['text' => $text, 'detail' => $detail]]], $status);
        }
    }
