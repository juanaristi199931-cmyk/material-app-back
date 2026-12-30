<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('productions', function (Blueprint $table) {
        $table->id();
        $table->double('capacity', 15,2);
        $table->double('performance', 15,2);
        $table->double('performance_ton', 15,2)->nullable();
        $table->unsignedBigInteger('oven');
        $table->unsignedBigInteger('starting');
        $table->unsignedBigInteger('medium');
        $table->unsignedBigInteger('finished');
        $table->date('date')->nullable();
        $table->date('date_download')->nullable();
        $table->time('time')->nullable();
        $table->time('time_download')->nullable();        
        $table->integer('hours');
        $table->boolean('finalized');
        $table->unsignedBigInteger('user')->nullable();
        $table->foreign('oven')->references('id')->on('ovens');
        $table->foreign('starting')->references('id')->on('materials');
        $table->foreign('medium')->references('id')->on('materials');
        $table->foreign('finished')->references('id')->on('materials');
        $table->foreign('user')->references('id')->on('users')->onDelete('set null');
        $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productions');
    }
};
