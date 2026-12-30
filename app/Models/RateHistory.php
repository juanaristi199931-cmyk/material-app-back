<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Historial de cada tarifa. Solo se agregan registros: la aplicación no los cambia ni los borra. */
class RateHistory extends Model
{
    public const CREATED = 'C';
    public const UPDATED = 'U';
    public const DELETED = 'D';
    public const APPROVED = 'A';
    public const REMOVED = 'R';

    public $table = 'rate_histories';

    /** Guarda cómo está cada tarifa en este momento, con los nombres de hoy. */
    public static function record(array $ids, string $action, ?string $reason = null): void {
        $user = Auth::user();
        $rates = DB::table('rates as r')
            ->leftJoin('yards as oy', 'r.origin_yard', 'oy.id')
            ->leftJoin('yards as dy', 'r.destiny_yard', 'dy.id')
            ->leftJoin('thirds as ts', 'r.supplier', 'ts.id')
            ->leftJoin('thirds as tc', 'r.customer', 'tc.id')
            ->leftJoin('thirds as tcc', 'r.conveyor_company', 'tcc.id')
            ->leftJoin('materials as m', 'r.material', 'm.id')
            ->whereIn('r.id', $ids)
            ->get(['r.*', 'oy.name as origin', 'dy.name as destiny', 'ts.name as supplier_name', 'tc.name as customer_name', 'tcc.name as conveyor', 'm.name as material_name']);
        $rows = $rates->map(fn ($rate) => [
            'rate' => $rate->id,
            'action' => $action,
            'user' => $user?->id,
            'user_name' => $user?->name,
            'reason' => $reason,
            'created_at' => now(),
            'data' => json_encode([
                'movement' => $rate->movement,
                'origin' => $rate->movement === 'C' ? $rate->supplier_name : $rate->origin,
                'destiny' => $rate->movement === 'V' ? $rate->customer_name : $rate->destiny,
                'material' => $rate->material_name ?? 'TODOS',
                'conveyor' => $rate->conveyor,
                'startDate' => $rate->start_date,
                'finalDate' => $rate->final_date,
                'materialPrice' => $rate->material_price,
                'freightPrice' => $rate->freight_price,
                'totalPrice' => $rate->total_price,
                'roundTrip' => (int) $rate->round_trip,
                'observation' => $rate->observation,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
        foreach ($rows->chunk(300) as $chunk) {
            DB::table('rate_histories')->insert($chunk->values()->all());
        }
    }
}
