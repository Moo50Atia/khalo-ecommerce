<?php

use App\Http\Controllers\all_pages\BlogController;
use App\Http\Controllers\all_pages\IndexController;
use App\Http\Controllers\all_pages\ProductController;
use App\Http\Controllers\GuestCartController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureMfaVerified;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::get('/', [IndexController::class, 'index'])->name('index');

Route::controller(ProfileController::class)->middleware('auth')->prefix('profile')->name('profile.')->group(function () {

    Route::get('/edit', 'edit')->name('edit');
    Route::delete('/delete', 'destroy')->name('destroy');
    Route::patch('/update-address', 'updateAddress')->name('updateAddress');
    Route::patch('/update-personal', 'updatePersonal')->name('updatePersonal');
});

Route::get('/products/search', [ProductController::class, 'search'])->name('product.search');

Route::prefix('cart')->name('guest.cart.')->controller(GuestCartController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/items', 'store')->name('items.store');
    Route::patch('/items/{variantId}', 'update')->whereNumber('variantId')->name('items.update');
    Route::delete('/items/{variantId}', 'destroy')->whereNumber('variantId')->name('items.destroy');
    Route::get('/checkout', 'checkout')->name('checkout');
    Route::post('/merge', 'merge')->middleware(['auth', 'role:user'])->name('merge');
});

// Routes عامة يقدر أي حد يشوفها
Route::resource('/products', ProductController::class)->only(['index', 'show']);

// Add to wishlist route
Route::post('/products/{product}/wishlist', [ProductController::class, 'addToWishlist'])->name('products.wishlist.add')->middleware(['auth', 'role:user']);

// Add product review route
Route::post('/products/{product}/review', [ProductController::class, 'storeReview'])->name('products.review.store')->middleware(['auth', 'role:user']);

Route::view('/policy', 'public.policy');
Route::view('/about', 'about')->name('about');
Route::view('/contact', 'contact')->name('contact');
Route::view('/faq', 'faq')->name('faq');

Route::middleware(['auth', 'role:admin', EnsureMfaVerified::class, 'check_blog'])->resource('/blogs', BlogController::class)
    ->withoutMiddlewareFor(['index', 'show'], ['auth', 'role:admin', EnsureMfaVerified::class, 'check_blog'])
    ->withoutMiddlewareFor(['store', 'create'], ['check_blog']);

// Blog rating route
Route::post('/blogs/{blog}/rate', [BlogController::class, 'rate'])->name('blogs.rate')->middleware('auth');

// Blog review delete route
Route::delete('/blogs/reviews/{review}', [BlogController::class, 'destroyReview'])->name('blogs.reviews.destroy')->middleware('auth');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/user.php';
require __DIR__.'/superadmin.php';
