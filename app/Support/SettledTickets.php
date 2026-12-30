<?php

namespace App\Support;

use App\Models\Settlement;
use App\Models\Ticket;

/**
 * Tiquetes que ya se usaron para pagar y no se pueden cambiar ni borrar.
 * En un traslado se liquida el despacho con el peso de la recepción: por eso la recepción también queda bloqueada.
 */
class SettledTickets
{
    /** Motivo del bloqueo por id de tiquete. Los que no aparecen están libres. */
    public function find(array $ids): array {
        $tickets = Ticket::withoutGlobalScopes()
            ->whereIn('id', $ids)
            ->get(['id', 'type', 'referral_number', 'freight_settlement', 'material_settlement']);
        $referrals = $tickets->where('type', 'R')->pluck('referral_number')->filter()->unique()->values();
        $dispatches = $referrals->isEmpty() ? collect() : Ticket::withoutGlobalScopes()
            ->where('type', 'D')
            ->whereIn('referral_number', $referrals)
            ->whereNotNull('freight_settlement')
            ->pluck('freight_settlement', 'referral_number');

        $used = [];
        foreach ($tickets as $ticket) {
            $settlement = $ticket->freight_settlement ?? $ticket->material_settlement
                ?? ($ticket->type === 'R' ? $dispatches->get($ticket->referral_number) : null);
            if ($settlement !== null) {
                $used[$ticket->id] = $settlement;
            }
        }
        $settlements = Settlement::withoutGlobalScopes()->whereIn('id', array_unique($used))->get(['id', 'type', 'consecutive'])->keyBy('id');
        return array_map(function ($id) use ($settlements) {
            $settlement = $settlements->get($id);
            $name = $settlement ? ($settlement->type === 'F' ? 'de flete ' : 'de material ') . $settlement->consecutive : $id;
            return 'Ya está en la liquidación ' . $name . '. Para corregirlo, primero hay que eliminar esa liquidación';
        }, $used);
    }

    public function reason(int $id): ?string {
        return $this->find([$id])[$id] ?? null;
    }
}
