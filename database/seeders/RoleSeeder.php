<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::create(['name' => 'Administrador', 'editable' => 0, 'guard_name' => 'api']);
        $adminUser = User::where('document_number', 'admin')->first();
        $adminUser->assignRole('Administrador');
        $groupConfigurations = Group::where('name', 'configuration')->value('id');
        $groupAdministration = Group::where('name', 'administration')->value('id');
        $groupTickets = Group::where('name', 'tickets')->value('id');
        $groupReports = Group::where('name', 'reports')->value('id');
        $groupProductions = Group::where('name', 'productions')->value('id');
        
        /*
            |--------------------------------------------------------------------------
            | Zone permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'zone.list',
            'display_name' => 'Listar Zonas',
            'group' => 'Zonas',
            'group_id' => $groupConfigurations,
            'route' => '/zone',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'zone.create',
            'display_name' => 'Crear Zona',
            'group' => 'Zonas',
            'group_id' => $groupConfigurations,
            'route' => '/zone',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'zone.update',
            'display_name' => 'Actualizar Zona',
            'group' => 'Zonas',
            'group_id' => $groupConfigurations,
            'route' => '/zone',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'zone.get',
            'display_name' => 'Consultar Zona',
            'group' => 'Zonas',
            'group_id' => $groupConfigurations,
            'route' => '/zone',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'zone.delete',
            'display_name' => 'Eliminar Zona',
            'group' => 'Zonas',
            'group_id' => $groupConfigurations,
            'route' => '/zone',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Role permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'role.list',
            'display_name' => 'Listar Roles',
            'group' => 'Roles',
            'group_id' => $groupConfigurations,
            'route' => '/role',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'role.create',
            'display_name' => 'Crear Rol',
            'group' => 'Roles',
            'group_id' => $groupConfigurations,
            'route' => '/role',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'role.update',
            'display_name' => 'Actualizar Rol',
            'group' => 'Roles',
            'group_id' => $groupConfigurations,
            'route' => '/role',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'role.get',
            'display_name' => 'Consultar Rol',
            'group' => 'Roles',
            'group_id' => $groupConfigurations,
            'route' => '/role',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'role.delete',
            'display_name' => 'Eliminar Rol',
            'group' => 'Roles',
            'group_id' => $groupConfigurations,
            'route' => '/role',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Yard permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'yard.list',
            'display_name' => 'Listar Patios',
            'group' => 'Patios',
            'group_id' => $groupConfigurations,
            'route' => '/yard',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'yard.create',
            'display_name' => 'Crear Patio',
            'group' => 'Patios',
            'group_id' => $groupConfigurations,
            'route' => '/yard',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'yard.update',
            'display_name' => 'Actualizar Patio',
            'group' => 'Patios',
            'group_id' => $groupConfigurations,
            'route' => '/yard',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'yard.get',
            'display_name' => 'Consultar Patio',
            'group' => 'Patios',
            'group_id' => $groupConfigurations,
            'route' => '/yard',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'yard.delete',
            'display_name' => 'Eliminar Patio',
            'group' => 'Patios',
            'group_id' => $groupConfigurations,
            'route' => '/yard',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | User permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'user.list',
            'display_name' => 'Listar Usuarios',
            'group' => 'Usuarios',
            'group_id' => $groupConfigurations,
            'route' => '/user',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'user.create',
            'display_name' => 'Crear Usuario',
            'group' => 'Usuarios',
            'group_id' => $groupConfigurations,
            'route' => '/user',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'user.update',
            'display_name' => 'Actualizar Usuario',
            'group' => 'Usuarios',
            'group_id' => $groupConfigurations,
            'route' => '/user',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'user.get',
            'display_name' => 'Consultar Usuario',
            'group' => 'Usuarios',
            'group_id' => $groupConfigurations,
            'route' => '/user',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'user.delete',
            'display_name' => 'Eliminar Usuario',
            'group' => 'Usuarios',
            'group_id' => $groupConfigurations,
            'route' => '/user',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'user.updateProfile',
            'display_name' => 'Actualizar perfil',
            'group' => 'Usuarios',
            'group_id' => $groupConfigurations,
            'route' => '/user',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Material permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'material.list',
            'display_name' => 'Listar Materiales',
            'group' => 'Materiales',
            'group_id' => $groupConfigurations,
            'route' => '/material',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'material.create',
            'display_name' => 'Crear Material',
            'group' => 'Materiales',
            'group_id' => $groupConfigurations,
            'route' => '/material',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'material.update',
            'display_name' => 'Actualizar Material',
            'group' => 'Materiales',
            'group_id' => $groupConfigurations,
            'route' => '/material',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'material.get',
            'display_name' => 'Consultar Material',
            'group' => 'Materiales',
            'group_id' => $groupConfigurations,
            'route' => '/material',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'material.delete',
            'display_name' => 'Eliminar Material',
            'group' => 'Materiales',
            'group_id' => $groupConfigurations,
            'route' => '/material',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Third permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'third.list',
            'display_name' => 'Listar Terceros',
            'group' => 'Terceros',
            'group_id' => $groupConfigurations,
            'route' => '/third',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'third.createInBatch',
            'display_name' => 'Crear Terceros En Lote',
            'group' => 'Terceros',
            'group_id' => $groupConfigurations,
            'route' => '/third',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'third.create',
            'display_name' => 'Crear Tercero',
            'group' => 'Terceros',
            'group_id' => $groupConfigurations,
            'route' => '/third',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'third.update',
            'display_name' => 'Actualizar Tercero',
            'group' => 'Terceros',
            'group_id' => $groupConfigurations,
            'route' => '/third',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'third.get',
            'display_name' => 'Consultar Tercero',
            'group' => 'Terceros',
            'group_id' => $groupConfigurations,
            'route' => '/third',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'third.delete',
            'display_name' => 'Eliminar Tercero',
            'group' => 'Terceros',
            'group_id' => $groupConfigurations,
            'route' => '/third',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Adjustments permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'adjustment.list',
            'display_name' => 'Listar Ajustes',
            'group' => 'Ajustes',
            'group_id' => $groupAdministration,
            'route' => '/adjustment',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'adjustment.create',
            'display_name' => 'Crear Ajuste',
            'group' => 'Ajustes',
            'group_id' => $groupAdministration,
            'route' => '/adjustment',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'adjustment.update',
            'display_name' => 'Actualizar Ajuste',
            'group' => 'Ajustes',
            'group_id' => $groupAdministration,
            'route' => '/adjustment',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'adjustment.get',
            'display_name' => 'Consultar Ajuste',
            'group' => 'Ajustes',
            'group_id' => $groupAdministration,
            'route' => '/adjustment',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'adjustment.delete',
            'display_name' => 'Eliminar Ajuste',
            'group' => 'Ajustes',
            'group_id' => $groupAdministration,
            'route' => '/adjustment',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Rate permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'rate.list',
            'display_name' => 'Listar Tarifas',
            'group' => 'Tarifas',
            'group_id' => $groupAdministration,
            'route' => '/rate',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'rate.create',
            'display_name' => 'Crear Tarifa',
            'group' => 'Tarifas',
            'group_id' => $groupAdministration,
            'route' => '/rate',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'rate.update',
            'display_name' => 'Actualizar Tarifa',
            'group' => 'Tarifas',
            'group_id' => $groupAdministration,
            'route' => '/rate',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'rate.get',
            'display_name' => 'Consultar Tarifa',
            'group' => 'Tarifas',
            'group_id' => $groupAdministration,
            'route' => '/rate',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'rate.delete',
            'display_name' => 'Eliminar Tarifa',
            'group' => 'Tarifas',
            'group_id' => $groupAdministration,
            'route' => '/rate',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Ticket permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'ticket.list',
            'display_name' => 'Listar Tiquetes',
            'group' => 'Tiquetes',
            'group_id' => $groupTickets,
            'route' => '/ticket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'ticket.create',
            'display_name' => 'Crear Tiquete',
            'group' => 'Tiquetes',
            'group_id' => $groupTickets,
            'route' => '/ticket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'ticket.update',
            'display_name' => 'Actualizar Tiquete',
            'group' => 'Tiquetes',
            'group_id' => $groupTickets,
            'route' => '/ticket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'ticket.get',
            'display_name' => 'Consultar Tiquete',
            'group' => 'Tiquetes',
            'group_id' => $groupTickets,
            'route' => '/ticket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'ticket.delete',
            'display_name' => 'Eliminar Tiquete',
            'group' => 'Tiquetes',
            'group_id' => $groupTickets,
            'route' => '/ticket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Local Ticket permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'localTicket.list',
            'display_name' => 'Listar Tiquetes',
            'group' => 'Tiquetes (Offline)',
            'group_id' => $groupTickets,
            'route' => '/localTicket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'localTicket.create',
            'display_name' => 'Crear Tiquete',
            'group' => 'Tiquetes (Offline)',
            'group_id' => $groupTickets,
            'route' => '/localTicket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'localTicket.update',
            'display_name' => 'Actualizar Tiquete',
            'group' => 'Tiquetes (Offline)',
            'group_id' => $groupTickets,
            'route' => '/localTicket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'localTicket.get',
            'display_name' => 'Consultar Tiquete',
            'group' => 'Tiquetes (Offline)',
            'group_id' => $groupTickets,
            'route' => '/localTicket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'localTicket.delete',
            'display_name' => 'Eliminar Tiquete',
            'group' => 'Tiquetes (Offline)',
            'group_id' => $groupTickets,
            'route' => '/localTicket',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Synchronize permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'synchronization.synchronize',
            'display_name' => 'Sincronizar',
            'group' => 'Sincronización',
            'route' => '/synchronization',
            'group_id' => null,
            'guard_name' => 'api',
            'menu' => 0
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Material settlement  permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'materialSettlement.list',
            'display_name' => 'Listar Liquidaciones',
            'group' => 'Liquidación (Material)',
            'group_id' => $groupAdministration,
            'route' => '/materialSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'materialSettlement.get',
            'display_name' => 'Consultar Liquidación',
            'group' => 'Liquidación (Material)',
            'group_id' => $groupAdministration,
            'route' => '/materialSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'materialSettlement.print',
            'display_name' => 'Imprimir Liquidación',
            'group' => 'Liquidación (Material)',
            'group_id' => $groupAdministration,
            'route' => '/materialSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'materialSettlement.settle',
            'display_name' => 'Liquidar',
            'group' => 'Liquidación (Material)',
            'group_id' => $groupAdministration,
            'route' => '/materialSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'materialSettlement.update',
            'display_name' => 'Actualizar Liquidación',
            'group' => 'Liquidación (Material)',
            'group_id' => $groupAdministration,
            'route' => '/materialSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'materialSettlement.delete',
            'display_name' => 'Eliminar Liquidación',
            'group' => 'Liquidación (Material)',
            'group_id' => $groupAdministration,
            'route' => '/materialSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'materialSettlement.addInformation',
            'display_name' => 'Agregar Información',
            'group' => 'Liquidación (Material)',
            'group_id' => $groupAdministration,
            'route' => '/materialSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Freight settlement  permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'freightSettlement.list',
            'display_name' => 'Listar Liquidaciones',
            'group' => 'Liquidación (Flete)',
            'group_id' => $groupAdministration,
            'route' => '/freightSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'freightSettlement.get',
            'display_name' => 'Consultar Liquidación',
            'group' => 'Liquidación (Flete)',
            'group_id' => $groupAdministration,
            'route' => '/freightSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'freightSettlement.print',
            'display_name' => 'Imprimir Liquidación',
            'group' => 'Liquidación (Flete)',
            'group_id' => $groupAdministration,
            'route' => '/freightSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'freightSettlement.settle',
            'display_name' => 'Liquidar',
            'group' => 'Liquidación (Flete)',
            'group_id' => $groupAdministration,
            'route' => '/freightSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'freightSettlement.update',
            'display_name' => 'Actualizar Liquidación',
            'group' => 'Liquidación (Flete)',
            'group_id' => $groupAdministration,
            'route' => '/freightSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'freightSettlement.delete',
            'display_name' => 'Eliminar Liquidación',
            'group' => 'Liquidación (Flete)',
            'group_id' => $groupAdministration,
            'route' => '/freightSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'freightSettlement.addInformation',
            'display_name' => 'Agregar Información',
            'group' => 'Liquidación (Flete)',
            'group_id' => $groupAdministration,
            'route' => '/freightSettlement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Reports  permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'report.movements',
            'display_name' => 'Informe Movimientos',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'report.yardStock',
            'display_name' => 'Stock por patio',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'report.completeTransfers',
            'display_name' => 'Traslados completos',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'report.uncompleteTransfers',
            'display_name' => 'Traslados incompletos',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'report.unbilledPurchases',
            'display_name' => 'Compras no facturadas',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'report.unbilledSales',
            'display_name' => 'Ventas no facturadas',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'report.unbilledFreights',
            'display_name' => 'Fletes no facturados',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'report.productions',
            'display_name' => 'Producciones por Horno',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'report.detaileds',
            'display_name' => 'Movimientos Detallados',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'report.adjustmentsByDate',
            'display_name' => 'Ajustes',
            'group' => 'Reportes',
            'group_id' => $groupReports,
            'route' => '/report',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        /*
            |--------------------------------------------------------------------------
            | Movement  permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'movement.list',
            'display_name' => 'Listar Movimientos',
            'group' => 'Movimiento',
            'group_id' => $groupTickets,
            'route' => '/movement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'movement.create',
            'display_name' => 'Crear Movimiento',
            'group' => 'Movimiento',
            'group_id' => $groupTickets,
            'route' => '/movement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'movement.delete',
            'display_name' => 'Eliminar Movimiento',
            'group' => 'Movimiento',
            'group_id' => $groupTickets,
            'route' => '/movement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'movement.getTickets',
            'display_name' => 'Consultar Tiquetes',
            'group' => 'Movimiento',
            'group_id' => $groupTickets,
            'route' => '/movement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'movement.print',
            'display_name' => 'Imprimir Movimiento',
            'group' => 'Movimiento',
            'group_id' => $groupTickets,
            'route' => '/movement',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
  
        /*
            |--------------------------------------------------------------------------
            | Batterie permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'batterie.list',
            'display_name' => 'Listar Baterias',
            'group' => 'Baterias',
            'group_id' => $groupConfigurations,
            'route' => '/batterie',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'batterie.create',
            'display_name' => 'Crear Bateria',
            'group' => 'Baterias',
            'group_id' => $groupConfigurations,
            'route' => '/batterie',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'batterie.update',
            'display_name' => 'Actualizar Bateria',
            'group' => 'Baterias',
            'group_id' => $groupConfigurations,
            'route' => '/batterie',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'batterie.get',
            'display_name' => 'Consultar Bateria',
            'group' => 'Baterias',
            'group_id' => $groupConfigurations,
            'route' => '/batterie',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'batterie.delete',
            'display_name' => 'Eliminar Bateria',
            'group' => 'Baterias',
            'group_id' => $groupConfigurations,
            'route' => '/batterie',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Production permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'production.list',
            'display_name' => 'Listar Producciones',
            'group' => 'Producciones',
            'group_id' => $groupProductions,
            'route' => '/production',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'production.create',
            'display_name' => 'Crear Producciones',
            'group' => 'Producciones',
            'group_id' => $groupProductions,
            'route' => '/production',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'production.update',
            'display_name' => 'Actualizar Producciones',
            'group' => 'Producciones',
            'group_id' => $groupProductions,
            'route' => '/production',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'production.get',
            'display_name' => 'Consultar Producciones',
            'group' => 'Producciones',
            'group_id' => $groupProductions,
            'route' => '/production',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'production.delete',
            'display_name' => 'Eliminar Producciones',
            'group' => 'Producciones ',
            'group_id' => $groupProductions,
            'route' => '/production',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Production admin permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'productionAdmin.list',
            'display_name' => 'Listar Producciones',
            'group' => 'Administración de Producciones (Solo Administradores)',
            'group_id' => $groupProductions,
            'route' => '/ProductionAdmin',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'productionAdmin.create',
            'display_name' => 'Crear Producciones',
            'group' => 'Administración de Producciones (Solo Administradores)',
            'group_id' => $groupProductions,
            'route' => '/ProductionAdmin',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'productionAdmin.update',
            'display_name' => 'Actualizar Producciones',
            'group' => 'Administración de Producciones (Solo Administradores)',
            'group_id' => $groupProductions,
            'route' => '/ProductionAdmin',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'productionAdmin.get',
            'display_name' => 'Consultar Producciones',
            'group' => 'Administración de Producciones (Solo Administradores)',
            'group_id' => $groupProductions,
            'route' => '/ProductionAdmin',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'productionAdmin.delete',
            'display_name' => 'Eliminar Producciones',
            'group' => 'Administración de Producciones (Solo Administradores)',
            'group_id' => $groupProductions,
            'route' => '/ProductionAdmin',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Mixes permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'mix.list',
            'display_name' => 'Listar Mezclas',
            'group' => 'Mezclas',
            'group_id' => $groupTickets,
            'route' => '/mix',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'mix.create',
            'display_name' => 'Crear Mezcla',
            'group' => 'Mezclas',
            'group_id' => $groupTickets,
            'route' => '/mix',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'mix.delete',
            'display_name' => 'Eliminar Mezcla',
            'group' => 'Mezclas',
            'group_id' => $groupTickets,
            'route' => '/mix',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Mixes admin permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'mixAdmin.list',
            'display_name' => 'Listar Mezclas',
            'group' => 'Administración de Mezclas (Solo Administradores)',
            'group_id' => $groupTickets,
            'route' => '/MixAdmin',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'mixAdmin.create',
            'display_name' => 'Crear Mezcla',
            'group' => 'Administración de Mezclas (Solo Administradores)',
            'group_id' => $groupTickets,
            'route' => '/MixAdmin',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'mixAdmin.delete',
            'display_name' => 'Eliminar Mezcla',
            'group' => 'Administración de Mezclas (Solo Administradores)',
            'group_id' => $groupTickets,
            'route' => '/MixAdmin',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'mixAdmin.get',
            'display_name' => 'Consultar Mezclas',
            'group' => 'Administración de Mezclas (Solo Administradores)',
            'group_id' => $groupTickets,
            'route' => '/MixAdmin',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Riddle permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'riddle.list',
            'display_name' => 'Listar Cribas',
            'group' => 'Criba',
            'group_id' => $groupTickets,
            'route' => '/riddle',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'riddle.create',
            'display_name' => 'Crear Criba',
            'group' => 'Criba',
            'group_id' => $groupTickets,
            'route' => '/riddle',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'riddle.delete',
            'display_name' => 'Eliminar Criba',
            'group' => 'Criba',
            'group_id' => $groupTickets,
            'route' => '/riddle',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Oven permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'oven.list',
            'display_name' => 'Listar Horno',
            'group' => 'Hornos',
            'group_id' => $groupAdministration,
            'route' => '/oven',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'oven.create',
            'display_name' => 'Crear Horno',
            'group' => 'Hornos',
            'group_id' => $groupAdministration,
            'route' => '/oven',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'oven.update',
            'display_name' => 'Actualizar Horno',
            'group' => 'Hornos',
            'group_id' => $groupAdministration,
            'route' => '/oven',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'oven.get',
            'display_name' => 'Consultar Horno',
            'group' => 'Hornos',
            'group_id' => $groupAdministration,
            'route' => '/oven',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'oven.delete',
            'display_name' => 'Eliminar Horno',
            'group' => 'Hornos',
            'group_id' => $groupAdministration,
            'route' => '/oven',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        /*
            |--------------------------------------------------------------------------
            | Vehicle types permissions
            |--------------------------------------------------------------------------
        */
        Permission::create([
            'name' => 'vehicleType.list',
            'display_name' => 'Listar Tipos de Vehículo',
            'group' => 'Tipos de Vehículo',
            'group_id' => $groupConfigurations,
            'route' => '/vehicleType',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'vehicleType.create',
            'display_name' => 'Crear Tipo de Vehículo',
            'group' => 'Tipos de Vehículo',
            'group_id' => $groupConfigurations,
            'route' => '/vehicleType',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'vehicleType.update',
            'display_name' => 'Actualizar Tipo de Vehículo',
            'group' => 'Tipos de Vehículo',
            'group_id' => $groupConfigurations,
            'route' => '/vehicleType',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
        
        Permission::create([
            'name' => 'vehicleType.get',
            'display_name' => 'Consultar Tipo de Vehículo',
            'group' => 'Tipos de Vehículo',
            'group_id' => $groupConfigurations,
            'route' => '/vehicleType',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);

        Permission::create([
            'name' => 'vehicleType.delete',
            'display_name' => 'Eliminar Tipo de Vehículo',
            'group' => 'Tipos de Vehículo',
            'group_id' => $groupConfigurations,
            'route' => '/vehicleType',
            'guard_name' => 'api'
        ])->syncRoles([$adminRole]);
    }
}
