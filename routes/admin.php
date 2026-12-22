<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderLifecycleController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Owner\StaffController;
use App\Http\Controllers\Owner\StoreSettingsController;
use App\Http\Middleware\RequireOwnerRole;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // User management
    Route::post('/check-email', [UserController::class, 'checkEmail'])->name('check.email');
    Route::resource('/users', UserController::class);

    // Product management
    Route::resource('/products', ProductController::class);

    // Order management & Phase 1 approval/cancellation lifecycle
    Route::post('/orders/{id}/approve', [OrderLifecycleController::class, 'approve'])->whereNumber('id')->name('orders.approve');
    Route::post('/orders/{id}/reject', [OrderLifecycleController::class, 'reject'])->whereNumber('id')->name('orders.reject');
    Route::post('/orders/{id}/cancel', [OrderLifecycleController::class, 'cancel'])->whereNumber('id')->name('orders.cancel');
    Route::post('/orders/{id}/advance', [OrderLifecycleController::class, 'advance'])->whereNumber('id')->name('orders.advance');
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

    // Owner-only operations (TC-21)
    Route::prefix('owner')->name('owner.')->middleware([RequireOwnerRole::class])->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('/settings', [StoreSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [StoreSettingsController::class, 'update'])->name('settings.update');
    });
});
