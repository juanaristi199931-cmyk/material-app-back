<?php

namespace App\Support;

use RuntimeException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Compara la base con la estructura original (database/esquema_original.json). Solo consulta, nunca escribe. */
class DatabaseCheck
{
    /** Tablas que cambian las migraciones nuevas, o a las que apuntan sus llaves. */
    private const TOUCHED = ['batteries', 'ovens', 'yards', 'productions', 'rates', 'tickets', 'users', 'groups',
        'permissions', 'roles', 'role_has_permissions', 'model_has_permissions', 'model_has_roles'];
    private const FILE = 'esquema_original.json';

    public static function stopIfUnsafe(): void {
        $errors = self::structure()['errors'];
        if ($errors) {
            throw new RuntimeException("La base no tiene la estructura esperada. No se cambió nada:\n- " . implode("\n- ", $errors));
        }
    }

    /** @return array{errors: string[], warnings: string[]} errors impide migrar; warnings se debe revisar */
    public static function structure(): array {
        $expected = json_decode(file_get_contents(database_path(self::FILE)), true, 512, JSON_THROW_ON_ERROR);
        $actual = [];
        foreach (DB::select('SELECT table_name AS t, column_name AS c, column_type AS d, is_nullable AS n FROM information_schema.columns WHERE table_schema = DATABASE()') as $row) {
            $actual[$row->t][$row->c] = self::type($row->d) . ($row->n === 'YES' ? ' NULL' : '');
        }
        $errors = $warnings = [];
        foreach ($expected as $table => $columns) {
            $touched = in_array($table, self::TOUCHED, true);
            if (!isset($actual[$table])) {
                $touched ? $errors[] = "Falta la tabla $table" : $warnings[] = "Falta la tabla $table";
                continue;
            }
            foreach ($columns as $column => $type) {
                $found = $actual[$table][$column] ?? null;
                if ($found === $type || ($table === 'rates' && $column === 'material' && $found === "$type NULL")) {
                    continue;
                }
                $text = $found === null ? "Falta la columna $table.$column" : "$table.$column es \"$found\" y se esperaba \"$type\"";
                $touched && ($found === null || $column === 'id') ? $errors[] = $text : $warnings[] = $text;
            }
        }
        foreach (DB::select('SELECT table_name AS t, engine AS e FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = "BASE TABLE"') as $row) {
            if (in_array($row->t, self::TOUCHED, true) && strtolower((string) $row->e) !== 'innodb') {
                $errors[] = "La tabla {$row->t} usa el motor {$row->e}. Debe ser InnoDB para las llaves foráneas";
            }
        }
        return compact('errors', 'warnings');
    }

    /** Situaciones de los datos que conviene conocer antes de desplegar. */
    public static function data(): array {
        $notes = [];
        $has = fn ($permission) => fn ($query) => $query->from('model_has_roles as m')->join('role_has_permissions as h', 'h.role_id', 'm.role_id')
            ->join('permissions as p', 'p.id', 'h.permission_id')->whereColumn('m.model_id', 'users.id')->where('p.name', $permission);
        // Al desplegar, yard.all lo reciben los roles que administran roles.
        $all = DB::table('permissions')->where('name', 'yard.all')->exists() ? 'yard.all' : 'role.update';
        $without = DB::table('users')->where('active', 1)->whereNotExists($has($all))
            ->whereNotExists(fn ($query) => $query->from('users_yards')->whereColumn('users_yards.user', 'users.id'))->count();
        if ($without) {
            $notes[] = "$without usuarios activos no tienen patios asignados: no verán tiquetes hasta que se los asignen";
        }
        $pending = Schema::hasColumn('rates', 'status') ? DB::table('rates')->where('status', '<>', 'A')->count() : DB::table('rates')->count();
        if ($pending) {
            $notes[] = "$pending tarifas quedan sin aprobar: con ellas no se puede liquidar hasta que alguien las apruebe";
        }
        if (!DB::table('model_has_roles as m')->join('role_has_permissions as h', 'h.role_id', 'm.role_id')->join('permissions as p', 'p.id', 'h.permission_id')->where('p.name', 'rate.approve')->exists()) {
            $notes[] = 'Nadie puede aprobar tarifas todavía: hay que dar el rol "Aprobador de tarifas"';
        }
        return $notes;
    }

    /** Para volver a generar el archivo, solo desde una base creada con las migraciones originales. */
    public static function export(): array {
        $schema = [];
        foreach (DB::select('SELECT table_name AS t, column_name AS c, column_type AS d, is_nullable AS n FROM information_schema.columns WHERE table_schema = DATABASE() ORDER BY table_name, ordinal_position') as $row) {
            if ($row->t !== 'migrations' && !str_starts_with($row->t, 'oauth_')) {
                $schema[$row->t][$row->c] = self::type($row->d) . ($row->n === 'YES' ? ' NULL' : '');
            }
        }
        return $schema;
    }

    /** MySQL 8 ya no muestra el ancho de los enteros y MariaDB guarda json como longtext. */
    private static function type(string $type): string {
        $type = strtolower($type);
        return $type === 'json' ? 'longtext' : preg_replace('/^((?:big|medium|small|tiny)?int)\(\d+\)/', '$1', $type);
    }
}
