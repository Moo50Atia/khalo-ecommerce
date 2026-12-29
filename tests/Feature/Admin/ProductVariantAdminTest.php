<?php

namespace Tests\Feature\Admin;

use App\Enums\InventoryMovementType;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductVariantAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_creation_creates_a_sellable_default_variant(): void
    {
        $owner = User::factory()->create(['role' => 'superadmin', 'mfa_enabled' => true]);
        $category = Category::factory()->create();

        $this->actingAsVerifiedStaff($owner)->post(route('admin.products.store'), [
            'name' => 'Variant Ready Product',
            'description' => 'Product description',
            'short_description' => 'Product summary',
            'price' => 100,
            'category_id' => $category->id,
            'variant_option_name' => 'Size',
            'variant_option_value' => 'Medium',
            'variant_stock' => 6,
            'is_active' => '1',
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('name', 'Variant Ready Product')->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $this->assertMatchesRegularExpression('/^SKU-'.$product->id.'-[A-Z0-9]{6}$/', $variant->sku);
        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'option_name' => 'Size',
            'option_value' => 'Medium',
            'sku' => $variant->sku,
            'stock' => 6,
            'is_available' => true,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'variant_id' => $product->variants()->firstOrFail()->id,
            'movement_type' => InventoryMovementType::IN->value,
            'quantity' => 6,
            'previous_stock' => 0,
            'new_stock' => 6,
            'created_by' => $owner->id,
            'reason' => 'رصيد افتتاحي عند إنشاء المنتج',
        ]);
    }

    public function test_admin_can_create_update_and_audit_variant_stock_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'mfa_enabled' => true]);
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 4]);
        $this->actingAsVerifiedStaff($admin);

        $this->from(route('admin.products.show', $product))->post(route('admin.products.variants.store', $product), [
            'option_name' => 'Size', 'option_value' => 'No reason', 'stock' => 3,
        ])->assertSessionHasErrors('reason');
        $this->assertDatabaseMissing('product_variants', ['product_id' => $product->id, 'option_value' => 'No reason']);

        $this->post(route('admin.products.variants.store', $product), [
            'option_name' => 'Size', 'option_value' => 'Large', 'sku' => '',
            'price_modifier' => 10, 'stock' => 3, 'reason' => 'Opening batch', 'is_available' => '1',
        ])->assertRedirect(route('admin.products.show', $product));
        $created = $product->variants()->where('option_value', 'Large')->firstOrFail();
        $this->assertMatchesRegularExpression('/^SKU-'.$product->id.'-[A-F0-9]{8}$/', $created->sku);

        $this->put(route('admin.products.variants.update', [$product, $created]), [
            'option_name' => 'Size', 'option_value' => 'XL', 'sku' => '',
            'price_modifier' => 15, 'is_available' => '1',
        ])->assertRedirect(route('admin.products.show', $product));
        $this->assertDatabaseHas('product_variants', ['id' => $created->id, 'option_value' => 'Xl', 'stock' => 3]);
        $this->assertSame($created->sku, $created->fresh()->sku);
        $this->assertDatabaseHas('inventory_movements', [
            'variant_id' => $created->id,
            'movement_type' => InventoryMovementType::IN->value,
            'quantity' => 3,
            'reason' => 'Opening batch',
        ]);
        $this->from(route('admin.products.show', $product))->put(route('admin.products.variants.update', [$product, $created]), [
            'option_name' => 'Size', 'option_value' => 'Large', 'sku' => '',
            'price_modifier' => 15, 'stock' => 99,
        ])->assertSessionHasErrors('stock');
        $this->assertSame(3, $created->fresh()->stock);

        $this->patch(route('admin.products.variants.stock', [$product, $created]), [
            'delta' => 4, 'reason' => 'Received shipment',
        ])->assertRedirect(route('admin.products.show', $product));
        $this->assertSame(7, $created->fresh()->stock);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'variant_id' => $created->id,
            'movement_type' => InventoryMovementType::IN->value,
            'quantity' => 4,
            'previous_stock' => 3,
            'new_stock' => 7,
            'created_by' => $admin->id,
            'reason' => 'Received shipment',
        ]);

        $this->patch(route('admin.products.variants.stock', [$product, $created]), [
            'delta' => -2, 'reason' => 'Damaged units',
        ])->assertRedirect(route('admin.products.show', $product));
        $this->assertSame(5, $created->fresh()->stock);
        $this->assertDatabaseHas('inventory_movements', [
            'variant_id' => $created->id,
            'movement_type' => InventoryMovementType::ADJUSTMENT->value,
            'quantity' => -2,
            'reason' => 'Damaged units',
        ]);

        $this->from(route('admin.products.show', $product))
            ->patch(route('admin.products.variants.stock', [$product, $created]), [
                'delta' => -99, 'reason' => 'Invalid overdraw',
            ])->assertSessionHasErrors('quantity');
        $this->assertSame(5, $created->fresh()->stock);
        $this->assertSame(3, InventoryMovement::query()->where('variant_id', $created->id)->count());
    }

    public function test_variant_prices_and_product_price_changes_cannot_create_negative_or_overflowing_totals(): void
    {
        $owner = User::factory()->create(['role' => 'superadmin', 'mfa_enabled' => true]);
        $product = Product::factory()->create(['price' => 10]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price_modifier' => -4,
        ]);
        $this->actingAsVerifiedStaff($owner);

        $this->from(route('admin.products.show', $product))
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'description' => $product->description,
                'short_description' => $product->short_description,
                'price' => 3.99,
                'category_id' => $product->category_id,
                'is_active' => '1',
            ])->assertSessionHasErrors('price');
        $this->assertSame(10.0, (float) $product->fresh()->price);

        $this->from(route('admin.products.show', $product))
            ->post(route('admin.products.variants.store', $product), [
                'option_name' => 'Size',
                'option_value' => 'Too cheap',
                'price_modifier' => -10.01,
                'stock' => 0,
                'reason' => 'Opening stock',
            ])->assertSessionHasErrors('price_modifier');

        $this->from(route('admin.products.show', $product))
            ->post(route('admin.products.variants.store', $product), [
                'option_name' => 'Size',
                'option_value' => 'Too expensive',
                'price_modifier' => 100_000_000,
                'stock' => 0,
                'reason' => 'Opening stock',
            ])->assertSessionHasErrors('price_modifier');

        $this->assertSame(1, $product->variants()->count());
        $this->assertSame(-4.0, (float) $variant->fresh()->price_modifier);
    }

    public function test_variant_routes_require_verified_mfa_and_bind_child_to_parent_and_city(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'mfa_enabled' => true]);
        $owner = User::factory()->create(['role' => 'superadmin', 'mfa_enabled' => true]);
        $customer = User::factory()->create();
        UserAddress::factory()->create(['user_id' => $admin->id, 'city' => 'Cairo']);
        UserAddress::factory()->create(['user_id' => $customer->id, 'city' => 'Alexandria']);
        $localProduct = Product::factory()->create(['vendor_id' => $admin->vendor()->create(['store_name' => 'Admin Store', 'slug' => 'admin-store'])->id]);
        $localVariant = ProductVariant::factory()->create(['product_id' => $localProduct->id, 'stock' => 1]);
        $remoteVendor = $customer->vendor()->create(['store_name' => 'Remote Store', 'slug' => 'remote-store']);
        $remoteProduct = Product::factory()->create(['vendor_id' => $remoteVendor->id]);
        $remoteVariant = ProductVariant::factory()->create(['product_id' => $remoteProduct->id, 'stock' => 1]);
        $otherProduct = Product::factory()->create();

        $this->actingAs($owner)->post(route('admin.products.variants.store', $otherProduct), [
            'option_name' => 'Size', 'option_value' => 'Small', 'stock' => 2,
        ])->assertRedirect(route('admin.mfa.challenge'));

        $this->actingAsVerifiedStaff($admin);
        $this->patch(route('admin.products.variants.stock', [$remoteProduct, $remoteVariant]), [
            'delta' => 1, 'reason' => 'Out of city',
        ])->assertNotFound();
        $this->patch(route('admin.products.variants.stock', [$localProduct, $remoteVariant]), [
            'delta' => 1, 'reason' => 'Wrong parent',
        ])->assertNotFound();
        $this->assertSame(1, $remoteVariant->fresh()->stock);

        $this->actingAsVerifiedStaff($owner)->get(route('admin.products.show', $localProduct))
            ->assertOk()->assertSee(route('admin.products.variants.stock', [$localProduct, $localVariant]), false);
    }
}
