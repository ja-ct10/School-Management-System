<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MopSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // You can use Faker to generate fake data or manually provide data
        DB::table('mop')->insert([
            [
                'nickname' => 'Cash',
                'account_name' => 'Cash',
                'account_number' => 'N/A',
                'name' => 'Cash',
                'uuid' => (string) Str::uuid(),
                'created_by' => 1,  // Assuming user with ID 1 created this entry
                'updated_by' => null,
                'is_active' => 1,
                'is_deleted' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nickname' => 'GCash',
                'account_name' => 'Owner Name',
                'account_number' => '09123456789',
                'name' => 'GCash',
                'uuid' => (string) Str::uuid(),
                'created_by' => 1,
                'updated_by' => null,
                'is_active' => 1,
                'is_deleted' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nickname' => 'BDO',
                'account_name' => 'Owner Name',
                'account_number' => '09123456789',
                'name' => 'BDO',
                'uuid' => (string) Str::uuid(),
                'created_by' => 1,
                'updated_by' => null,
                'is_active' => 1,
                'is_deleted' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
