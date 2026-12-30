<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TIMES = [
        'fill1_start', 'fill1_end', 'fill2_start', 'fill2_end',
        'quench_start', 'quench_end', 'pull_start', 'pull_end',
    ];
    private const TEMPERATURES = [
        'dome_temperature', 'temperature_before_open', 'temperature_at_open', 'floor_temperature',
    ];

    public function up(): void
    {
        // Detalle opcional del cargue y del descargue: lo que no se tomó en campo queda vacío.
        Schema::table('productions', function (Blueprint $table) {
            foreach (self::TIMES as $column) {
                $table->time($column)->nullable();
            }
            foreach (self::TEMPERATURES as $column) {
                $table->decimal($column, 6, 1)->nullable();
            }
            $table->decimal('level_height_1', 5, 2)->nullable();
            $table->decimal('level_height_2', 5, 2)->nullable();
            $table->string('observation', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('productions', fn (Blueprint $table) => $table->dropColumn([
            ...self::TIMES, ...self::TEMPERATURES, 'level_height_1', 'level_height_2', 'observation',
        ]));
    }
};
