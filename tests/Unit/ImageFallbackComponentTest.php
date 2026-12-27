<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageFallbackComponentTest extends TestCase
{
    public function test_missing_storage_path_renders_branded_fallback_without_requesting_missing_file(): void
    {
        Storage::fake('public');

        $html = Blade::render('<x-image-fallback src="products/missing.jpg" alt="A product" />');

        $this->assertStringContainsString('/images/khalo-product-placeholder.svg', $html);
        $this->assertStringNotContainsString('/storage/products/missing.jpg', $html);
    }

    public function test_existing_storage_path_is_rendered_and_keeps_broken_image_fallback(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/present.jpg', 'fixture');

        $html = Blade::render('<x-image-fallback src="products/present.jpg" alt="A product" />');

        $this->assertStringContainsString('/storage/products/present.jpg', $html);
        $this->assertStringContainsString('onerror=', $html);
        $this->assertStringContainsString('/images/khalo-product-placeholder.svg', $html);
    }

    public function test_missing_avatar_path_uses_avatar_specific_fallback(): void
    {
        Storage::fake('public');

        $html = Blade::render('<x-image-fallback src="avatars/missing.jpg" alt="Customer" kind="avatar" />');

        $this->assertStringContainsString('/images/khalo-avatar-placeholder.svg', $html);
        $this->assertStringNotContainsString('/storage/avatars/missing.jpg', $html);
    }

    public function test_invalid_storage_paths_use_fallback(): void
    {
        Storage::fake('public');

        foreach (['../private.jpg', 'products/%2e%2e/private.jpg', 'products\\private.jpg'] as $path) {
            $html = Blade::render('<x-image-fallback :src="$path" />', compact('path'));
            $this->assertStringContainsString('/images/khalo-product-placeholder.svg', $html);
        }
    }
}
