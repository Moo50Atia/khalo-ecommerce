<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'user_id' => User::factory()->state(['role' => 'vendor']),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'store_name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 1000),
            'description' => fake()->paragraph(),
            'commission_rate' => 5,
            'is_approved' => fake()->boolean(50),
            'rating' => fake()->randomFloat(2, 1, 5),
        ];
    }
}
