<?php

use App\Support\DatabaseCheck;
use App\Support\SchemaGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        // Es la primera migración nueva: si la base no es la esperada, se detiene aquí, antes de cambiar algo.
        DatabaseCheck::stopIfUnsafe();

        SchemaGuard::columns('batteries', [
            'cycle_hours' => fn (Blueprint $table) => $table->unsignedSmallInteger('cycle_hours')->nullable()->after('performance'),
        ]);
    }

    public function down(): void
    {
        SchemaGuard::refuseIfData('batteries', ['cycle_hours']);
        SchemaGuard::dropColumns('batteries', ['cycle_hours']);
    }
};
