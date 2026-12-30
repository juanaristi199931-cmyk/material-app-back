<?php

namespace App\Traits;

use Illuminate\Support\Collection;
use App\Models\Rate;
use App\Models\Ticket;
use App\Support\RuleException;
use App\Support\SettlementAmounts;

/**
 * Lo común de liquidar fletes y material: el precio sale de la tarifa aprobada y nunca de la pantalla.
 * Cada servicio define KIND ('freight' o 'material').
 */
trait RatedSettlements
{
    /** Motivo por el que un viaje no se puede liquidar, o NULL. Va en el select de la consulta de tiquetes. */
    private function rateErrorSql(string $price): string {
        $name = self::KIND === 'freight' ? 'flete' : 'material';
        return "CASE WHEN r.id IS NULL THEN \"Sin tarifa aprobada\"
            WHEN COALESCE($price, 0) <= 0 THEN CONCAT(\"La tarifa \", r.id, \" tiene el $name en 0\") END as rateError";
    }

    /** Viajes que envió la pantalla, por id de tiquete. */
    private function sentTrips(array $data): Collection {
        $trips = collect(is_array($data['tickets'] ?? null) ? $data['tickets'] : [])->filter(fn ($trip) => is_array($trip) && isset($trip['id']))->keyBy('id');
        if ($trips->isEmpty()) {
            $this->stop('No hay viajes para liquidar');
        }
        return $trips;
    }

    /**
     * Viajes con su tarifa y sus valores. $rows son los tiquetes consultados otra vez en la base, ya bloqueados.
     * Las tarifas también quedan bloqueadas: nadie les quita la aprobación mientras se liquida.
     */
    private function ratedLines(Collection $trips, Collection $rows): array {
        if ($rows->count() !== $trips->count()) {
            $this->stop('Uno o varios viajes ya no están pendientes o no corresponden a ese tercero. Consulte otra vez los tiquetes');
        }
        $wrong = $rows->first(fn ($row) => $row->rateError !== null);
        if ($wrong) {
            $this->stop("Remisión {$wrong->referralNumber}: {$wrong->rateError}");
        }
        $rateIds = $rows->pluck('rateId')->unique();
        if (Rate::withoutGlobalScopes()->whereIn('id', $rateIds)->lockForUpdate()->get()->where('status', Rate::APPROVED)->count() !== $rateIds->count()) {
            $this->stop('A una de las tarifas le quitaron la aprobación. Consulte otra vez los tiquetes');
        }
        $lines = [];
        foreach ($rows as $row) {
            $trip = $trips[$row->id];
            $price = SettlementAmounts::number($row->{self::KIND . 'Price'}, 2, 'valor de la tarifa');
            $receipt = !empty($trip['settleReceiptWeight']);
            $weight = $receipt
                ? $this->receiptWeight($trip, $row->type, $row->materialUnit, [$row->auxNetWeight])
                : SettlementAmounts::number($row->netWeight, 2, 'peso');
            $lines[$row->id] = $this->line($trip, $price, $weight, $receipt, SettlementAmounts::net($weight, $price), (int) ($row->applyConversionFactor ?? 0) === 1)
                + ['rate' => $row->rateId];
        }
        return $lines;
    }

    /**
     * Viajes de una liquidación que se está modificando. Conservan el valor con que se liquidaron;
     * solo puede cambiar si se paga el peso despachado o el recibido.
     */
    private function settledLines(Collection $trips, int $settlement): array {
        $tickets = Ticket::withoutGlobalScopes()->from('tickets as t')
            ->join('materials as m', 't.material', 'm.id')
            ->where('t.' . self::KIND . '_settlement', $settlement)
            ->select('t.*', 'm.unit as materialUnit', 'm.apply_conversion_factor as conversion')
            ->lockForUpdate()->get()->keyBy('id');
        if ($tickets->count() !== $trips->count() || $trips->keys()->diff($tickets->keys())->isNotEmpty()) {
            $this->stop('Los viajes no son los de esta liquidación. Ábrala otra vez');
        }
        $received = Ticket::withoutGlobalScopes()->where('type', 'R')
            ->whereIn('referral_number', $tickets->where('type', 'D')->pluck('referral_number'))->pluck('net_weight', 'referral_number');
        $lines = [];
        foreach ($tickets as $id => $ticket) {
            $trip = $trips[$id];
            $price = $this->decimal($ticket->{self::KIND . '_settlement_unit_value'});
            $net = $this->decimal($ticket->{self::KIND . '_settlement_net_value'});
            $weight = $this->decimal($ticket->{self::KIND . '_weight_settled'});
            $wasReceipt = (bool) $ticket->{self::KIND . '_settle_receipt_weight'};
            $receipt = !empty($trip['settleReceiptWeight']);
            $newWeight = $weight;
            if ($receipt) {
                $options = array_filter([$wasReceipt ? $weight : null, $received[$ticket->referral_number] ?? null], fn ($value) => $value !== null);
                $newWeight = $this->receiptWeight($trip, $ticket->type === 'D' ? 'T' : $ticket->type, $ticket->materialUnit, $options);
            } elseif ($wasReceipt) {
                $newWeight = $ticket->materialUnit === 'U' ? '1.00' : $this->decimal($ticket->net_weight);
            }
            if ($receipt !== $wasReceipt || bccomp($newWeight, $weight, 2) !== 0) {
                $net = SettlementAmounts::net($newWeight, $price);
            }
            $lines[$id] = $this->line($trip, $price, $newWeight, $receipt, $net, (int) $ticket->conversion === 1 || (int) $ticket->material_apply_conversion_factor === 1);
        }
        return $lines;
    }

    private function line(array $trip, string $price, string $weight, bool $receipt, string $net, bool $conversion): array {
        SettlementAmounts::mustMatch($trip['unitValue'] ?? null, $price);
        SettlementAmounts::mustMatch($trip['netValue'] ?? null, $net);
        return compact('price', 'weight', 'receipt', 'net', 'conversion');
    }

    /** En un traslado es el peso de la recepción. En compras y ventas lo escribe el usuario, porque la app no lo tiene. */
    private function receiptWeight(array $trip, string $type, string $unit, array $received): string {
        if ($unit === 'U' || (self::KIND === 'freight' && $type === 'C')) {
            $this->stop('Uno de los viajes no se puede liquidar por cantidad recibida');
        }
        $weight = SettlementAmounts::number($trip['weightSettled'] ?? null, 2, 'peso recibido');
        if (bccomp($weight, '0', 2) <= 0) {
            $this->stop('Falta el peso recibido de uno de los viajes');
        }
        if ($type === 'T' && !collect($received)->contains(fn ($value) => bccomp($this->decimal($value), $weight, 2) === 0)) {
            $this->stop('El peso recibido de un traslado debe ser el del tiquete de recepción');
        }
        return $weight;
    }

    private function decimal($value): string {
        return number_format((float) str_replace(',', '', (string) $value), 2, '.', '');
    }

    private function stop(string $detail): never {
        throw new RuleException('No se guardó la liquidación', $detail);
    }
}
