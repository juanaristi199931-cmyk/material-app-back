<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Una tarifa de traslado sin material aplica para todos los materiales de la ruta.
        DB::statement('ALTER TABLE rates MODIFY material BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        // Falla si ya hay tarifas sin material: hay que asignarles uno antes de devolverse.
        DB::statement('ALTER TABLE rates MODIFY material BIGINT UNSIGNED NOT NULL');
    }
};
