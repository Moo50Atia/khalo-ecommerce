<?php

namespace Database\Factories;

use App\Models\Image;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Image>
 */
class ImagesFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        // اختيار عشوائي للموديل المرتبط (Product, User, إلخ)
        $imageableTypes = [
            Product::class,
            User::class,
            // ممكن تزود موديلات تانية هنا
        ];

        $imageableType = $this->faker->randomElement($imageableTypes);
        $imageable = $imageableType::inRandomOrder()->first() ?? $imageableType::factory()->create();

        return [
            'url' => $this->faker->imageUrl(640, 480, 'products', true),
            'imageable_id' => $imageable->id,
            'imageable_type' => $imageableType,
            'type' => $this->faker->randomElement(['card', 'detail']),
        ];
    }
}
