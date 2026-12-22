<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::pluck('id')->toArray();

        Coupon::factory(10)->create()->each(function ($coupon) use ($products) {
            if ($products !== []) {
                $coupon->update(['product_id' => fake()->randomElement($products)]);
            }
        });
    }
}
