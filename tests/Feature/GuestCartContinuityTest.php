<?php

namespace Tests\Feature;

use App\Actions\Cart\MergeGuestCartAction;
use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCartContinuityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_preserves_multiple_items_when_returning_to_the_guest_cart_url(): void
    {
        $product = Product::factory()->create(['is_active' => true, 'price' => 20]);
        $first = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 10, 'price_modifier' => 0]);
        $second = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 10, 'price_modifier' => 5]);
        $this->post(route('guest.cart.items.store'), ['variant_id' => $first->id, 'quantity' => 2]);
        $this->post(route('guest.cart.items.store'), ['variant_id' => $second->id, 'quantity' => 3]);
        $token = session('guest_cart.token');

        $this->post(route('register'), [
            'name' => 'Continuity Customer', 'email' => 'continuity@example.test',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('user.cart'));
        $user = User::query()->where('email', 'continuity@example.test')->firstOrFail();
        $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertDatabaseHas('guest_cart_merges', ['token' => $token, 'user_id' => $user->id]);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'variant_id' => $first->id, 'quantity' => 2]);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'variant_id' => $second->id, 'quantity' => 3]);
        $this->assertSame([], session('guest_cart.items', []));
        $this->get(route('guest.cart.index'))->assertRedirect(route('user.cart'));
        $this->get(route('user.cart'))->assertOk()->assertViewHas('cart', fn ($value) => $value->items->count() === 2);
        $this->get(route('user.checkout', $cart))->assertOk()->assertViewHas('NumOfProduct', 5);
        app(MergeGuestCartAction::class)->execute($user->id, $token, [$first->id => 2, $second->id => 3]);
        $this->assertSame(5, (int) $cart->items()->sum('quantity'));
    }

    public function test_ordinary_login_and_checkout_intent_keep_the_same_persistent_cart(): void
    {
        $user = User::factory()->create(['password' => bcrypt('Password123!')]);
        $product = Product::factory()->create(['is_active' => true, 'price' => 10]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 10, 'price_modifier' => 0]);
        $this->post(route('guest.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 1]);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Password123!'])
            ->assertRedirect(route('user.cart'));
        $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $this->get(route('guest.cart.index'))->assertRedirect(route('user.cart'));
        $this->post(route('logout'));
        $this->post(route('guest.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $this->get(route('guest.cart.checkout'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Password123!'])
            ->assertRedirect(route('user.checkout', $cart));
        $this->assertSame(3, (int) $cart->items()->sum('quantity'));
    }

    public function test_stale_guest_forms_do_not_replace_or_delete_the_signed_in_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true, 'price' => 20]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 10, 'price_modifier' => 0]);
        $this->post(route('guest.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('user.cart'));
        $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();

        $this->patch(route('guest.cart.items.update', $variant), ['quantity' => 1])
            ->assertRedirect(route('user.cart'));
        $this->delete(route('guest.cart.items.destroy', $variant))->assertRedirect(route('user.cart'));
        $this->post(route('guest.cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 3])
            ->assertRedirect(route('user.cart'));
        $this->assertSame(5, (int) $cart->items()->sum('quantity'));
        $this->assertSame(1, $cart->items()->count());
        $this->assertSame([], session('guest_cart.items', []));
    }
}
