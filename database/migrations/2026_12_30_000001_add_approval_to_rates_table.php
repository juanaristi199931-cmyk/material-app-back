<?php

use App\Support\SchemaGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SETTLED_RATES = ['freight_settlement_rate', 'material_settlement_rate'];

    public function up(): void
    {
        SchemaGuard::columns('rates', [
            // P: pendiente, A: aprobada, R: le quitaron la aprobación. Solo A sirve para liquidar.
            'status' => fn (Blueprint $table) => $table->char('status', 1)->default('P'),
            'created_by' => fn (Blueprint $table) => $table->unsignedBigInteger('created_by')->nullable(),
            'approved_by' => fn (Blueprint $table) => $table->unsignedBigInteger('approved_by')->nullable(),
            'approved_at' => fn (Blueprint $table) => $table->timestamp('approved_at')->nullable(),
        ]);
        SchemaGuard::index('rates', ['status']);
        SchemaGuard::foreign('rates', 'created_by', 'users');
        SchemaGuard::foreign('rates', 'approved_by', 'users');

        // Sin llave foránea: el historial se conserva aunque se borre la tarifa.
        SchemaGuard::table('rate_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('rate');
            $table->string('action', 1);
            $table->unsignedBigInteger('user')->nullable();
            $table->string('user_name')->nullable();
            $table->string('reason', 300)->nullable();
            $table->json('data');
            $table->timestamp('created_at')->useCurrent();
        });
        SchemaGuard::index('rate_histories', ['rate']);

        // Vacío en un tiquete liquidado significa que se liquidó antes de este control.
        $columns = [];
        foreach (self::SETTLED_RATES as $column) {
            $columns[$column] = fn (Blueprint $table) => $table->unsignedBigInteger($column)->nullable();
        }
        SchemaGuard::columns('tickets', $columns);
        foreach (self::SETTLED_RATES as $column) {
            SchemaGuard::foreign('tickets', $column, 'rates');
        }
    }

    public function down(): void
    {
        SchemaGuard::refuseIfData('rate_histories');
        SchemaGuard::refuseIfData('tickets', self::SETTLED_RATES);
        SchemaGuard::dropColumns('tickets', self::SETTLED_RATES);
        Schema::dropIfExists('rate_histories');
        SchemaGuard::dropColumns('rates', ['status', 'created_by', 'approved_by', 'approved_at']);
    }
};
