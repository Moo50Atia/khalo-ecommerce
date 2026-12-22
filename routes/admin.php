<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // User management
    Route::post('/check-email', [UserController::class, 'checkEmail'])->name('check.email');
    Route::resource('/users', UserController::class);

    // Product management
    Route::resource('/products', ProductController::class);

    // Order management
    Route::resource('/orders', OrderController::class)->except(['create', 'store']);

    // Category management
    Route::resource('/categories', CategoryController::class);

    // Coupon management
    Route::resource('/coupons', CouponController::class);

    // Blog management
    Route::resource('/blogs', BlogController::class);

    // Activity Log management
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    // Global Inventory management
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
});
