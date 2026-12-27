<?php

use App\Http\Controllers\User\CartController;
use App\Http\Controllers\User\CheckoutController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\OrderCancellationController;
use App\Http\Controllers\User\OrderController;
use App\Http\Controllers\User\OrderTrackingController;
use App\Http\Controllers\User\VariantSelectionController;
use App\Http\Controllers\User\WishlistController;
use Illuminate\Support\Facades\Route;

Route::prefix('user')->name('user.')->middleware(['auth', 'role:user'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
    Route::delete('/wishlist', [WishlistController::class, 'destroy'])->name('wishlist.delete');

    Route::get('/cart', [CartController::class, 'index'])->name('cart');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');
    Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
    Route::put('/cart/{id}', [CartController::class, 'update'])->whereNumber('id')->name('cart.update');
    Route::delete('/cart/{id}', [CartController::class, 'destroy'])->whereNumber('id')->name('cart.item.delete');

    Route::get('/checkout/{id}', [CheckoutController::class, 'show'])->whereNumber('id')->name('checkout');
    Route::post('/checkout/{id}/coupon', [CheckoutController::class, 'updateCoupon'])->whereNumber('id')->name('checkout.coupon');
    Route::post('/checkout/{id}', [CheckoutController::class, 'store'])->whereNumber('id')->name('checkout.store');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders');
    Route::get('/orders/{id}/tracking', [OrderTrackingController::class, 'show'])->whereNumber('id')->name('orders.tracking');
    Route::get('/order-details/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('order-details');
    Route::post('/orders/{id}/cancel', [OrderCancellationController::class, 'store'])->whereNumber('id')->name('orders.cancel');

    Route::get('/choes-variant', [VariantSelectionController::class, 'show'])->name('chose.variant');
});
