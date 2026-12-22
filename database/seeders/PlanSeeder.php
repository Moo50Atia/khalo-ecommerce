<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Plan::factory()->create(['name' => 'Monthly', 'type' => 'user', 'duration_days' => 30]);
        Plan::factory()->create(['name' => 'Annual', 'type' => 'vendor', 'duration_days' => 365]);
    }
}
