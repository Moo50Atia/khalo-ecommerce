<?php

namespace Tests\Feature;

use App\Actions\Cart\MergeGuestCartAction;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_update_and_remove_a_stock_valid_variant_without_database_cart(): void
    {
        $product = Product::factory()->create(['is_active' => true, 'price' => 12.50]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 4,
            'is_available' => true,
            'price_modifier' => 1.25,
        ]);

        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('أضف إلى السلة')
            ->assertSee('سجّل الدخول')
            ->assertSee('selected-variant-price', false)
            ->assertSee('data-price="13.75 ج.م"', false);
        $this->post(route('guest.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2])
            ->assertRedirect(route('guest.cart.index'));
        $this->assertSame(2, session('guest_cart.items')[$variant->id]);
        $this->assertDatabaseCount('carts', 0);
        $this->assertDatabaseCount('cart_items', 0);

        $this->patch(route('guest.cart.items.update', $variant), ['quantity' => 3])
            ->assertRedirect(route('guest.cart.index'));
        $this->assertSame(3, session('guest_cart.items')[$variant->id]);
        $this->patch(route('guest.cart.items.update', $variant), ['quantity' => 5])
            ->assertSessionHasErrors('quantity');
        $this->assertSame(3, session('guest_cart.items')[$variant->id]);

        $this->delete(route('guest.cart.items.destroy', $variant))->assertRedirect(route('guest.cart.index'));
        $this->assertSame([], session('guest_cart.items', []));
        $this->assertDatabaseCount('carts', 0);
    }

    public function test_guest_sessions_are_isolated_and_checkout_requires_customer_login(): void
    {
        $product = Product::factory()->create(['is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 5, 'price_modifier' => 0]);
        $this->post(route('guest.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 1]);
        $this->get(route('guest.cart.index'))->assertSee($product->name);

        auth()->forgetGuards();
        $this->withSession(['guest_cart.items' => [], 'guest_cart.token' => null])
            ->get(route('guest.cart.index'))->assertDontSee($product->name);
        $this->get(route('guest.cart.checkout'))->assertRedirect(route('login'));

        $staff = User::factory()->create(['role' => 'admin']);
        $this->actingAs($staff)->get(route('guest.cart.checkout'))->assertForbidden();
    }

    public function test_guest_add_rejects_negative_and_overflowing_live_prices(): void
    {
        $negativeProduct = Product::factory()->create(['is_active' => true, 'price' => 10]);
        $negativeVariant = ProductVariant::factory()->create([
            'product_id' => $negativeProduct->id,
            'stock' => 5,
            'price_modifier' => -10.01,
        ]);
        $overflowProduct = Product::factory()->create(['is_active' => true, 'price' => 9_999_999_999.99]);
        $overflowVariant = ProductVariant::factory()->create([
            'product_id' => $overflowProduct->id,
            'stock' => 5,
            'price_modifier' => 1,
        ]);

        $this->post(route('guest.cart.items.store'), ['variant_id' => $negativeVariant->id, 'quantity' => 1])
            ->assertSessionHasErrors('quantity');
        $this->post(route('guest.cart.items.store'), ['variant_id' => $overflowVariant->id, 'quantity' => 1])
            ->assertSessionHasErrors('quantity');
        $this->assertSame([], session('guest_cart.items', []));
    }

    public function test_login_merges_guest_lines_with_existing_cart_and_takes_checkout_intent_to_checkout(): void
    {
        $user = User::factory()->create(['password' => bcrypt('Password123!')]);
        $product = Product::factory()->create(['is_active' => true, 'price' => 10]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 6, 'price_modifier' => 2]);
        $cart = Cart::query()->create(['user_id' => $user->id, 'currency' => 'EGP']);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price_piastres' => 900,
        ]);
        $token = '00000000-0000-4000-8000-000000000010';
        $this->withSession([
            'guest_cart.items' => [$variant->id => 2],
            'guest_cart.token' => $token,
        ])->get(route('guest.cart.checkout'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Password123!'])
            ->assertRedirect(route('user.checkout', $cart));

        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'variant_id' => $variant->id,
            'quantity' => 3,
            'unit_price_piastres' => 1200,
        ]);
        $this->assertDatabaseHas('guest_cart_merges', ['token' => $token, 'user_id' => $user->id]);
        $this->assertSame([], session('guest_cart.items', []));

        app(MergeGuestCartAction::class)->execute($user->id, $token, [$variant->id => 2]);
        $this->assertSame(3, $cart->items()->firstOrFail()->fresh()->quantity);
        app(MergeGuestCartAction::class)->execute($user->id, $token, [$variant->id => 3]);
        $this->assertSame(4, $cart->items()->firstOrFail()->fresh()->quantity);
        app(MergeGuestCartAction::class)->execute($user->id, $token, [$variant->id => 3]);
        $this->assertSame(4, $cart->items()->firstOrFail()->fresh()->quantity);
    }

    public function test_failed_merge_keeps_guest_rows_resolvable_and_checkout_retries_after_quantity_fix(): void
    {
        $user = User::factory()->create(['password' => bcrypt('Password123!')]);
        $product = Product::factory()->create(['is_active' => true, 'price' => 10]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 3]);
        $cart = Cart::query()->create(['user_id' => $user->id, 'currency' => 'EGP']);
        $line = CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
            'unit_price_piastres' => 1000,
        ]);

        $this->withSession([
            'guest_cart.items' => [$variant->id => 2],
            'guest_cart.token' => '00000000-0000-4000-8000-000000000011',
        ])->get(route('guest.cart.checkout'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Password123!'])
            ->assertRedirect(route('guest.cart.index'))
            ->assertSessionHasErrors('guest_cart');
        $this->assertSame(2, $line->fresh()->quantity);
        $this->assertSame(2, session('guest_cart.items')[$variant->id]);

        $this->patch(route('guest.cart.items.update', $variant), ['quantity' => 1])
            ->assertRedirect(route('guest.cart.index'));
        $this->get(route('guest.cart.checkout'))->assertRedirect(route('user.checkout', $cart));
        $this->assertSame(3, $line->fresh()->quantity);
        $this->assertSame([], session('guest_cart.items', []));
    }

    public function test_registration_merges_guest_cart_and_preserves_explicit_checkout_intent(): void
    {
        $product = Product::factory()->create(['is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 3]);

        $this->withSession([
            'guest_cart.items' => [$variant->id => 1],
            'guest_cart.token' => '00000000-0000-4000-8000-000000000012',
        ])->get(route('guest.cart.checkout'))->assertRedirect(route('login'));
        $this->post(route('register'), [
            'name' => 'Guest Customer',
            'email' => 'guest-cart@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('user.checkout', Cart::query()->where('user_id', User::query()->where('email', 'guest-cart@example.test')->value('id'))->value('id')));

        $this->assertDatabaseHas('cart_items', ['variant_id' => $variant->id, 'quantity' => 1]);
        $this->assertSame([], session('guest_cart.items', []));
    }

    public function test_checkout_summary_shows_subtotal_discount_and_final_coupon_price(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $product = Product::factory()->create(['is_active' => true, 'price' => 10]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 5, 'price_modifier' => 0]);
        $coupon = Coupon::factory()->create([
            'code' => 'GUEST10',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);
        $cart = Cart::query()->create(['user_id' => $user->id, 'coupon_id' => $coupon->id, 'currency' => 'EGP']);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
            'unit_price_piastres' => 1000,
        ]);

        $this->actingAs($user)->get(route('user.checkout', $cart))
            ->assertOk()
            ->assertViewHas('subtotal', 20.0)
            ->assertViewHas('discount', 2.0)
            ->assertViewHas('total', 18.0)
            ->assertSee(__('checkout.subtotal'))
            ->assertSee('GUEST10')
            ->assertSee('18.00 ج.م');

        $product->update(['price' => 12]);
        $this->get(route('user.checkout', $cart))
            ->assertRedirect(route('user.cart'))
            ->assertSessionHas('error', __('checkout.price_changed'));
    }

    public function test_checkout_coupon_requires_explicit_application_and_preserves_delivery_fields(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $product = Product::factory()->create(['is_active' => true, 'price' => 100]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 5, 'price_modifier' => 0]);
        $coupon = Coupon::factory()->create([
            'code' => 'CHECKOUT10', 'discount_type' => 'percentage', 'discount_value' => 10,
            'min_order_amount' => 0, 'is_active' => true,
        ]);
        $cart = Cart::query()->create(['user_id' => $user->id, 'currency' => 'EGP']);
        CartItem::query()->create([
            'cart_id' => $cart->id, 'product_id' => $product->id, 'variant_id' => $variant->id,
            'quantity' => 2, 'unit_price_piastres' => 10000,
        ]);
        $url = route('user.checkout.coupon', $cart);
        $input = ['coupon_action' => 'apply', 'requested_coupon_code' => 'CHECKOUT10', 'city' => 'Cairo', 'street' => 'Test Street'];
        $this->actingAs($other)->post($url, $input)->assertForbidden();
        $this->actingAs($user)->post($url, $input)
            ->assertRedirect(route('user.checkout', $cart))->assertSessionHasInput('city', 'Cairo')
            ->assertSessionHasInput('street', 'Test Street');
        $this->assertSame($coupon->id, $cart->fresh()->coupon_id);
        $this->get(route('user.checkout', $cart))->assertOk()->assertViewHas('total', 180.0);

        $this->post($url, ['coupon_action' => 'apply', 'requested_coupon_code' => 'INVALID', 'city' => 'Giza'])
            ->assertRedirect(route('user.checkout', $cart))->assertSessionHasErrors('coupon_code')
            ->assertSessionHasInput('city', 'Giza');
        $this->assertSame($coupon->id, $cart->fresh()->coupon_id);

        $this->post($url, ['coupon_action' => 'remove', 'city' => 'Cairo'])
            ->assertRedirect(route('user.checkout', $cart))->assertSessionHasInput('city', 'Cairo');
        $this->assertNull($cart->fresh()->coupon_id);
        $this->get(route('user.checkout', $cart))->assertOk()->assertViewHas('total', 200.0);

        $this->post(route('user.checkout.store', $cart), [
            'name' => $user->name, 'email' => $user->email, 'phone' => '01012345678',
            'governorate' => 'Cairo', 'city' => 'Cairo', 'street' => 'Test Street', 'building_number' => '1',
            'same_as_shipping' => '1', 'requested_coupon_code' => 'CHECKOUT10',
        ])->assertRedirect(route('user.checkout', $cart))->assertSessionHasErrors('coupon_code');
        $this->assertDatabaseCount('orders', 0);
    }
}
