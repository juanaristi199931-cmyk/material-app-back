<?php

use App\Support\SchemaGuard;
use Database\Seeders\PlantSeeder;
use Database\Seeders\RateApprovalSeeder;
use Database\Seeders\RateBulkSeeder;
use Database\Seeders\TicketMenuSeeder;
use Database\Seeders\YardAccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos, roles y menús de la versión nueva. Así "php artisan migrate" deja todo listo, sin comandos aparte.
 * Antes guarda en permission_backups cómo estaban, para poder devolverse.
 */
return new class extends Migration
{
    private const NEW = ['plant.manage', 'ovenMap.list', 'ovenMap.charge', 'ovenMap.discharge', 'ovenMap.state', 'ovenTemperature.list',
        'ovenTemperature.register', 'ovenTemperature.delete', 'rateBulk.create', 'yard.all', 'rate.approve', 'rate.removeApproval'];
    private const TABLES = ['permissions', 'role_has_permissions', 'model_has_permissions'];

    public function up(): void
    {
        SchemaGuard::table('permission_backups', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('table_name', 64);
            $table->json('data');
            $table->timestamp('created_at')->useCurrent();
        });
        // En una instalación nueva todavía no hay permisos: los crea DatabaseSeeder.
        if (!DB::table('permissions')->exists()) {
            return;
        }
        DB::transaction(function () {
            if (!DB::table('permission_backups')->exists()) {
                foreach (self::TABLES as $table) {
                    foreach (DB::table($table)->get()->chunk(500) as $rows) {
                        DB::table('permission_backups')->insert($rows->map(fn ($row) => ['table_name' => $table, 'data' => json_encode($row, JSON_UNESCAPED_UNICODE)])->values()->all());
                    }
                }
            }
            // Rutas con espacios o saltos de línea invisibles: el menú abría una pantalla en blanco.
            foreach (DB::table('permissions')->get(['id', 'route']) as $permission) {
                if (trim($permission->route) !== $permission->route) {
                    DB::table('permissions')->where('id', $permission->id)->update(['route' => trim($permission->route)]);
                }
            }
            foreach ([PlantSeeder::class, RateBulkSeeder::class, YardAccessSeeder::class, TicketMenuSeeder::class, RateApprovalSeeder::class] as $seeder) {
                app($seeder)->run();
            }
            // Se había creado como no editable y un administrador no podía ajustarlo.
            DB::table('roles')->where('name', 'Aprobador de tarifas')->update(['editable' => 1]);
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $role = DB::table('roles')->where('name', 'Aprobador de tarifas')->value('id');
        if ($role && DB::table('model_has_roles')->where('role_id', $role)->exists()) {
            throw new RuntimeException('No se devolvió la migración: hay usuarios con el rol "Aprobador de tarifas". Quíteselo primero.');
        }
        DB::transaction(function () use ($role) {
            $backup = DB::table('permission_backups')->orderBy('id')->get()->groupBy('table_name')
                ->map(fn ($rows) => $rows->map(fn ($row) => json_decode($row->data, true, 512, JSON_THROW_ON_ERROR)));
            $before = ($backup['permissions'] ?? collect())->keyBy('id');
            if ($before->isEmpty()) {
                return;
            }
            DB::table('permissions')->whereIn('name', self::NEW)->whereNotIn('id', $before->keys())->delete();
            if ($role && !$before->contains('name', 'rate.approve')) {
                DB::table('roles')->where('id', $role)->delete();
            }
            // Vuelven los permisos retirados, con los roles y usuarios que los tenían, y los nombres anteriores del menú.
            $retired = $before->keys()->diff(DB::table('permissions')->pluck('id'));
            foreach ($before as $id => $permission) {
                $retired->contains($id)
                    ? DB::table('permissions')->insert($permission)
                    : DB::table('permissions')->where('id', $id)->update($permission);
            }
            foreach (['role_has_permissions', 'model_has_permissions'] as $table) {
                foreach (($backup[$table] ?? collect())->whereIn('permission_id', $retired) as $row) {
                    if ($table !== 'role_has_permissions' || DB::table('roles')->where('id', $row['role_id'])->exists()) {
                        DB::table($table)->insert($row);
                    }
                }
            }
        });
        Schema::dropIfExists('permission_backups');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
