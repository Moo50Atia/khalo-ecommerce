<?php

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('User Role Permissions', function () {
    it('allows users to register and login', function () {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'phone' => '01012345678',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
    });

    it('allows users to browse products', function () {
        $user = User::factory()->create(['role' => 'user']);
        $product = Product::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->get('/products');
        $response->assertStatus(200);
        $response->assertSee($product->name);
    });

    it('allows users to add products to wishlist', function () {
        $user = User::factory()->create(['role' => 'user']);
        $product = Product::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->from('/')->post(route('products.wishlist.add', $product));

        $response->assertRedirect('/');
        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    });

    it('allows users to place orders', function () {
        $user = User::factory()->create(['role' => 'user']);
        $product = Product::factory()->create(['is_active' => true, 'price' => 100]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 5, 'price_modifier' => 0]);

        $cartResponse = $this->actingAs($user)->post(route('user.cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $cartResponse->assertRedirect(route('user.cart'));
        $cart = Cart::where('user_id', $user->id)->firstOrFail();
        $response = $this->actingAs($user)->post(route('user.checkout.store', $cart->id), [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '01012345678',
            'governorate' => 'القاهرة',
            'city' => 'مدينة نصر',
            'street' => 'شارع النصر',
            'building_number' => '1',
            'same_as_shipping' => true,
        ]);

        $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();
        $response->assertRedirect(route('user.order-details', $order->id));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'user_id' => $user->id,
            'lifecycle_status' => OrderStatus::AWAITING_APPROVAL->value,
            'payment_status' => 'unpaid',
        ]);
    });

    it('allows users to write product reviews', function () {
        $user = User::factory()->create(['role' => 'user']);
        $product = Product::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->from('/products/'.$product->id)->post(route('products.review.store', $product), [
            'rating' => 4,
            'comment' => 'Great product!',
        ]);

        $response->assertRedirect('/products/'.$product->id);
        $this->assertDatabaseHas('product_reviews', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 4,
        ]);
    });

    it('prevents users from creating products', function () {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->post('/admin/products', [
            'name' => 'Test Product',
            'price' => 99.99,
        ]);

        $response->assertStatus(403);
    });
});

describe('Retired vendor administration endpoints', function () {
    it('does not expose the removed admin vendor management endpoint', function () {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/vendors')->assertNotFound();
    });

    it('does not expose removed vendor management to super admins', function () {
        $superAdmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superAdmin)->get('/admin/vendors')->assertNotFound();
    });
});
