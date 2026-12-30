<?php

namespace App\Support;

use Closure;
use RuntimeException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pasos de migración que se pueden repetir. MySQL y MariaDB no deshacen un ALTER TABLE que ya terminó:
 * si una migración se corta a la mitad, al ejecutarla otra vez solo hace lo que falta.
 */
class SchemaGuard
{
    /** @param array<string, Closure> $columns nombre => fn (Blueprint $table) que la crea */
    public static function columns(string $table, array $columns): void {
        $missing = array_filter($columns, fn ($name) => !Schema::hasColumn($table, $name), ARRAY_FILTER_USE_KEY);
        if ($missing) {
            Schema::table($table, function (Blueprint $blueprint) use ($missing) {
                foreach ($missing as $create) {
                    $create($blueprint);
                }
            });
        }
    }

    public static function table(string $table, Closure $create): void {
        if (!Schema::hasTable($table)) {
            Schema::create($table, $create);
        }
    }

    public static function foreign(string $table, string $column, string $on, ?string $onDelete = null): void {
        if (self::hasForeign($table, $column)) {
            return;
        }
        Schema::table($table, function (Blueprint $blueprint) use ($column, $on, $onDelete) {
            $foreign = $blueprint->foreign($column)->references('id')->on($on);
            if ($onDelete) {
                $foreign->onDelete($onDelete);
            }
        });
    }

    public static function index(string $table, array $columns, bool $unique = false): void {
        $name = strtolower($table . '_' . implode('_', $columns) . ($unique ? '_unique' : '_index'));
        $exists = DB::table('information_schema.statistics')->whereRaw('table_schema = DATABASE()')
            ->where('table_name', $table)->where('index_name', $name)->exists();
        if (!$exists) {
            Schema::table($table, fn (Blueprint $blueprint) => $unique ? $blueprint->unique($columns, $name) : $blueprint->index($columns, $name));
        }
    }

    public static function dropColumns(string $table, array $columns): void {
        $columns = array_values(array_filter($columns, fn ($column) => Schema::hasColumn($table, $column)));
        foreach ($columns as $column) {
            if (self::hasForeign($table, $column)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign([$column]));
            }
        }
        if ($columns) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($columns));
        }
    }

    /** Para down(): se detiene si al devolverse se perderían datos escritos por los usuarios. */
    public static function refuseIfData(string $table, array $columns = []): void {
        if (!Schema::hasTable($table)) {
            return;
        }
        $columns = array_filter($columns, fn ($column) => Schema::hasColumn($table, $column));
        $query = DB::table($table);
        if (func_num_args() > 1) {
            if (!$columns) {
                return;
            }
            $query->where(function ($where) use ($columns) {
                foreach ($columns as $column) {
                    $where->orWhereNotNull($column);
                }
            });
        }
        if ($count = $query->count()) {
            throw new RuntimeException("No se devolvió la migración: $table tiene $count registros con datos que se perderían. Guárdelos y vacíelos primero, o restaure el respaldo completo.");
        }
    }

    private static function hasForeign(string $table, string $column): bool {
        return DB::table('information_schema.key_column_usage')->whereRaw('table_schema = DATABASE()')
            ->where('table_name', $table)->where('column_name', $column)->whereNotNull('referenced_table_name')->exists();
    }
}
