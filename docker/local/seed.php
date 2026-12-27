<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('local') || config('database.connections.mysql.host') !== 'db'
    || DB::connection()->getDatabaseName() !== 'khalo_local') {
    throw new RuntimeException('Local Docker fixtures only.');
}

DB::transaction(function () {
    $dates = ['created_at' => now(), 'updated_at' => now()];
    foreach (['customer' => 'user', 'second' => 'user', 'admin' => 'admin', 'owner' => 'superadmin'] as $name => $role) {
        $email = $name.'@khalo.test';
        if (! DB::table('users')->where('email', $email)->exists()) {
            $password = getenv('E2E_'.strtoupper($name).'_PASSWORD');
            if (! $password) {
                throw new RuntimeException('Missing local fixture password.');
            }
            DB::table('users')->insert($dates + [
                'name' => 'Khalo '.ucfirst($name), 'email' => $email, 'password' => Hash::make($password),
                'email_verified_at' => now(), 'role' => $role, 'status' => 'active',
            ]);
        }
    }

    // The category marks an initialized catalog. Never reset stock or orders on restart.
    if (DB::table('categories')->where('slug', 'khalo-local')->exists()) {
        return;
    }
    $category = DB::table('categories')->insertGetId($dates + ['name' => 'ملابس', 'slug' => 'khalo-local']);
    foreach (['تي شيرت قطني' => 450, 'قميص كتان' => 750, 'سويت شيرت' => 900] as $name => $price) {
        $product = DB::table('products')->insertGetId($dates + [
            'name' => $name, 'category_id' => $category, 'price' => $price, 'is_featured' => true,
            'description' => 'منتج تجريبي لاختبار الطلبات والمقاسات', 'short_description' => $name,
        ]);
        foreach (['S' => 0, 'M' => 50, 'L' => 1] as $size => $stock) {
            DB::table('product_variants')->insert($dates + [
                'product_id' => $product, 'option_name' => 'Size', 'option_value' => $size,
                'stock' => $stock, 'price_modifier' => 0, 'sku' => 'LOCAL-'.$product.'-'.$size,
            ]);
        }
    }
    DB::table('coupons')->insert($dates + [
        'code' => 'LOCAL10', 'description' => 'خصم تجريبي', 'discount_type' => 'percentage',
        'discount_value' => 10, 'is_active' => true, 'valid_from' => now()->subDay(), 'valid_to' => now()->addYear(),
    ]);
});
