<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** Nombres cortos del menú Tickets. El orden lo pone AuthServiceImplement. Se puede ejecutar varias veces. */
class TicketMenuSeeder extends Seeder
{
    public function run(): void
    {
        Permission::where('name', 'like', 'localTicket.%')->update(['group' => 'Tiquetes']);
        Permission::where('name', 'like', 'ticket.%')->update(['group' => 'Administración de Tiquetes']);
        Permission::where('name', 'like', 'movement.%')->update(['group' => 'Exportar a TNS']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
