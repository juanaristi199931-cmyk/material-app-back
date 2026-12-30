<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Menú y permiso de la carga masiva de tarifas. Al crearse, lo reciben los roles que ya crean tarifas. */
class RateBulkSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::firstOrCreate(
            ['name' => 'rateBulk.create', 'guard_name' => 'api'],
            [
                'display_name' => 'Cargar tarifas de forma masiva',
                'group' => 'Carga masiva de tarifas',
                'group_id' => Permission::where('name', 'rate.list')->value('group_id') ?? Group::where('name', 'administration')->value('id'),
                'route' => '/rateBulk',
            ]
        );
        // Solo la primera vez: así no se devuelve a un rol lo que un administrador le quitó.
        if ($permission->wasRecentlyCreated) {
            foreach (Role::whereHas('permissions', fn ($query) => $query->where('name', 'rate.create'))->get() as $role) {
                $permission->assignRole($role);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
