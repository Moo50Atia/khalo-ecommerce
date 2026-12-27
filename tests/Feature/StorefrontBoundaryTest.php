<?php

use App\Models\Blog;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;

test('guests can open the public pages', function ($path) {
    $this->get($path)->assertOk();
})->with(['/', '/products', '/blogs', '/about', '/contact', '/faq', '/policy']);

test('unpublished products stay out of the catalog and customer actions', function () {
    $product = Product::factory()->create(['is_active' => false, 'name' => 'Hidden Item']);
    $this->get(route('products.index'))->assertOk()->assertDontSee($product->name);
    $this->get(route('product.search', ['search' => 'Hidden']))->assertOk()->assertDontSee($product->name);
    $this->get(route('products.show', $product))->assertNotFound();
    $this->actingAs(User::factory()->create());
    $this->post(route('products.wishlist.add', $product))->assertNotFound();
    $this->post(route('products.review.store', $product), ['rating' => 5])->assertNotFound();
    $this->assertDatabaseCount('wishlists', 0);
    $this->assertDatabaseCount('product_reviews', 0);
});

test('a customer cannot access drafts or write blog posts', function () {
    $blog = Blog::factory()->create(['is_published' => false]);
    $this->get(route('blogs.show', $blog))->assertNotFound();
    $this->actingAs(User::factory()->create());
    $this->get(route('blogs.create'))->assertForbidden();
    $this->post(route('blogs.rate', $blog), ['rate' => 5])->assertNotFound();
    $this->assertDatabaseCount('blog_reviews', 0);
});

test('staff cannot change their own authorization city via profile', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->patch(route('profile.updateAddress'), [
            'address_line1' => '1 Test Road', 'city' => 'Cairo', 'state' => 'Cairo',
            'country' => 'Egypt', 'postal_code' => '11511',
        ])->assertForbidden();
    $this->assertDatabaseCount('user_addresses', 0);
});

test('staff can open category and coupon forms and see stored values', function () {
    $this->actingAsVerifiedStaff(User::factory()->create(['role' => 'admin']));
    $category = Category::factory()->create();
    $coupon = Coupon::factory()->create();
    foreach (['categories' => [$category, 'name'], 'coupons' => [$coupon, 'code']] as $resource => [$model, $field]) {
        $this->get(route("admin.$resource.create"))->assertOk()->assertSee('name="'.$field.'"', false);
        $this->get(route("admin.$resource.edit", $model))->assertOk()->assertSee($model->$field);
        $this->get(route("admin.$resource.show", $model))->assertOk()->assertSee($model->$field);
    }
});

test('customer and order records respect staff city on direct URLs', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'processing']);
    UserAddress::factory()->create(['user_id' => $admin->id, 'city' => 'Cairo']);
    UserAddress::factory()->create(['user_id' => $customer->id, 'city' => 'Alexandria']);
    $this->actingAs($admin);
    $this->get(route('admin.users.show', $customer))->assertNotFound();
    $this->get(route('admin.orders.show', $order))->assertNotFound();
    $this->put(route('admin.orders.update', $order), ['status' => 'shipped'])->assertNotFound();
    expect($order->refresh()->status)->toBe('processing');
});

test('staff detail and edit pages render stored data without password hashes', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAsVerifiedStaff($admin);
    $customer = User::factory()->create(['role' => 'user']);
    $this->get(route('admin.users.show', $customer))->assertOk()->assertDontSee($customer->password, false);
    $this->get(route('admin.users.show', $admin))->assertForbidden();
    $product = Product::factory()->create();
    $blog = Blog::factory()->create(['author_id' => $admin->id]);
    foreach (['products' => [$product, 'name'], 'blogs' => [$blog, 'title']] as $resource => [$model, $field]) {
        $this->get(route("admin.$resource.edit", $model))->assertOk()->assertSee($model->$field);
        $this->get(route("admin.$resource.show", $model))->assertOk()->assertSee($model->$field);
    }
});

test('a brand product needs no marketplace seller to be purchased', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['vendor_id' => null, 'price' => 20]);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 3, 'price_modifier' => 0]);
    $this->actingAs($user)->post(route('user.cart.store'), [
        'product_id' => $product->id, 'variant_id' => $variant->id,
    ])->assertRedirect(route('user.cart'));
    $cart = $user->cart()->sole();
    $line = $cart->items()->sole();
    $this->put(route('user.cart.update', $cart), ['items' => [
        $line->id => ['quantity' => 2], 999999 => ['quantity' => 1],
    ]])->assertSessionHasErrors('items');
    expect($line->refresh()->quantity)->toBe(1);
    $this->post(route('user.checkout.store', $cart), [
        'name' => 'Shopper', 'phone' => '01011112222', 'email' => 'shopper@example.test',
        'governorate' => 'القاهرة', 'city' => 'المعادي', 'street' => '1 Test Street',
        'building_number' => '1', 'same_as_shipping' => true,
    ])->assertRedirect();
    $order = $user->orders()->sole();
    expect($order->lifecycle_status)->toBe('awaiting_approval');
    expect($order->payment_status)->toBe('unpaid');
    expect($variant->refresh()->stock)->toBe(2);
});
