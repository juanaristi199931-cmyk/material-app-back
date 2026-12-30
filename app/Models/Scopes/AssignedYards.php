<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\DB;
use App\Support\YardAccess;

/**
 * Deja ver solo la información de los patios permitidos, en cualquier consulta del modelo.
 * La regla depende de la tabla consultada y no del modelo, porque algunos reportes usan un modelo con otra tabla.
 */
class AssignedYards implements Scope
{
    public function apply(Builder $builder, Model $model): void {
        $yards = app(YardAccess::class)->limit();
        if ($yards === null) {
            return;
        }
        $parts = preg_split('/\s+as\s+/i', (string) $builder->getQuery()->from);
        $table = trim($parts[0]);
        $name = trim($parts[1] ?? $table);

        match ($table) {
            'adjustments' => $builder->whereIn("$name.yard", $yards),
            'productions' => $builder->whereIn("$name.oven", DB::table('ovens as yo')->select('yo.id')
                ->join('batteries as yb', 'yo.batterie', 'yb.id')->whereIn('yb.yard', $yards)),
            // Con uno de los dos patios basta: quien recibe un traslado necesita ver el despacho.
            'tickets', 'rates' => $builder->where(fn ($query) => $query
                ->whereIn("$name.origin_yard", $yards)->orWhereIn("$name.destiny_yard", $yards)),
            // Sus totales suman todos los tiquetes: se ve completa o no se ve.
            'settlements' => $builder->where(function ($query) use ($name, $yards) {
                foreach (['freight_settlement', 'material_settlement'] as $column) {
                    $query->whereNotIn("$name.id", $this->foreignTickets($yards)->whereNotNull("yt.$column")->select("yt.$column"));
                }
                $query->where(fn ($some) => $some
                    ->whereIn("$name.id", DB::table('tickets')->whereNotNull('freight_settlement')->select('freight_settlement'))
                    ->orWhereIn("$name.id", DB::table('tickets')->whereNotNull('material_settlement')->select('material_settlement')));
            }),
            'movements' => $builder
                ->whereIn("$name.id", DB::table('movements_tickets')->select('movement'))
                ->whereNotIn("$name.id", $this->foreignTickets($yards)
                    ->join('movements_tickets as ym', 'yt.id', 'ym.ticket')->select('ym.movement')),
            default => null,
        };
    }

    private function foreignTickets(array $yards) {
        return DB::table('tickets as yt')
            ->whereNotIn(DB::raw('COALESCE(yt.origin_yard, 0)'), $yards)
            ->whereNotIn(DB::raw('COALESCE(yt.destiny_yard, 0)'), $yards);
    }
}
