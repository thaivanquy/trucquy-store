<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('settings')->insertOrIgnore([
            [
                'key' => 'loyalty_amount_per_point',
                'value' => '1000',
                'type' => 'integer',
                'group' => 'loyalty',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'store_name',
                'value' => '',
                'type' => 'string',
                'group' => 'store',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'store_logo',
                'value' => null,
                'type' => 'string',
                'group' => 'store',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
