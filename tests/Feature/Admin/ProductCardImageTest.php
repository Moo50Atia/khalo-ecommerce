<?php

namespace Tests\Feature\Admin;

use App\Models\Image;
use App\Models\Product;
use App\Services\ImageUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ProductCardImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_latest_card_is_selected_for_lazy_and_eager_loading(): void
    {
        $product = Product::factory()->create();
        $this->image($product, 'products/old.png', 'card');
        $latest = $this->image($product, 'products/latest.png', 'card');
        $this->image($product, 'product/gallery.png', 'detail');

        $this->assertTrue($product->fresh()->image->is($latest));
        $this->assertTrue(Product::with('image')->findOrFail($product->id)->image->is($latest));
    }

    public function test_replacement_removes_only_card_records_and_unshared_files(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        Storage::disk('public')->put('products/old.png', 'old');
        Storage::disk('public')->put('products/shared.png', 'shared');
        $this->image($product, 'products/old.png', 'card');
        $this->image($product, 'products/shared.png', 'card');
        $gallery = $this->image($product, 'products/shared.png', 'detail');
        $product->load('image', 'images');
        Cache::put('dashboard:stats', 'cached');

        $replacement = app(ImageUploadService::class)->updateOrCreateImage(
            UploadedFile::fake()->createWithContent('new.png', 'new'), $product, 'card'
        );

        $this->assertSame($replacement->id, $product->image->id);
        $this->assertSame(1, Image::where('imageable_type', Product::class)->where('imageable_id', $product->id)->where('type', 'card')->count());
        $this->assertDatabaseHas('images', ['id' => $gallery->id]);
        Storage::disk('public')->assertExists($replacement->url);
        Storage::disk('public')->assertMissing('products/old.png');
        Storage::disk('public')->assertExists('products/shared.png');
        $this->assertNull(Cache::get('dashboard:stats'));
    }

    public function test_failed_record_creation_keeps_the_current_card_and_removes_the_new_file(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        Storage::disk('public')->put('products/old.png', 'old');
        $old = $this->image($product, 'products/old.png', 'card');
        Image::creating(static function () {
            throw new RuntimeException('Simulated image record failure');
        });

        try {
            app(ImageUploadService::class)->updateOrCreateImage(
                UploadedFile::fake()->createWithContent('new.png', 'new'), $product, 'card'
            );
            $this->fail('Expected image creation to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated image record failure', $exception->getMessage());
        }

        $this->assertSame($old->id, $product->fresh()->image->id);
        $this->assertSame(['products/old.png'], Storage::disk('public')->allFiles());
    }

    private function image(Product $product, string $url, string $type): Image
    {
        return Image::query()->create([
            'url' => $url,
            'type' => $type,
            'imageable_type' => $product->getMorphClass(),
            'imageable_id' => $product->id,
        ]);
    }
}
