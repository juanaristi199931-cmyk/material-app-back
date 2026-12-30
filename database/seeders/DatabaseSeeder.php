<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            GroupSeeder::class,
            RoleSeeder::class,
            PlantSeeder::class,
            RateBulkSeeder::class,
            RateApprovalSeeder::class,
            YardAccessSeeder::class,
            TicketMenuSeeder::class,
        ]);
    }
}
