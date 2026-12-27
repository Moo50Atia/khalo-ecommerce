<?php

use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function shopperReviewCart(): array
{
    $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id, 'price' => 100, 'is_active' => true]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id, 'price_modifier' => 0, 'stock' => 10, 'is_available' => true,
    ]);
    test()->actingAs($user)->post(route('user.cart.store'), [
        'product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 1,
    ])->assertRedirect(route('user.cart'));
    $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();

    return [$user, $cart, $cart->items()->firstOrFail()];
}

test('cart review persists edited quantities and opens checkout', function () {
    [$user, $cart, $item] = shopperReviewCart();

    $this->actingAs($user)->get(route('user.cart'))
        ->assertOk()->assertSee(route('user.cart.update', $cart->id), false)
        ->assertSee(__('storefront.cart.proceed_to_checkout'));

    $this->put(route('user.cart.update', $cart->id), [
        'intent' => 'checkout', 'items' => [$item->id => ['quantity' => 3]],
    ])->assertRedirect(route('user.checkout', $cart->id));
    $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 3]);
    $this->get(route('user.checkout', $cart->id))->assertOk()
        ->assertViewHas('subtotal', 300.0)->assertViewHas('total', 300.0);

    $this->put(route('user.cart.update', $cart->id), [
        'intent' => 'update', 'items' => [$item->id => ['quantity' => 2]],
    ])->assertRedirect(route('user.cart'));
    $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 2]);
});

test('cart review rejects foreign carts and unavailable quantities', function () {
    [$user, $cart, $item] = shopperReviewCart();
    $other = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $this->actingAs($other)->put(route('user.cart.update', $cart->id), [
        'intent' => 'checkout', 'items' => [$item->id => ['quantity' => 2]],
    ])->assertForbidden();
    $this->actingAs($user)->from(route('user.cart'))->put(route('user.cart.update', $cart->id), [
        'intent' => 'checkout', 'items' => [$item->id => ['quantity' => 11]],
    ])->assertRedirect(route('user.cart'))->assertSessionHasErrors('items');
    $this->get(route('user.cart'))->assertSee(__('storefront.cart.review_quantity_notice'));
    $this->from(route('user.cart'))->put(route('user.cart.update', $cart->id), [
        'intent' => 'checkout', 'items' => [$item->id => ['quantity' => 0]],
    ])->assertSessionHasErrors(['items.'.$item->id.'.quantity' => 'يجب أن تكون الكمية واحداً على الأقل.']);
    $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 1]);
});

test('cart and checkout show the same validated coupon totals after quantity changes', function () {
    [$user, $cart, $item] = shopperReviewCart();
    $coupon = Coupon::factory()->create([
        'code' => 'LOCAL10', 'discount_type' => 'percentage', 'discount_value' => 10,
        'valid_from' => now()->subDay(), 'valid_to' => now()->addDay(), 'min_order_amount' => 0,
    ]);
    $this->actingAs($user)->post(route('user.cart.coupon.apply'), ['coupon_code' => 'LOCAL10'])
        ->assertRedirect(route('user.cart'));
    $this->put(route('user.cart.update', $cart->id), [
        'intent' => 'update', 'items' => [$item->id => ['quantity' => 3]],
    ])->assertRedirect(route('user.cart'));
    $this->get(route('user.cart'))->assertOk()
        ->assertViewHas('subtotal', 300.0)->assertViewHas('discount', 30.0)
        ->assertViewHas('total', 270.0)->assertSee('270.00')->assertSee('−30.00');
    $this->put(route('user.cart.update', $cart->id), [
        'intent' => 'checkout', 'items' => [$item->id => ['quantity' => 3]],
    ])->assertRedirect(route('user.checkout', $cart->id));
    $this->get(route('user.checkout', $cart->id))->assertOk()
        ->assertViewHas('subtotal', 300.0)->assertViewHas('discount', 30.0)->assertViewHas('total', 270.0);

    $coupon->update(['valid_to' => now()->subMinute()]);
    $this->get(route('user.cart'))->assertOk()->assertViewHas('discount', 0.0)
        ->assertViewHas('total', 300.0)->assertSee(__('storefront.cart.invalid_coupon_notice'));
    $this->get(route('user.checkout', $cart->id))->assertRedirect(route('user.cart'))
        ->assertSessionHasErrors('coupon_code');
    $this->delete(route('user.cart.coupon.remove'))->assertRedirect(route('user.cart'));
    $this->get(route('user.cart'))->assertOk()->assertViewHas('total', 300.0);
});

test('shipping address validation is reported in Arabic', function () {
    [$user, $cart] = shopperReviewCart();
    $this->actingAs($user)->from(route('user.checkout', $cart->id))
        ->post(route('user.checkout.store', $cart->id), [
            'name' => $user->name, 'email' => $user->email, 'phone' => '01012345678', 'same_as_shipping' => 1,
        ])->assertSessionHasErrors(['shipping_address' => 'عنوان الشحن مطلوب.']);
});

test('signed-in cart links to unresolved guest items for correction', function () {
    [$user] = shopperReviewCart();

    $this->actingAs($user)->withSession(['guest_cart' => ['items' => [123 => 2]]])
        ->get(route('user.cart'))->assertOk()
        ->assertSee(__('storefront.cart.pending_guest_notice'))
        ->assertSee(route('guest.cart.index'), false);
});
