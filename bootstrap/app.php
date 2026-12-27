<?php

use App\Http\Middleware\CheckBlogOwner;
use App\Http\Middleware\CheckProductOwner;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Order;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            EnsureAccountActive::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'active' => EnsureAccountActive::class,
            'check_blog' => CheckBlogOwner::class,
            'check_product' => CheckProductOwner::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->call(function () {
            Order::where('status', 'pending')
                ->whereNull('lifecycle_status')
                ->where('expires_at', '<', now())
                ->delete();
        })->daily();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
