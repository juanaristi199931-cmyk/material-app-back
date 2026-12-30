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
        // Sin esta revisión, MySQL en modo no estricto dejaría el material en 0.
        if ($count = DB::table('rates')->whereNull('material')->count()) {
            throw new RuntimeException("No se devolvió la migración: hay $count tarifas sin material. Asígneles uno primero.");
        }
        DB::statement('ALTER TABLE rates MODIFY material BIGINT UNSIGNED NOT NULL');
    }
};
