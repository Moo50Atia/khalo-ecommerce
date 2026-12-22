<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Extend users with MFA & suspension tracking (Sprint 2)
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'mfa_enabled')) {
                $table->boolean('mfa_enabled')->default(false);
            }
            if (! Schema::hasColumn('users', 'mfa_confirmed_at')) {
                $table->timestamp('mfa_confirmed_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable();
            }
        });

        // Extend user_addresses for structured Egyptian addresses (Sprint 6)
        Schema::table('user_addresses', function (Blueprint $table) {
            foreach (['governorate', 'building_number', 'floor', 'apartment'] as $col) {
                if (! Schema::hasColumn('user_addresses', $col)) {
                    $table->string($col, 100)->nullable();
                }
            }
            if (! Schema::hasColumn('user_addresses', 'instructions')) {
                $table->text('instructions')->nullable();
            }
        });

        // Extend product_variants with unique SKU & availability flag (Sprint 3)
        Schema::table('product_variants', function (Blueprint $table) {
            if (! Schema::hasColumn('product_variants', 'sku')) {
                $table->string('sku', 100)->nullable()->unique();
            }
            if (! Schema::hasColumn('product_variants', 'is_available')) {
                $table->boolean('is_available')->default(true);
            }
        });

        // Extend inventory_movements with adjustment reason & movement reference (Sprint 4)
        Schema::table('inventory_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_movements', 'reason')) {
                $table->string('reason', 255)->nullable();
            }
        });

        // Extend orders with Phase 1 approval lifecycle & idempotency metadata (Sprint 6 & 7)
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'lifecycle_status')) {
                $table->string('lifecycle_status', 40)->nullable()->index();
            }
            if (! Schema::hasColumn('orders', 'idempotency_key')) {
                $table->string('idempotency_key', 128)->nullable()->unique();
            }
            if (! Schema::hasColumn('orders', 'stock_deducted_at')) {
                $table->timestamp('stock_deducted_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'stock_restored_at')) {
                $table->timestamp('stock_restored_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'rejected_by')) {
                $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable();
            }
            if (! Schema::hasColumn('orders', 'canceled_at')) {
                $table->timestamp('canceled_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'canceled_by')) {
                $table->foreignId('canceled_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable();
            }
            if (! Schema::hasColumn('orders', 'coupon_id')) {
                $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'address_snapshot')) {
                $table->json('address_snapshot')->nullable();
            }
        });

        // Extend coupons with per-customer limit (Sprint 5)
        Schema::table('coupons', function (Blueprint $table) {
            if (! Schema::hasColumn('coupons', 'per_customer_limit')) {
                $table->unsignedInteger('per_customer_limit')->nullable();
            }
        });

        // Product options definitions (Sprint 3)
        if (! Schema::hasTable('product_options')) {
            Schema::create('product_options', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('code', 60)->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Persistent authenticated carts separated from orders (Sprint 5)
        if (! Schema::hasTable('carts')) {
            Schema::create('carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
                $table->string('currency', 3)->default('EGP');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cart_items')) {
            Schema::create('cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
                $table->unsignedInteger('quantity');
                $table->unsignedBigInteger('unit_price_piastres');
                $table->timestamps();

                $table->unique(['cart_id', 'variant_id']);
            });
        }

        // Coupon redemptions ledger (Sprint 5)
        if (! Schema::hasTable('coupon_redemptions')) {
            Schema::create('coupon_redemptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('coupon_id')->constrained('coupons')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->unsignedBigInteger('discount_piastres')->default(0);
                $table->timestamp('released_at')->nullable();
                $table->timestamps();

                $table->unique(['coupon_id', 'order_id']);
                $table->index(['coupon_id', 'user_id', 'released_at']);
            });
        }

        // Centralized store settings (Sprint 9)
        if (! Schema::hasTable('store_settings')) {
            Schema::create('store_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->string('group', 60)->default('general');
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Notification delivery & retry logs (Sprint 8)
        if (! Schema::hasTable('notification_logs')) {
            Schema::create('notification_logs', function (Blueprint $table) {
                $table->id();
                $table->string('event', 80);
                $table->string('channel', 30)->default('mail');
                $table->string('recipient', 255);
                $table->string('notifiable_type', 150)->nullable();
                $table->unsignedBigInteger('notifiable_id')->nullable();
                $table->string('status', 30)->default('pending'); // pending, sent, failed
                $table->text('error_message')->nullable();
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'channel']);
                $table->index(['notifiable_type', 'notifiable_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('store_settings');
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('product_options');

        Schema::table('coupons', function (Blueprint $table) {
            if (Schema::hasColumn('coupons', 'per_customer_limit')) {
                $table->dropColumn('per_customer_limit');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            foreach (['approved_by', 'rejected_by', 'canceled_by', 'coupon_id'] as $fk) {
                if (Schema::hasColumn('orders', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            $cols = array_values(array_filter([
                'lifecycle_status',
                'idempotency_key',
                'stock_deducted_at',
                'stock_restored_at',
                'approved_at',
                'rejected_at',
                'rejection_reason',
                'canceled_at',
                'cancellation_reason',
                'address_snapshot',
            ], fn (string $c) => Schema::hasColumn('orders', $c)));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('inventory_movements', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_movements', 'reason')) {
                $table->dropColumn('reason');
            }
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $cols = array_values(array_filter(['sku', 'is_available'], fn (string $c) => Schema::hasColumn('product_variants', $c)));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('user_addresses', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['governorate', 'building_number', 'floor', 'apartment', 'instructions'],
                fn (string $c) => Schema::hasColumn('user_addresses', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['mfa_enabled', 'mfa_confirmed_at', 'suspended_at'],
                fn (string $c) => Schema::hasColumn('users', $c),
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
