<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class AllSeedersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->call(UserSeeder::class);
        $this->call(CompanySeeder::class);
        $this->call(PayrollCycleSeeder::class);
        $this->call(PositionSeeder::class);
        $this->call(ShiftSeeder::class);
        $this->call(WorkAssignmentSeeder::class);
    }
}
