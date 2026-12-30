<?php

namespace App\Console\Commands;

use App\Support\DatabaseCheck;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckDatabase extends Command
{
    protected $signature = 'base:revisar';
    protected $description = 'Revisa si la base está lista para las migraciones nuevas. Solo consulta, no cambia nada';

    public function handle(): int {
        $this->line('Base: ' . DB::getDatabaseName() . ' en ' . config('database.connections.' . config('database.default') . '.host') . ', versión ' . DB::selectOne('SELECT VERSION() AS v')->v);
        ['errors' => $errors, 'warnings' => $warnings] = DatabaseCheck::structure();
        foreach ($errors as $text) {
            $this->error("IMPIDE MIGRAR: $text");
        }
        foreach ($warnings as $text) {
            $this->warn("Diferencia: $text");
        }
        if (!$errors) {
            foreach (DatabaseCheck::data() as $text) {
                $this->warn("Tenga en cuenta: $text");
            }
        }
        $ran = DB::table('migrations')->pluck('migration')->all();
        $pending = array_diff(array_map(fn ($file) => basename($file, '.php'), glob(database_path('migrations/*.php'))), $ran);
        $this->line('Migraciones pendientes: ' . (count($pending) ?: 'ninguna'));
        foreach ($pending as $name) {
            $this->line("  $name");
        }
        $errors ? $this->error('No migre todavía.') : $this->info('La estructura permite migrar. Haga antes un respaldo completo.');
        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
