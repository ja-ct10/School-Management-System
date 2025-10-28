<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $defaultPsw = Hash::make('01234');
        $items = [
            [
                'id' => 1,
                'uuid' => Str::uuid(),
                'name' => 'joms',
                'username' => 'joms',
                'first_name' => "Jomar",
                'last_name' => "Transfiguracion",
                'email' => 'jptrans.dev70@gmail.com',
                'password' => $defaultPsw,
                'Profile' => 0, // Admin
                'is_active' => 1,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
                'email_verified_at' => now(),
            ],
        ];

        // Insert dummy data into 'users' table
        DB::table('users')->insert($items);
    }
}
