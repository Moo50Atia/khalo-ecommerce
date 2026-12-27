<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'mfa_secret')) {
                $table->text('mfa_secret')->nullable();
            }
            if (! Schema::hasColumn('users', 'mfa_recovery_codes')) {
                $table->text('mfa_recovery_codes')->nullable();
            }
        });

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'coupon_code_snapshot')) {
                $table->string('coupon_code_snapshot', 100)->nullable();
            }
        });

        Schema::table('order_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_items', 'product_name')) {
                $table->string('product_name', 255)->nullable();
            }
            if (! Schema::hasColumn('order_items', 'variant_label')) {
                $table->string('variant_label', 255)->nullable();
            }
            if (! Schema::hasColumn('order_items', 'variant_sku')) {
                $table->string('variant_sku', 100)->nullable();
            }
            if (! Schema::hasColumn('order_items', 'unit_price_piastres')) {
                $table->unsignedBigInteger('unit_price_piastres')->nullable();
            }
        });

        // Idempotent, non-destructive migration of legacy unsubmitted pending orders into carts/cart_items.
        if (Schema::hasTable('carts') && Schema::hasTable('cart_items') && Schema::hasTable('orders') && Schema::hasTable('order_items')) {
            $legacyOrders = DB::table('orders')
                ->where('status', 'pending')
                ->whereNull('lifecycle_status')
                ->whereNotNull('user_id')
                ->orderBy('id')
                ->get(['id', 'user_id', 'coupon_id']);

            foreach ($legacyOrders as $legacyOrder) {
                $items = DB::table('order_items')
                    ->where('order_id', $legacyOrder->id)
                    ->whereNotNull('product_id')
                    ->whereNotNull('variant_id')
                    ->get(['product_id', 'variant_id', 'quantity', 'price']);

                if ($items->isEmpty()) {
                    continue;
                }

                $cartId = DB::table('carts')->where('user_id', $legacyOrder->user_id)->value('id');
                if (! $cartId) {
                    $cartId = DB::table('carts')->insertGetId([
                        'user_id' => $legacyOrder->user_id,
                        'coupon_id' => $legacyOrder->coupon_id,
                        'currency' => 'EGP',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                foreach ($items as $item) {
                    $exists = DB::table('cart_items')
                        ->where('cart_id', $cartId)
                        ->where('variant_id', $item->variant_id)
                        ->exists();

                    if ($exists || (int) $item->quantity < 1) {
                        continue;
                    }

                    $unitPiastres = (int) round(((float) $item->price) * 100);
                    DB::table('cart_items')->insert([
                        'cart_id' => $cartId,
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'quantity' => (int) $item->quantity,
                        'unit_price_piastres' => max(0, $unitPiastres),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $cols = array_values(array_filter(
                ['product_name', 'variant_label', 'variant_sku', 'unit_price_piastres'],
                fn (string $c) => Schema::hasColumn('order_items', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'coupon_code_snapshot')) {
                $table->dropColumn('coupon_code_snapshot');
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            $cols = array_values(array_filter(
                ['mfa_secret', 'mfa_recovery_codes'],
                fn (string $c) => Schema::hasColumn('users', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
