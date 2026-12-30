<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rates', function (Blueprint $table) {
            // P: pendiente, A: aprobada, R: le quitaron la aprobación. Solo A sirve para liquidar.
            $table->char('status', 1)->default('P')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            foreach (['created_by', 'approved_by'] as $column) {
                $table->foreign($column)->references('id')->on('users');
            }
        });

        // Sin llave foránea: el historial se conserva aunque se borre la tarifa.
        Schema::create('rate_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('rate')->index();
            $table->string('action', 1);
            $table->unsignedBigInteger('user')->nullable();
            $table->string('user_name')->nullable();
            $table->string('reason', 300)->nullable();
            $table->json('data');
            $table->timestamp('created_at')->useCurrent();
        });

        // Vacío en un tiquete liquidado significa que se liquidó antes de este control.
        Schema::table('tickets', function (Blueprint $table) {
            foreach (['freight_settlement_rate', 'material_settlement_rate'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
                $table->foreign($column)->references('id')->on('rates');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            foreach (['freight_settlement_rate', 'material_settlement_rate'] as $column) {
                $table->dropForeign([$column]);
                $table->dropColumn($column);
            }
        });
        Schema::dropIfExists('rate_histories');
        Schema::table('rates', function (Blueprint $table) {
            foreach (['created_by', 'approved_by'] as $column) {
                $table->dropForeign([$column]);
            }
            $table->dropColumn(['status', 'created_by', 'approved_by', 'approved_at']);
        });
    }
};
