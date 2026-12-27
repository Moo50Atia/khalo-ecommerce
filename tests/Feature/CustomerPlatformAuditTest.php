<?php

use App\Enums\OrderStatus;
use App\Models\Blog;
use App\Models\BlogReview;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public catalog search filters products and excludes inactive products', function () {
    $category = Category::factory()->create();
    $cheap = Product::factory()->create(['category_id' => $category->id, 'name' => 'Audit Cotton', 'price' => 100, 'is_active' => true]);
    $expensive = Product::factory()->create(['category_id' => $category->id, 'name' => 'Audit Linen', 'price' => 500, 'is_active' => true]);
    $hidden = Product::factory()->create(['category_id' => $category->id, 'name' => 'Audit Hidden', 'is_active' => false]);

    $this->get(route('product.search', ['search' => 'Audit', 'max_price' => 200]))
        ->assertOk()->assertSee($cheap->name)->assertDontSee($expensive->name)->assertDontSee($hidden->name);
    $this->get(route('products.show', $hidden))->assertNotFound();
    $this->getJson(route('product.search', ['max_price' => -1]))->assertUnprocessable();
});

test('registration cannot assign staff roles and login rejects invalid credentials', function () {
    $this->post('/register', [
        'name' => 'Audit Customer', 'email' => 'audit-customer@example.test',
        'password' => 'password', 'password_confirmation' => 'password', 'role' => 'admin',
    ])->assertSessionHasErrors('role');
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'audit-customer@example.test']);

    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($user);
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

test('published blogs can be rated and other customers cannot delete the rating', function () {
    $author = User::factory()->create();
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $blog = Blog::factory()->create(['author_id' => $author->id, 'is_published' => true]);
    $draft = Blog::factory()->create(['author_id' => $author->id, 'is_published' => false]);
    $this->get(route('blogs.show', $blog))->assertOk();
    $this->get(route('blogs.show', $draft))->assertNotFound();
    $this->post(route('blogs.rate', $blog), ['rate' => 5])->assertRedirect(route('login'));
    $this->actingAs($customer)->post(route('blogs.rate', $blog), ['rate' => 6])->assertSessionHasErrors('rate');
    $this->actingAs($customer)->post(route('blogs.rate', $draft), ['rate' => 5])->assertNotFound();
    $this->actingAs($customer)->post(route('blogs.rate', $blog), ['rate' => 4])->assertRedirect();
    $this->actingAs($customer)->post(route('blogs.rate', $blog), ['rate' => 5])->assertRedirect();
    $review = BlogReview::query()->where('blog_id', $blog->id)->where('user_id', $customer->id)->sole();
    expect((int) $review->rate)->toBe(5);
    $this->actingAs($other)->delete(route('blogs.reviews.destroy', $review))->assertForbidden();
    $this->assertDatabaseHas('blog_reviews', ['id' => $review->id]);
    $this->actingAs($customer)->delete(route('blogs.reviews.destroy', $review))->assertRedirect();
    $this->assertDatabaseMissing('blog_reviews', ['id' => $review->id]);
});

test('wishlist and product reviews are scoped to the signed in customer', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $product = Product::factory()->create(['category_id' => Category::factory(), 'is_active' => true]);
    $this->post(route('products.wishlist.add', $product))->assertRedirect(route('login'));
    $this->actingAs($customer)->post(route('products.wishlist.add', $product))->assertRedirect();
    $this->actingAs($customer)->post(route('products.wishlist.add', $product))->assertRedirect();
    $this->actingAs($other)->delete(route('user.wishlist.delete'), ['product_id' => $product->id])->assertRedirect();
    $this->actingAs($customer)->get(route('user.wishlist'))->assertOk()->assertSee($product->name);
    $this->actingAs($customer)->post(route('products.review.store', $product), ['rating' => 0])->assertSessionHasErrors('rating');
    $this->actingAs($customer)->post(route('products.review.store', $product), ['rating' => 5, 'comment' => 'Audit review'])->assertRedirect();
    $this->actingAs($customer)->post(route('products.review.store', $product), ['rating' => 4])->assertRedirect();
    expect(ProductReview::query()->where('user_id', $customer->id)->where('product_id', $product->id)->count())->toBe(1);
    $this->actingAs($customer)->delete(route('user.wishlist.delete'), ['product_id' => $product->id])->assertRedirect();
    $this->actingAs($customer)->get(route('user.wishlist'))->assertOk()->assertDontSee($product->name);
});

test('tracking uses lifecycle labels and rejects other customers', function () {
    app()->setLocale('ar');
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'processing', 'lifecycle_status' => OrderStatus::PREPARING->value]);
    OrderStatusHistory::create(['order_id' => $order->id, 'from_status' => 'awaiting_approval', 'to_status' => 'preparing', 'changed_by' => $customer->id]);
    $this->actingAs($customer)->get(route('user.orders.tracking', $order))->assertOk()->assertSee('جاري التجهيز');
    $this->actingAs($other)->get(route('user.orders.tracking', $order))->assertNotFound();
    $this->actingAs($other)->get(route('user.order-details', $order))->assertForbidden();
});

test('profile deletion preserves orders and prevents staff self deletion', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'processing', 'lifecycle_status' => 'preparing']);
    $this->actingAs($customer)->from(route('profile.edit'))->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('profile.edit'))->assertSessionHasErrorsIn('userDeletion', 'password');
    $this->assertAuthenticatedAs($customer);
    $this->assertDatabaseHas('orders', ['id' => $order->id]);
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->delete(route('profile.destroy'), ['password' => 'password'])->assertForbidden();
    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});

test('dashboard and variant selection reflect the customer and available stock', function () {
    app()->setLocale('ar');
    $customer = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'processing', 'lifecycle_status' => 'preparing']);
    $product = Product::factory()->create(['category_id' => Category::factory(), 'is_active' => true]);
    $unavailable = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 10, 'is_available' => false]);
    $this->actingAs($customer)->get(route('user.dashboard'))->assertOk()->assertSee($order->order_number)->assertSee('جاري التجهيز');
    $this->get(route('user.chose.variant', ['product_id' => $product->id]))->assertOk()->assertSee('غير متاح في المخزون')->assertDontSee('name="variant_id"', false);
    $available = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 2, 'is_available' => true]);
    $this->get(route('user.chose.variant', ['product_id' => $product->id]))->assertOk()
        ->assertSee('value="'.$unavailable->id.'" disabled', false)->assertSee('value="'.$available->id.'"', false);
    $this->getJson(route('user.chose.variant'))->assertUnprocessable();
});
