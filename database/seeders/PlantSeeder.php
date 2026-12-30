<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos de Plantas y hornos, el mapa y las temperaturas, y retiro de los menús que reemplazan.
 * Se puede ejecutar varias veces: no devuelve a un rol lo que un administrador le quitó.
 */
class PlantSeeder extends Seeder
{
    /** permiso nuevo => [nombre, menú, grupo, permisos anteriores que lo dan] */
    private const PERMISSIONS = [
        'plant.manage' => ['Configurar plantas, hornos y ductos', 'Plantas y Hornos', 'configuration', ['batterie.create', 'batterie.update', 'ovenTemperature.configure']],
        'ovenMap.list' => ['Ver mapa de hornos', 'Mapa de Hornos', 'productions', ['production.list']],
        'ovenMap.charge' => ['Cargar hornos por lote', 'Mapa de Hornos', 'productions', ['oven.update']],
        'ovenMap.discharge' => ['Descargar hornos por lote', 'Mapa de Hornos', 'productions', ['oven.update']],
        'ovenMap.state' => ['Cambiar estado de hornos', 'Mapa de Hornos', 'productions', ['oven.update']],
        'ovenTemperature.list' => ['Ver temperaturas', 'Temperaturas', 'productions', []],
        'ovenTemperature.register' => ['Registrar temperaturas', 'Temperaturas', 'productions', []],
        'ovenTemperature.delete' => ['Borrar temperaturas', 'Temperaturas', 'productions', []],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = Role::where('name', 'Administrador')->where('guard_name', 'api')->first();
        foreach (self::PERMISSIONS as $name => [$label, $menu, $group, $previous]) {
            $permission = Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'api'],
                ['display_name' => $label, 'group' => $menu, 'group_id' => Group::where('name', $group)->value('id'), 'route' => '/' . explode('.', $name)[0]]
            );
            $roles = Role::whereHas('permissions', fn ($query) => $query->whereIn('name', $previous))->get();
            if ($permission->wasRecentlyCreated && $admin) {
                $roles->push($admin);
            }
            foreach ($roles->unique('id') as $role) {
                $permission->assignRole($role);
            }
        }
        // Menús retirados. production.* se repetía con productionAdmin.*, que es el que queda.
        Permission::whereIn('name', ['ovenTemperature.configure', 'productionAdmin.create'])
            ->orWhere('name', 'like', 'batterie.%')->orWhere('name', 'like', 'oven.%')->orWhere('name', 'like', 'production.%')
            ->get()->each(fn ($permission) => $permission->delete());
        Permission::where('name', 'like', 'movement.%')->update(['group' => 'Exportar a TNS']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
