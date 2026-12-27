<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MfaController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderLifecycleController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Owner\StaffController;
use App\Http\Controllers\Owner\StoreSettingsController;
use App\Http\Middleware\EnsureMfaVerified;
use App\Http\Middleware\RequireOwnerRole;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::prefix('mfa')->name('mfa.')->group(function () {
        Route::get('/setup', [MfaController::class, 'showSetup'])->name('setup');
        Route::post('/confirm', [MfaController::class, 'confirmEnrollment'])->middleware('throttle:10,1')->name('confirm');
        Route::get('/challenge', [MfaController::class, 'showChallenge'])->name('challenge');
        Route::post('/verify', [MfaController::class, 'verifyChallenge'])->name('verify');
        Route::post('/recovery-codes', [MfaController::class, 'regenerateRecoveryCodes'])->middleware(EnsureMfaVerified::class)->name('recovery.regenerate');
        Route::post('/disable', [MfaController::class, 'disable'])->middleware([EnsureMfaVerified::class, 'throttle:10,1'])->name('disable');
    });

    Route::middleware([EnsureMfaVerified::class])->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/check-email', [UserController::class, 'checkEmail'])->name('check.email');
        Route::resource('/users', UserController::class);
        Route::resource('/products', ProductController::class);
        Route::post('/products/{product}/variants', [ProductVariantController::class, 'store'])->name('products.variants.store');
        Route::put('/products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])->name('products.variants.update');
        Route::patch('/products/{product}/variants/{variant}/stock', [ProductVariantController::class, 'adjustStock'])->name('products.variants.stock');

        Route::post('/orders/{id}/approve', [OrderLifecycleController::class, 'approve'])->whereNumber('id')->name('orders.approve');
        Route::post('/orders/{id}/reject', [OrderLifecycleController::class, 'reject'])->whereNumber('id')->name('orders.reject');
        Route::post('/orders/{id}/cancel', [OrderLifecycleController::class, 'cancel'])->whereNumber('id')->name('orders.cancel');
        Route::post('/orders/{id}/advance', [OrderLifecycleController::class, 'advance'])->whereNumber('id')->name('orders.advance');
        Route::resource('/orders', OrderController::class)->except(['create', 'store']);

        Route::resource('/categories', CategoryController::class);
        Route::resource('/coupons', CouponController::class);
        Route::resource('/blogs', BlogController::class);
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->middleware(RequireOwnerRole::class)->name('activity-logs.index');
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

        Route::prefix('owner')->name('owner.')->middleware([RequireOwnerRole::class])->group(function () {
            Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
            Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
            Route::patch('/staff/{id}/toggle-status', [StaffController::class, 'toggleStatus'])->whereNumber('id')->name('staff.toggle-status');
            Route::get('/settings', [StoreSettingsController::class, 'index'])->name('settings.index');
            Route::put('/settings', [StoreSettingsController::class, 'update'])->name('settings.update');
        });
    });
});
