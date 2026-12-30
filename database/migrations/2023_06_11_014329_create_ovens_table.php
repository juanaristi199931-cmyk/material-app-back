<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ovens', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('name', 150)->collation('utf8mb4_unicode_ci');
            $table->boolean('active')->nullable()->default(1);
            $table->unsignedBigInteger('batterie');
            $table->double('capacity', 15,2);
            $table->double('performance', 15,2);
            $table->unsignedBigInteger('starting')->default(11);
            $table->unsignedBigInteger('medium')->default(15);
            $table->unsignedBigInteger('finished')->default(6);
            $table->tinyInteger('load')->default(0);
            $table->date('date')->nullable();
            $table->time('time')->nullable();
            $table->integer('hours')->nullable();
            $table->date('date_download')->nullable();
            $table->time('time_download')->nullable();
            $table->double('performance_ton', 15,2)->nullable();
            $table->foreign('batterie')->references('id')->on('batteries');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ovens');
    }
};
