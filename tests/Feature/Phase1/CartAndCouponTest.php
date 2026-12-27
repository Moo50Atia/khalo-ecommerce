<?php

use App\Actions\Checkout\SubmitOrderAction;
use App\Actions\Orders\CancelOrderAction;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CouponValidationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('cart persists across logout and login', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id, 'price' => 150, 'is_active' => true]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 10]);

    $this->actingAs($customer)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 2,
    ])->assertRedirect(route('user.cart'));

    $this->actingAs($customer)->post(route('logout'));

    $cart = Cart::query()->where('user_id', $customer->id)->firstOrFail();
    expect($cart->items()->first()->quantity)->toBe(2);
});

test('positive-stock unavailable variants are rejected and all-unavailable products render as out of stock', function () {
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock' => 3,
        'is_available' => false,
    ]);
    $defaultVariant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'option_value' => 'M',
        'stock' => 2,
    ]);

    expect($variant->fresh()->is_available)->toBeFalse();
    expect($defaultVariant->fresh()->is_available)->toBeTrue();

    $this->actingAs($customer)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ])->assertSessionHasErrors('variant_id');

    $product->variants()->whereKey($defaultVariant->id)->update(['is_available' => false]);
    $this->actingAs($customer)->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('هذا المنتج غير متوفر حالياً.')
        ->assertDontSee('name="variant_id"', false);
});

test('percentage coupon uses integer piastres and releases on cancellation', function () {
    Mail::fake();
    $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id, 'price' => 333.00, 'is_active' => true]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 5]);

    $coupon = Coupon::factory()->create([
        'code' => 'SAVE10',
        'discount_type' => 'percentage',
        'discount_value' => 10,
        'is_active' => true,
        'max_uses' => 1,
        'per_customer_limit' => 1,
    ]);

    $result = app(CouponValidationService::class)->validate('SAVE10', $customer->id, 33300, collect([$product->id]));
    expect($result['discount_piastres'])->toBe(3330);

    $this->actingAs($customer)->post(route('user.cart.store'), [
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'quantity' => 1,
    ]);
    $cart = Cart::query()->where('user_id', $customer->id)->firstOrFail();

    $order = app(SubmitOrderAction::class)->executeFromCart($cart->id, $customer->id, [
        'name' => $customer->name,
        'email' => $customer->email,
        'phone' => '01012345678',
        'governorate' => 'القاهرة',
        'city' => 'مدينة نصر',
        'street' => 'شارع مكرم عبيد',
        'building_number' => '5',
        'shipping_address' => 'شارع مكرم عبيد، مدينة نصر',
        'coupon_code' => 'SAVE10',
    ]);

    expect(CouponRedemption::query()->where('coupon_id', $coupon->id)->whereNull('released_at')->count())->toBe(1);

    expect(fn () => app(CouponValidationService::class)->validate('SAVE10', $customer->id, 33300, collect([$product->id])))
        ->toThrow(ValidationException::class);

    app(CancelOrderAction::class)->execute($order->id, $customer, 'Customer canceled');

    expect(CouponRedemption::query()->where('coupon_id', $coupon->id)->whereNotNull('released_at')->count())->toBe(1);
});
