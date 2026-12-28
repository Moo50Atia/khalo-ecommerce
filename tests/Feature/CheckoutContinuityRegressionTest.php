<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutContinuityRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_shows_the_literal_invalid_coupon_message_and_keeps_the_applied_discount(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $product = Product::factory()->create(['is_active' => true, 'price' => 100]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id, 'stock' => 5, 'is_available' => true, 'price_modifier' => 0,
        ]);
        $coupon = Coupon::factory()->create([
            'code' => 'VALID10', 'is_active' => true, 'discount_type' => 'percentage',
            'discount_value' => 10, 'min_order_amount' => 0,
            'valid_from' => now()->subDay(), 'valid_to' => now()->addDay(),
        ]);
        $cart = Cart::query()->create(['user_id' => $user->id, 'currency' => 'EGP']);
        $cart->items()->create([
            'product_id' => $product->id, 'variant_id' => $variant->id,
            'quantity' => 2, 'unit_price_piastres' => 10000,
        ]);
        $this->actingAs($user)->post(route('user.checkout.coupon', $cart), [
            'coupon_action' => 'apply', 'requested_coupon_code' => $coupon->code,
        ])->assertRedirect(route('user.checkout', $cart));

        $this->post(route('user.checkout.coupon', $cart), [
            'coupon_action' => 'apply', 'requested_coupon_code' => 'INVALID', 'city' => 'Cairo',
        ])->assertRedirect(route('user.checkout', $cart))
            ->assertSessionHasErrors(['coupon_code' => 'الكوبون غير صالح أو غير مفعل.'])
            ->assertSessionHasInput('city', 'Cairo');
        $this->assertSame($coupon->id, $cart->fresh()->coupon_id);
        $this->get(route('user.checkout', $cart))->assertOk()
            ->assertSee('الكوبون غير صالح أو غير مفعل.')
            ->assertViewHas('subtotal', 200.0)->assertViewHas('discount', 20.0)->assertViewHas('total', 180.0);
    }

    public function test_guest_login_sums_the_same_variant_into_one_persisted_cart_line(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active', 'password' => 'Password123!']);
        $product = Product::factory()->create(['is_active' => true, 'price' => 100]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id, 'stock' => 10, 'is_available' => true, 'price_modifier' => 5,
        ]);
        $this->actingAs($user)->post(route('user.cart.store'), [
            'product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 2,
        ])->assertRedirect(route('user.cart'));
        $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('guest.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 3])
            ->assertRedirect(route('guest.cart.index'));
        $token = session('guest_cart.token');
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Password123!'])
            ->assertRedirect(route('user.cart'));

        $this->assertDatabaseHas('guest_cart_merges', ['token' => $token, 'user_id' => $user->id]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id, 'product_id' => $product->id, 'variant_id' => $variant->id,
            'quantity' => 5, 'unit_price_piastres' => 10500,
        ]);
        $this->assertSame(1, $cart->items()->count());
        $this->assertSame([], session('guest_cart.items', []));
        $this->get(route('user.cart'))->assertOk()->assertViewHas('cart',
            fn (Cart $viewCart): bool => $viewCart->items->count() === 1 && (int) $viewCart->items->first()->quantity === 5);
        $this->get(route('user.checkout', $cart))->assertOk()
            ->assertViewHas('NumOfProduct', 5)->assertViewHas('total', 525.0);
    }
}
