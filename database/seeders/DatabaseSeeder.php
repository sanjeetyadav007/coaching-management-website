<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            OrganizationSeeder::class,
            RolePermissionSeeder::class,
            AdminUserSeeder::class,
            DemoDataSeeder::class,
            FeeFinanceSeeder::class,
            Phase5Seeder::class,
            Phase6Seeder::class,
        ]);
    }
}
