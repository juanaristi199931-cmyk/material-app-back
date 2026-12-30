<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Solo las plantas tienen baterías, hornos, ductos y chimeneas.
        Schema::table('yards', fn (Blueprint $table) => $table->boolean('is_plant')->default(0));
        DB::table('yards')
            ->whereIn('id', DB::table('batteries')->select('yard'))
            ->orWhereIn('id', DB::table('flues')->select('yard'))
            ->update(['is_plant' => 1]);
    }

    public function down(): void
    {
        Schema::table('yards', fn (Blueprint $table) => $table->dropColumn('is_plant'));
    }
};
