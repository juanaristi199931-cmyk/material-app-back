<?php

use App\Support\SchemaGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chimeneas (C) y ductos (D). Un ducto puede llegar a una chimenea.
        SchemaGuard::table('flues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('yard');
            $table->char('type', 1);
            $table->string('name', 100);
            $table->unsignedBigInteger('chimney')->nullable();
            $table->unsignedSmallInteger('temp_min');
            $table->unsignedSmallInteger('temp_max');
            $table->boolean('active')->default(1);
            $table->timestamps();
        });
        SchemaGuard::index('flues', ['yard', 'name'], true);
        SchemaGuard::foreign('flues', 'yard', 'yards');
        SchemaGuard::foreign('flues', 'chimney', 'flues');

        SchemaGuard::columns('ovens', ['flue' => fn (Blueprint $table) => $table->unsignedBigInteger('flue')->nullable()]);
        SchemaGuard::foreign('ovens', 'flue', 'flues', 'set null');

        SchemaGuard::table('oven_readings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('production');
            $table->unsignedBigInteger('oven');
            $table->dateTime('measured_at');
            $table->decimal('hours', 7, 2);
            $table->unsignedSmallInteger('point')->nullable();
            $table->decimal('temperature', 6, 1);
            $table->string('observation', 200)->nullable();
            $table->unsignedBigInteger('user');
            $table->timestamps();
        });
        SchemaGuard::index('oven_readings', ['production', 'measured_at'], true);
        SchemaGuard::index('oven_readings', ['production', 'point'], true);
        SchemaGuard::foreign('oven_readings', 'production', 'productions', 'cascade');
        SchemaGuard::foreign('oven_readings', 'oven', 'ovens');
        SchemaGuard::foreign('oven_readings', 'user', 'users');

        SchemaGuard::table('flue_readings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('flue');
            $table->dateTime('measured_at');
            $table->decimal('start', 6, 1)->nullable();
            $table->decimal('middle', 6, 1)->nullable();
            $table->decimal('end', 6, 1)->nullable();
            $table->string('observation', 200)->nullable();
            $table->unsignedBigInteger('user');
            $table->timestamps();
        });
        SchemaGuard::index('flue_readings', ['flue', 'measured_at'], true);
        SchemaGuard::foreign('flue_readings', 'flue', 'flues');
        SchemaGuard::foreign('flue_readings', 'user', 'users');

        SchemaGuard::columns('batteries', [
            'temp_min' => fn (Blueprint $table) => $table->unsignedSmallInteger('temp_min')->nullable(),
            'temp_max' => fn (Blueprint $table) => $table->unsignedSmallInteger('temp_max')->nullable(),
        ]);
    }

    public function down(): void
    {
        foreach (['oven_readings', 'flue_readings', 'flues'] as $table) {
            SchemaGuard::refuseIfData($table);
        }
        SchemaGuard::refuseIfData('batteries', ['temp_min', 'temp_max']);
        SchemaGuard::dropColumns('batteries', ['temp_min', 'temp_max']);
        Schema::dropIfExists('flue_readings');
        Schema::dropIfExists('oven_readings');
        SchemaGuard::dropColumns('ovens', ['flue']);
        Schema::dropIfExists('flues');
    }
};
