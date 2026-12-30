<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chimeneas (C) y ductos (D). Un ducto puede llegar a una chimenea.
        Schema::create('flues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('yard');
            $table->char('type', 1);
            $table->string('name', 100);
            $table->unsignedBigInteger('chimney')->nullable();
            $table->unsignedSmallInteger('temp_min');
            $table->unsignedSmallInteger('temp_max');
            $table->boolean('active')->default(1);
            $table->timestamps();
            $table->unique(['yard', 'name']);
            $table->foreign('yard')->references('id')->on('yards');
            $table->foreign('chimney')->references('id')->on('flues');
        });

        Schema::table('ovens', function (Blueprint $table) {
            $table->unsignedBigInteger('flue')->nullable();
            $table->foreign('flue')->references('id')->on('flues')->nullOnDelete();
        });

        Schema::create('oven_readings', function (Blueprint $table) {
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
            $table->unique(['production', 'measured_at']);
            $table->unique(['production', 'point']);
            $table->foreign('production')->references('id')->on('productions')->cascadeOnDelete();
            $table->foreign('oven')->references('id')->on('ovens');
            $table->foreign('user')->references('id')->on('users');
        });

        Schema::create('flue_readings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('flue');
            $table->dateTime('measured_at');
            $table->decimal('start', 6, 1)->nullable();
            $table->decimal('middle', 6, 1)->nullable();
            $table->decimal('end', 6, 1)->nullable();
            $table->string('observation', 200)->nullable();
            $table->unsignedBigInteger('user');
            $table->timestamps();
            $table->unique(['flue', 'measured_at']);
            $table->foreign('flue')->references('id')->on('flues');
            $table->foreign('user')->references('id')->on('users');
        });

        Schema::table('batteries', function (Blueprint $table) {
            $table->unsignedSmallInteger('temp_min')->nullable();
            $table->unsignedSmallInteger('temp_max')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('batteries', fn (Blueprint $table) => $table->dropColumn(['temp_min', 'temp_max']));
        Schema::dropIfExists('flue_readings');
        Schema::dropIfExists('oven_readings');
        Schema::table('ovens', function (Blueprint $table) {
            $table->dropForeign(['flue']);
            $table->dropColumn('flue');
        });
        Schema::dropIfExists('flues');
    }
};
