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
        Schema::create('users_yards', function (Blueprint $table) {
            $table->bigIncrements('id')->unsigned();
            $table->unsignedBigInteger('user');
            $table->unsignedBigInteger('yard');
            $table->foreign('user')->references('id')->on('users');
            $table->foreign('yard')->references('id')->on('yards');
            $table->unique(['user', 'yard'], 'user_yard');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users_yards');
    }
};
