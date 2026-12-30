<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Permisos para aprobar tarifas y el rol que los tiene. Ningún rol existente los recibe. */
class RateApprovalSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $created = false;
        foreach (['rate.approve' => 'Aprobar Tarifas', 'rate.removeApproval' => 'Quitar Aprobación'] as $name => $label) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'api'], [
                'display_name' => $label,
                'group' => 'Tarifas',
                'group_id' => Permission::where('name', 'rate.list')->value('group_id') ?? Group::where('name', 'administration')->value('id'),
                'route' => '/rate',
            ]);
            $created = $created || $permission->wasRecentlyCreated;
        }
        // Solo la primera vez: así no se devuelve lo que un administrador cambió después.
        if ($created) {
            Role::firstOrCreate(['name' => 'Aprobador de tarifas', 'guard_name' => 'api'], ['editable' => 1])
                ->givePermissionTo(['rate.list', 'rate.get', 'rate.approve', 'rate.removeApproval']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
