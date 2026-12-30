<?php

namespace App\Traits;

use App\Models\Scopes\AssignedYards;

/** Para los modelos cuya información pertenece a un patio. */
trait LimitedByYard
{
    protected static function bootLimitedByYard(): void {
        static::addGlobalScope(new AssignedYards);
    }
}
