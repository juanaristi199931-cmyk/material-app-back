<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserYard;
use App\Models\Yard;

/**
 * Patios con los que puede trabajar quien hace la consulta.
 * Los roles con el permiso "yard.all" trabajan con todos; los demás, solo con los asignados al usuario.
 */
class YardAccess
{
    public const PERMISSION = 'yard.all';

    private array $limits = [];

    /** Ids de los patios permitidos, o null si no hay límite. Sin usuario (consola) no se limita. */
    public function limit(?User $user = null): ?array {
        $user = $user ?? Auth::user();
        if (!$user) {
            return null;
        }
        if (!array_key_exists($user->id, $this->limits)) {
            $this->limits[$user->id] = $user->can(self::PERMISSION)
                ? null
                : UserYard::where('user', $user->id)->pluck('yard')->map(fn ($id) => (int) $id)->unique()->values()->all();
        }
        return $this->limits[$user->id];
    }

    public function ids(?User $user = null): Collection {
        $limit = $this->limit($user);
        return $limit === null ? Yard::pluck('id') : collect($limit);
    }

    public function allows($yard): bool {
        $limit = $this->limit();
        return $limit === null || in_array((int) $yard, $limit, true);
    }

    /** Error si el tiquete no se registra desde un patio propio: sale del origen (D, V) o entra al destino (R, C). */
    public function ticketError(?string $type, $origin, $destiny): ?string {
        $leaves = in_array($type, ['D', 'V'], true);
        $yard = $leaves ? $origin : $destiny;
        if (!in_array($type, ['D', 'V', 'R', 'C'], true) || !$yard || $this->allows($yard)) {
            return null;
        }
        return ($leaves ? 'El patio de despacho' : 'El patio de destino') . ' no está entre los patios asignados a su usuario';
    }

    /** Un traslado se ve desde sus dos patios, pero cada tiquete solo lo cambia el patio que lo registra. */
    public function ownsTicket(Ticket $ticket): bool {
        return $this->ticketError($ticket->type, $ticket->origin_yard, $ticket->destiny_yard) === null;
    }

    /** Error si la tarifa no toca un patio propio. En un traslado basta uno de los dos. */
    public function rateError(?string $movement, $origin, $destiny): ?string {
        $yards = array_filter(['T' => [$origin, $destiny], 'V' => [$origin], 'C' => [$destiny]][$movement] ?? []);
        foreach ($yards as $yard) {
            if ($this->allows($yard)) {
                return null;
            }
        }
        return $yards ? 'La tarifa no incluye ninguno de los patios asignados a su usuario' : null;
    }

    /** Si pide tiquetes que no puede ver, falta alguno en esta cuenta. */
    public function seesTickets(array $ids): bool {
        $ids = array_unique(array_map('intval', $ids));
        return $this->limit() === null || Ticket::whereIn('id', $ids)->count() === count($ids);
    }

    public function denied(string $text, string $detail = 'Incluye información de patios que no tiene asignados') {
        return response()->json(['message' => [['text' => $text, 'detail' => $detail]]], Response::HTTP_FORBIDDEN);
    }
}
