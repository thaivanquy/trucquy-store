<?php

namespace Database\Seeders;

use Database\Seeders\Admin\AccountAdminSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->call([
                AccountAdminSeeder::class,
                AdministrativeDivisionSeeder::class,
                BankSeeder::class,
                SettingSeeder::class,
            ]);

            return;
        }

        $this->call([
            AccountAdminSeeder::class,
            CategorySeeder::class,
            UnitSeeder::class,
            AdministrativeDivisionSeeder::class,
            BankSeeder::class,
            SupplierSeeder::class,
            CustomerSeeder::class,
            ProductSeeder::class,
            SettingSeeder::class,
        ]);
    }
}
