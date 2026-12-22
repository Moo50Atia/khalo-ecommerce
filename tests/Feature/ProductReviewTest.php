<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ProductReview Model', function () {
    it('can create a product review with factory', function () {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $review = ProductReview::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 4,
            'comment' => 'Great product!',
        ]);

        expect($review)->toBeInstanceOf(ProductReview::class)
            ->and($review->rating)->toBe(4)
            ->and($review->comment)->toBe('Great product!');
    });
});

describe('ProductReview Relationships', function () {
    it('belongs to a user', function () {
        $user = User::factory()->create();
        $review = ProductReview::factory()->create(['user_id' => $user->id]);

        expect($review->user)->toBeInstanceOf(User::class)
            ->and($review->user->id)->toBe($user->id);
    });

    it('belongs to a product', function () {
        $product = Product::factory()->create();
        $review = ProductReview::factory()->create(['product_id' => $product->id]);

        expect($review->product)->toBeInstanceOf(Product::class)
            ->and($review->product->id)->toBe($product->id);
    });
});

describe('ProductReview Permissions', function () {
    it('allows users to create reviews for products they purchased', function () {
        $user = User::factory()->create(['role' => 'user']);
        $product = Product::factory()->create(['is_active' => true]);

        // Simulate a completed order with this product
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => 'delivered',
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
        ]);

        $response = $this->actingAs($user)->post(route('products.review.store', $product), [
            'rating' => 4,
            'comment' => 'Great product!',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('product_reviews', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 4,
        ]);
    });

    it('prevents vendors from reviewing their own products', function () {
        $user = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::factory()->create(['user_id' => $user->id]);
        $product = Product::factory()->create(['vendor_id' => $vendor->id]);

        $response = $this->actingAs($user)->post(route('products.review.store', $product), [
            'rating' => 5,
            'comment' => 'My own product is great!',
        ]);

        $response->assertStatus(403);
    });
});
