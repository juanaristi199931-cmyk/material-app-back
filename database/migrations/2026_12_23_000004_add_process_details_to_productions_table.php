<?php

use App\Support\SchemaGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    private const TIMES = [
        'fill1_start', 'fill1_end', 'fill2_start', 'fill2_end',
        'quench_start', 'quench_end', 'pull_start', 'pull_end',
    ];
    private const TEMPERATURES = [
        'dome_temperature', 'temperature_before_open', 'temperature_at_open', 'floor_temperature',
    ];

    private const HEIGHTS = ['level_height_1', 'level_height_2'];

    public function up(): void
    {
        // Detalle opcional del cargue y del descargue: lo que no se tomó en campo queda vacío.
        $columns = [];
        foreach (self::TIMES as $column) {
            $columns[$column] = fn (Blueprint $table) => $table->time($column)->nullable();
        }
        foreach (self::TEMPERATURES as $column) {
            $columns[$column] = fn (Blueprint $table) => $table->decimal($column, 6, 1)->nullable();
        }
        foreach (self::HEIGHTS as $column) {
            $columns[$column] = fn (Blueprint $table) => $table->decimal($column, 5, 2)->nullable();
        }
        $columns['observation'] = fn (Blueprint $table) => $table->string('observation', 200)->nullable();
        SchemaGuard::columns('productions', $columns);
    }

    public function down(): void
    {
        $columns = [...self::TIMES, ...self::TEMPERATURES, ...self::HEIGHTS, 'observation'];
        SchemaGuard::refuseIfData('productions', $columns);
        SchemaGuard::dropColumns('productions', $columns);
    }
};
