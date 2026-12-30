<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Support\YardAccess;

/** Permiso para trabajar con todos los patios. Al crearse, lo reciben los roles que administran roles. */
class YardAccessSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::firstOrCreate(
            ['name' => YardAccess::PERMISSION, 'guard_name' => 'api'],
            [
                'display_name' => 'Trabajar con todos los patios (sin este permiso, solo los asignados al usuario)',
                'group' => 'Acceso a patios',
                'group_id' => Permission::where('name', 'yard.list')->value('group_id'),
                'route' => '/yard',
                'menu' => 0,
            ]
        );
        // Solo la primera vez: así no se devuelve a un rol lo que un administrador le quitó.
        if ($permission->wasRecentlyCreated) {
            foreach (Role::whereHas('permissions', fn ($query) => $query->where('name', 'role.update'))->get() as $role) {
                $permission->assignRole($role);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
