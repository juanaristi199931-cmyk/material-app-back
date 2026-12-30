<?php

use App\Support\SchemaGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Solo las plantas tienen baterías, hornos, ductos y chimeneas.
        SchemaGuard::columns('yards', ['is_plant' => fn (Blueprint $table) => $table->boolean('is_plant')->default(0)]);
        DB::table('yards')
            ->whereIn('id', DB::table('batteries')->select('yard'))
            ->orWhereIn('id', DB::table('flues')->select('yard'))
            ->update(['is_plant' => 1]);
    }

    public function down(): void
    {
        SchemaGuard::dropColumns('yards', ['is_plant']);
    }
};
