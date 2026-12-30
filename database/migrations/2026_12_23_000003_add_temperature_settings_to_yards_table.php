<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cada planta decide si toma temperaturas, aunque tenga hornos y ductos.
        Schema::table('yards', function (Blueprint $table) {
            $table->boolean('oven_temperatures')->default(0);
            $table->boolean('flue_temperatures')->default(0);
            $table->string('temperature_points', 100)->nullable();
            $table->unsignedSmallInteger('temperature_alert_hours')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('yards', fn (Blueprint $table) => $table->dropColumn([
            'oven_temperatures', 'flue_temperatures', 'temperature_points', 'temperature_alert_hours',
        ]));
    }
};
