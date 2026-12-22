<?php

namespace Database\Factories;

use App\Models\Blog;
use App\Models\BlogReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BlogReview>
 */
class BlogReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'blog_id' => Blog::factory(), // ينشئ Blog تلقائيًا لو مش موجود
            'user_id' => User::factory(), // ممكن تخليه null لو عايز تدي احتمال زائر
            'rate' => $this->faker->numberBetween(1, 5),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
