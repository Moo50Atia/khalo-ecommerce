<?php

use App\Http\Controllers\HandleOrdersControler;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\OrderTrackingController;
use Illuminate\Support\Facades\Route;

Route::prefix('user')->name('user.')->middleware(['auth', 'role:user'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/wishlist', [HandleOrdersControler::class, 'Wishlist'])->name('wishlist');
    Route::delete('/wishlist', [HandleOrdersControler::class, 'DeleteWishlist'])->name('wishlist.delete');

    Route::get('/cart', [HandleOrdersControler::class, 'GetCart'])->name('cart');
    Route::post('/cart', [HandleOrdersControler::class, 'PostCart'])->name('cart.store');
    Route::put('/cart/{id}', [HandleOrdersControler::class, 'UpdateCart'])->whereNumber('id')->name('cart.update');
    Route::delete('/cart/{id}', [HandleOrdersControler::class, 'DestroyItem'])->whereNumber('id')->name('cart.item.delete');

    Route::get('/checkout/{id}', [HandleOrdersControler::class, 'GetCheckout'])->whereNumber('id')->name('checkout');
    Route::post('/checkout/{id}', [HandleOrdersControler::class, 'PostCheckout'])->whereNumber('id')->name('checkout.store');
    Route::get('/orders', [HandleOrdersControler::class, 'GetOrders'])->name('orders');
    Route::get('/orders/{id}/tracking', [OrderTrackingController::class, 'show'])->whereNumber('id')->name('orders.tracking');
    Route::get('/order-details/{id}', [HandleOrdersControler::class, 'GetOrderDetails'])->whereNumber('id')->name('order-details');
    Route::get('/choes-variant', [HandleOrdersControler::class, 'GetVariants'])->name('chose.variant');
});
