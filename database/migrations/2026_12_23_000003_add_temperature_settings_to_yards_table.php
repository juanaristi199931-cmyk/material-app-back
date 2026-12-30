<?php

use App\Support\SchemaGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        // Cada planta decide si toma temperaturas, aunque tenga hornos y ductos.
        SchemaGuard::columns('yards', [
            'oven_temperatures' => fn (Blueprint $table) => $table->boolean('oven_temperatures')->default(0),
            'flue_temperatures' => fn (Blueprint $table) => $table->boolean('flue_temperatures')->default(0),
            'temperature_points' => fn (Blueprint $table) => $table->string('temperature_points', 100)->nullable(),
            'temperature_alert_hours' => fn (Blueprint $table) => $table->unsignedSmallInteger('temperature_alert_hours')->nullable(),
        ]);
    }

    public function down(): void
    {
        SchemaGuard::refuseIfData('yards', ['temperature_points', 'temperature_alert_hours']);
        SchemaGuard::dropColumns('yards', ['oven_temperatures', 'flue_temperatures', 'temperature_points', 'temperature_alert_hours']);
    }
};
