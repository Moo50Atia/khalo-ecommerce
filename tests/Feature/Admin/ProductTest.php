<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Image;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Vendor $vendor;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);

        $vendorUser = User::factory()->create(['role' => 'vendor']);
        $this->vendor = Vendor::factory()->create(['user_id' => $vendorUser->id]);

        $this->category = Category::factory()->create();
    }

    public function test_admin_can_create_product_with_image()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->createWithContent('product.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/8ioAAAAASUVORK5CYII='));

        $response = $this->actingAsVerifiedStaff($this->admin)
            ->post(route('admin.products.store'), [
                'name' => 'New Product',
                'description' => 'Description goes here',
                'short_description' => 'Short description',
                'price' => 199.99,
                'category_id' => $this->category->id,
                'vendor_id' => $this->vendor->id,
                'is_active' => true,
                'image' => $file,
            ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', ['name' => 'New Product', 'category_id' => $this->category->id]);

        $product = Product::where('name', 'New Product')->first();
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image->url);
        $this->actingAsVerifiedStaff($this->admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('storage/'.$product->image->url);
    }

    public function test_admin_product_list_uses_branded_fallback_for_missing_image_files(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create([
            'name' => 'Product with missing file',
            'category_id' => $this->category->id,
            'vendor_id' => $this->vendor->id,
        ]);
        Image::query()->create([
            'url' => 'products/missing-file.png',
            'type' => 'card',
            'imageable_type' => Product::class,
            'imageable_id' => $product->id,
        ]);

        $this->actingAsVerifiedStaff($this->admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('images/khalo-product-placeholder.svg')
            ->assertDontSee('storage/products/missing-file.png');
    }

    public function test_product_form_includes_required_catalog_fields()
    {
        $response = $this->actingAsVerifiedStaff($this->admin)->get(route('admin.products.create'));

        $response->assertOk()
            ->assertViewIs('admin.products.create')
            ->assertSee('name="category_id"', false)
            ->assertSee('name="short_description"', false)
            ->assertSee($this->category->name)
            ->assertDontSee('name="vendor_id"', false);
    }

    public function test_admin_can_update_product()
    {
        $product = Product::factory()->create(['vendor_id' => $this->vendor->id]);

        $response = $this->actingAsVerifiedStaff($this->admin)
            ->put(route('admin.products.update', $product->id), [
                'name' => 'Updated Name',
                'price' => 250.00,
                'description' => 'New description',
                'short_description' => 'Updated summary',
                'category_id' => $this->category->id,
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Name',
            'price' => 250.00,
        ]);
    }

    public function test_admin_can_archive_product()
    {
        $product = Product::factory()->create(['vendor_id' => $this->vendor->id]);

        $this->actingAsVerifiedStaff($this->admin)->delete(route('admin.products.destroy', $product->id));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);
    }
}
