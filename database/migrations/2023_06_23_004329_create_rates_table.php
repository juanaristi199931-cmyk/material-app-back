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
        Schema::create('rates', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->string('movement', 1)->collation('utf8mb4_unicode_ci');
            $table->unsignedBigInteger('origin_yard')->nullable();
            $table->unsignedBigInteger('destiny_yard')->nullable();
            $table->unsignedBigInteger('supplier')->nullable();
            $table->unsignedBigInteger('customer')->nullable();
            $table->date('start_date');
            $table->date('final_date')->nullable();
            $table->unsignedBigInteger('material');
            $table->unsignedBigInteger('conveyor_company')->nullable();
            $table->double('material_price', 10,2)->nullable();
            $table->double('freight_price', 10,2);
            $table->double('total_price', 10,2)->nullable();
            $table->text('observation')->nullable()->collation('utf8mb4_unicode_ci');
            $table->boolean('round_trip')->default(0);
            $table->foreign('origin_yard')->references('id')->on('yards');
            $table->foreign('destiny_yard')->references('id')->on('yards');
            $table->foreign('supplier')->references('id')->on('thirds');
            $table->foreign('customer')->references('id')->on('thirds');
            $table->foreign('material')->references('id')->on('materials');
            $table->foreign('conveyor_company')->references('id')->on('thirds');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rates');
    }
};
