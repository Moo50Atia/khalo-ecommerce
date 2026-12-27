<?php

namespace Tests\Feature\DataIntegrity;

use App\Models;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;
use Tests\TestCase;

class CommerceRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    /** Create one connected graph without factories or observers. */
    private function graph(): array
    {
        $id = [];
        $insert = function (string $key, string $table, array $values) use (&$id): void {
            $id[$key] = DB::table($table)->insertGetId($values);
        };
        $insert('user', 'users', ['name' => 'Fixture', 'email' => 'fixture@example.test', 'password' => 'unused']);
        $insert('address', 'user_addresses', ['user_id' => $id['user']]);
        $insert('vendor', 'vendors', ['user_id' => $id['user'], 'store_name' => 'Fixture', 'slug' => 'fixture']);
        $insert('parent', 'categories', ['name' => 'Parent', 'slug' => 'parent']);
        $insert('category', 'categories', ['name' => 'Child', 'slug' => 'child', 'parent_id' => $id['parent']]);
        $insert('product', 'products', ['category_id' => $id['category'], 'vendor_id' => $id['vendor'], 'name' => 'Product', 'description' => 'Description', 'short_description' => 'Short', 'price' => 10]);
        $insert('variant', 'product_variants', ['product_id' => $id['product'], 'option_name' => 'Size', 'option_value' => 'M', 'stock' => 5, 'sku' => 'SKU']);
        $insert('coupon', 'coupons', ['code' => 'FIXTURE', 'description' => 'Fixture', 'discount_type' => 'percentage', 'discount_value' => 10, 'product_id' => $id['product']]);
        $insert('cart', 'carts', ['user_id' => $id['user'], 'coupon_id' => $id['coupon']]);
        $insert('cartItem', 'cart_items', ['cart_id' => $id['cart'], 'product_id' => $id['product'], 'variant_id' => $id['variant'], 'quantity' => 2, 'unit_price_piastres' => 1000]);
        $insert('order', 'orders', ['user_id' => $id['user'], 'order_number' => 'ORD-FIXTURE', 'coupon_id' => $id['coupon'], 'coupon_code_snapshot' => 'FIXTURE', 'address_snapshot' => json_encode(['city' => 'Cairo'], JSON_THROW_ON_ERROR), 'approved_by' => $id['user'], 'rejected_by' => $id['user'], 'canceled_by' => $id['user'], 'lifecycle_status' => 'awaiting_approval']);
        $insert('item', 'order_items', ['order_id' => $id['order'], 'product_id' => $id['product'], 'variant_id' => $id['variant'], 'vendor_id' => $id['vendor'], 'quantity' => 2, 'price' => 10, 'product_name' => 'Snapshot', 'variant_label' => 'Size: M', 'unit_price_piastres' => 1000]);
        $insert('history', 'order_status_history', ['order_id' => $id['order'], 'to_status' => 'awaiting_approval', 'changed_by' => $id['user']]);
        $insert('redemption', 'coupon_redemptions', ['order_id' => $id['order'], 'coupon_id' => $id['coupon'], 'user_id' => $id['user']]);
        $insert('movement', 'inventory_movements', ['product_id' => $id['product'], 'variant_id' => $id['variant'], 'movement_type' => 'out', 'quantity' => -2, 'previous_stock' => 7, 'new_stock' => 5, 'created_by' => $id['user'], 'reference_type' => Models\Order::class, 'reference_id' => $id['order']]);
        $insert('review', 'product_reviews', ['user_id' => $id['user'], 'product_id' => $id['product'], 'rating' => 5]);
        $insert('wishlist', 'wishlists', ['user_id' => $id['user'], 'product_id' => $id['product']]);
        $insert('blog', 'blogs', ['author_id' => $id['user'], 'title' => 'Blog', 'slug' => 'blog', 'content' => 'Content']);
        $insert('blogReview', 'blog_reviews', ['blog_id' => $id['blog'], 'user_id' => $id['user'], 'rate' => 5]);
        $insert('plan', 'plans', ['name' => 'Plan', 'type' => 'vendor', 'price' => 10, 'duration_days' => 30]);
        $insert('subscription', 'subscriptions', ['user_id' => $id['user'], 'plan_id' => $id['plan']]);
        $insert('setting', 'store_settings', ['key' => 'fixture', 'updated_by' => $id['user']]);
        DB::table('guest_cart_merges')->insert([
            'token' => '00000000-0000-4000-8000-000000000001',
            'user_id' => $id['user'],
            'items' => '{}',
            'created_at' => now(),
        ]);
        foreach ([
            'card' => [Models\Product::class, 'product', 'card'],
            'detail' => [Models\Product::class, 'product', 'detail'],
            'cover' => [Models\Blog::class, 'blog', 'cover'],
            'blogDetail' => [Models\Blog::class, 'blog', 'detail'],
            'vendorImage' => [Models\Vendor::class, 'vendor', 'card'],
            'userImage' => [Models\User::class, 'user', 'card'],
        ] as $key => [$type, $owner, $kind]) {
            $insert($key, 'images', ['url' => $key.'.png', 'imageable_type' => $type, 'imageable_id' => $id[$owner], 'type' => $kind]);
        }
        $insert('log', 'activity_logs', ['log_type' => 'test', 'event' => 'test', 'trackable_type' => Models\User::class, 'trackable_id' => $id['user'], 'causer_type' => Models\User::class, 'causer_id' => $id['user']]);

        return $id;
    }

    public function test_every_declared_relation_resolves_to_the_expected_fixture(): void
    {
        $id = $this->graph();
        $map = [
            Models\ActivityLog::class => ['log', ['trackable' => 'user', 'causer' => 'user']],
            Models\Blog::class => ['blog', ['author' => 'user', 'coverImage' => 'cover', 'detailImages' => 'blogDetail', 'reviews' => 'blogReview', 'image' => 'cover']],
            Models\BlogReview::class => ['blogReview', ['blog' => 'blog', 'user' => 'user']],
            Models\Cart::class => ['cart', ['user' => 'user', 'coupon' => 'coupon', 'items' => 'cartItem']],
            Models\CartItem::class => ['cartItem', ['cart' => 'cart', 'product' => 'product', 'variant' => 'variant']],
            Models\Category::class => ['category', ['parent' => 'parent']],
            Models\Coupon::class => ['coupon', ['product' => 'product']],
            Models\CouponRedemption::class => ['redemption', ['coupon' => 'coupon', 'user' => 'user', 'order' => 'order']],
            Models\Image::class => ['card', ['imageable' => 'product']],
            Models\InventoryMovement::class => ['movement', ['product' => 'product', 'variant' => 'variant', 'createdByUser' => 'user']],
            Models\Order::class => ['order', ['user' => 'user', 'coupon' => 'coupon', 'items' => 'item', 'products' => 'product', 'vendor' => 'vendor', 'vendors' => 'vendor', 'statusHistory' => 'history']],
            Models\OrderItem::class => ['item', ['order' => 'order', 'product' => 'product', 'variant' => 'variant', 'vendor' => 'vendor']],
            Models\OrderStatusHistory::class => ['history', ['order' => 'order', 'changedByUser' => 'user', 'changer' => 'user']],
            Models\Plan::class => ['plan', ['subscriptions' => 'subscription']],
            Models\Product::class => ['product', ['category' => 'category', 'variants' => 'variant', 'productReviews' => 'review', 'coupon' => 'coupon', 'vendor' => 'vendor', 'image' => 'card', 'images' => 'detail', 'orderItems' => 'item', 'orders' => 'order', 'wishlists' => 'wishlist', 'inventoryMovements' => 'movement']],
            Models\ProductReview::class => ['review', ['user' => 'user', 'product' => 'product']],
            Models\ProductVariant::class => ['variant', ['product' => 'product']],
            Models\Subscription::class => ['subscription', ['user' => 'user', 'plan' => 'plan']],
            Models\User::class => ['user', ['addresses' => 'address', 'vendor' => 'vendor', 'cart' => 'cart', 'orders' => 'order', 'subscription' => 'subscription', 'wishlists' => 'wishlist', 'productReviews' => 'review', 'blogs' => 'blog', 'images' => 'userImage']],
            Models\UserAddress::class => ['address', ['user' => 'user']],
            Models\Vendor::class => ['vendor', ['user' => 'user', 'products' => 'product', 'image' => 'vendorImage', 'orders' => 'order']],
            Models\Wishlist::class => ['wishlist', ['user' => 'user', 'product' => 'product']],
        ];

        // Category inverse relations need the parent, whose children/products differ.
        $map[Models\Category::class] = ['category', ['parent' => 'parent', 'products' => 'product']];
        foreach ($map as $class => [$source, $relations]) {
            $model = $class::query()->findOrFail($id[$source]);
            foreach ($relations as $method => $target) {
                $relation = $model->{$method}();
                $this->assertInstanceOf(Relation::class, $relation, "$class::$method");
                $result = $relation->getResults();
                $keys = $result instanceof Collection ? $result->modelKeys() : [$result?->getKey()];
                $this->assertContains($id[$target], $keys, "$class::$method");
            }
        }

        // Detect new untested relations rather than silently losing coverage.
        $map[Models\Category::class][1]['children'] = 'category';
        foreach ($map as $class => [, $relations]) {
            $declared = [];
            foreach ((new ReflectionClass($class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $type = $method->getReturnType();
                if ($method->getDeclaringClass()->getName() === $class && $type instanceof \ReflectionNamedType && is_a($type->getName(), Relation::class, true)) {
                    $declared[] = $method->getName();
                }
            }
            $this->assertEqualsCanonicalizing($declared, array_keys($relations), $class);
        }
        $this->assertSame($id['category'], Models\Category::findOrFail($id['parent'])->children()->firstOrFail()->id);
    }

    public function test_each_foreign_key_rejects_an_orphan(): void
    {
        $this->graph();
        $count = 0;
        foreach (Schema::getTables() as $table) {
            foreach (Schema::getForeignKeys($table['name']) as $foreign) {
                $column = $foreign['columns'][0];
                $name = $table['name'];
                $this->assertTrue(DB::table($name)->exists(), "Missing fixture for $name");
                DB::beginTransaction();
                try {
                    DB::table($name)->update([$column => 999999999]);
                    $this->fail("$name.$column accepted an orphan");
                } catch (QueryException $exception) {
                    $this->assertNotEmpty($exception->errorInfo);
                } finally {
                    DB::rollBack();
                }
                $count++;
            }
        }
        $this->assertGreaterThanOrEqual(35, $count);
    }

    public function test_history_is_protected_and_nullable_references_are_cleared(): void
    {
        $id = $this->graph();
        foreach ([['users', 'user'], ['products', 'product'], ['orders', 'order']] as [$table, $key]) {
            DB::beginTransaction();
            try {
                DB::table($table)->where('id', $id[$key])->delete();
                $this->fail("$table deletion should be restricted");
            } catch (QueryException $exception) {
                $this->assertNotEmpty($exception->errorInfo);
            } finally {
                DB::rollBack();
            }
        }
        DB::table('products')->where('id', $id['product'])->update(['name' => 'Renamed']);
        DB::table('user_addresses')->where('id', $id['address'])->update(['city' => 'Changed']);
        $order = Models\Order::findOrFail($id['order']);
        $this->assertSame(['city' => 'Cairo'], $order->address_snapshot);
        $this->assertSame('FIXTURE', $order->coupon_code_snapshot);
        DB::table('product_variants')->where('id', $id['variant'])->delete();
        $this->assertDatabaseHas('order_items', ['id' => $id['item'], 'product_name' => 'Snapshot', 'variant_label' => 'Size: M', 'variant_id' => null]);
        $this->assertDatabaseHas('inventory_movements', ['id' => $id['movement'], 'variant_id' => null]);
        $this->assertDatabaseMissing('cart_items', ['id' => $id['cartItem']]);
        DB::table('coupons')->where('id', $id['coupon'])->delete();
        $this->assertDatabaseHas('orders', ['id' => $id['order'], 'coupon_id' => null]);
        $this->assertDatabaseHas('carts', ['id' => $id['cart'], 'coupon_id' => null]);
        $this->assertDatabaseMissing('coupon_redemptions', ['id' => $id['redemption']]);
        DB::table('plans')->where('id', $id['plan'])->delete();
        $this->assertDatabaseHas('subscriptions', ['id' => $id['subscription'], 'plan_id' => null]);
    }

    public function test_vendor_orders_are_unique_when_an_order_has_multiple_lines(): void
    {
        $id = $this->graph();
        DB::table('order_items')->insert([
            'order_id' => $id['order'],
            'product_id' => $id['product'],
            'vendor_id' => $id['vendor'],
            'variant_id' => $id['variant'],
            'quantity' => 1,
            'price' => 10,
        ]);
        $vendor = Models\Vendor::findOrFail($id['vendor']);
        $this->assertSame([$id['order']], $vendor->orders()->get()->modelKeys());
        $this->assertSame([$id['vendor']], Models\Order::findOrFail($id['order'])->vendors()->get()->modelKeys());
    }

    /**
     * Clone a parent without incoming references, then point one actual child
     * at it. This isolates each FK's delete rule from other restrictions.
     */
    private function cloneParent(string $table, int $id): int
    {
        $row = (array) DB::table($table)->where('id', $id)->firstOrFail();
        unset($row['id']);
        $suffix = bin2hex(random_bytes(6));
        foreach (['email', 'slug', 'code', 'order_number', 'sku'] as $unique) {
            if (isset($row[$unique])) {
                $row[$unique] = $unique === 'email' ? "fixture-$suffix@example.test" : "$unique-$suffix";
            }
        }
        if (in_array($table, ['vendors', 'carts'], true)) {
            $row['user_id'] = $this->cloneParent('users', (int) $row['user_id']);
        }
        if ($table === 'orders') {
            $row['idempotency_key'] = null;
        }

        return DB::table($table)->insertGetId($row);
    }

    public function test_every_foreign_key_applies_its_delete_rule(): void
    {
        $this->graph();
        $count = 0;
        foreach (Schema::getTables() as $table) {
            $name = $table['name'];
            foreach (Schema::getForeignKeys($name) as $foreign) {
                $column = $foreign['columns'][0];
                $child = DB::table($name)->whereNotNull($column)->firstOrFail();
                $parent = $foreign['foreign_table'];
                $rule = strtolower($foreign['on_delete']);
                DB::beginTransaction();
                try {
                    $clone = $this->cloneParent($parent, (int) $child->{$column});
                    // A live product has protected order lines and inventory.
                    // Use a fresh product when checking category cascades.
                    $childKey = $name === 'guest_cart_merges' ? 'token' : 'id';
                    $childId = $name === 'products' && $column === 'category_id'
                        ? $this->cloneParent($name, (int) $child->id)
                        : $child->{$childKey};
                    DB::table($name)->where($childKey, $childId)->update([$column => $clone]);
                    if (in_array($rule, ['restrict', 'no action'], true)) {
                        try {
                            DB::table($parent)->where('id', $clone)->delete();
                            $this->fail("$name.$column should restrict deletion");
                        } catch (QueryException $exception) {
                            $this->assertNotEmpty($exception->errorInfo, "$name.$column");
                        }
                    } else {
                        DB::table($parent)->where('id', $clone)->delete();
                        if ($rule === 'cascade') {
                            $this->assertDatabaseMissing($name, [$childKey => $childId]);
                        } elseif (in_array($rule, ['set null', 'set_null'], true)) {
                            $this->assertDatabaseHas($name, [$childKey => $childId, $column => null]);
                        } else {
                            $this->fail("Unrecognized delete rule $rule for $name.$column");
                        }
                    }
                } finally {
                    DB::rollBack();
                }
                $count++;
            }
        }
        $this->assertGreaterThanOrEqual(35, $count);
    }
}
