<?php

namespace Tests\Feature\Localization;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ArabicReleasePolishTest extends TestCase
{
    public function test_sample_and_fallback_locales_default_to_arabic(): void
    {
        $environment = file_get_contents(base_path('.env.example'));
        $application = file_get_contents(base_path('config/app.php'));

        $this->assertStringContainsString('APP_LOCALE=ar', $environment);
        $this->assertStringContainsString('APP_FALLBACK_LOCALE=ar', $environment);
        $this->assertStringContainsString("env('APP_LOCALE', 'ar')", $application);
        $this->assertStringContainsString("env('APP_FALLBACK_LOCALE', 'ar')", $application);
    }

    public function test_arabic_pagination_labels_and_summary_are_available(): void
    {
        app()->setLocale('ar');

        $this->assertSame('السابق', __('pagination.previous'));
        $this->assertSame('التالي', __('pagination.next'));
        $this->assertSame('التنقل بين الصفحات', __('Pagination Navigation'));
        $this->assertSame('عرض', __('Showing'));
        $this->assertSame('إلى', __('to'));
        $this->assertSame('من أصل', __('of'));
        $this->assertSame('نتيجة', __('results'));

        $paginator = new LengthAwarePaginator(range(11, 20), 23, 10, 2);
        $html = $paginator->links()->render();

        $this->assertStringContainsString('عرض', $html);
        $this->assertStringContainsString('إلى', $html);
        $this->assertStringContainsString('من أصل', $html);
        $this->assertStringContainsString('نتيجة', $html);
        $this->assertStringContainsString('<bdi dir="ltr" class="font-medium">11</bdi>', $html);
        $this->assertStringContainsString('<bdi dir="ltr" class="font-medium">20</bdi>', $html);
        $this->assertStringContainsString('<bdi dir="ltr" class="font-medium">23</bdi>', $html);
    }

    public function test_every_admin_screen_has_a_descriptive_document_title(): void
    {
        $adminViews = collect(File::allFiles(resource_path('views/admin')))
            ->map(fn ($file) => $file->getPathname());

        $this->assertNotEmpty($adminViews);

        foreach ($adminViews as $path) {
            $source = file_get_contents($path);
            if (str_contains($source, "@extends('layouts.app')")) {
                $this->assertStringContainsString("@section('title'", $source, $path);
            } elseif (str_contains($source, '<html')) {
                $this->assertStringContainsString('<title>', $source, $path);
            }
        }
    }

    public function test_product_and_active_blog_admin_forms_have_descriptive_titles_and_arabic_labels(): void
    {
        $product = file_get_contents(resource_path('views/public/products/show.blade.php'));
        $blogCreate = file_get_contents(resource_path('views/public/blogs/create.blade.php'));
        $blogEdit = file_get_contents(resource_path('views/public/blogs/edit.blade.php'));

        $this->assertStringContainsString('@section(\'title\', $product->name)', $product);
        $this->assertStringContainsString("@section('title', __('admin.titles.blog_create'))", $blogCreate);
        $this->assertStringContainsString("@section('title', __('admin.titles.blog_edit'))", $blogEdit);
        $this->assertStringContainsString('عنوان المقال', $blogEdit);
        $this->assertStringContainsString('الوصف المختصر', $blogEdit);
        $this->assertStringContainsString('محتوى المقال', $blogEdit);
        $this->assertStringNotContainsString('Created successfully', file_get_contents(app_path('Http/Controllers/all_pages/BlogController.php')));
        $this->assertStringNotContainsString('Updated successfully', file_get_contents(app_path('Http/Controllers/all_pages/BlogController.php')));
        $this->assertStringNotContainsString('Deleted successfully', file_get_contents(app_path('Http/Controllers/all_pages/BlogController.php')));
    }

    public function test_admin_order_and_mfa_timestamps_are_consistent_and_isolated(): void
    {
        $orderList = file_get_contents(resource_path('views/admin/manage-orders.blade.php'));
        $orderDetails = file_get_contents(resource_path('views/admin/orders/show.blade.php'));
        $mfaSetup = file_get_contents(resource_path('views/admin/mfa/setup.blade.php'));

        $this->assertStringContainsString("format('d/m/Y H:i')", $orderList);
        $this->assertStringContainsString("format('d/m/Y H:i')", $orderDetails);
        $this->assertStringContainsString('<bdi dir="ltr">{{ $user->mfa_confirmed_at?->format(\'d/m/Y H:i\') }}</bdi>', $mfaSetup);
    }

    public function test_revenue_card_uses_a_neutral_chart_icon(): void
    {
        $dashboard = file_get_contents(resource_path('views/admin/dashboard.blade.php'));

        $this->assertStringContainsString('d="M4 19V5m0 14h16M8 15v-3m4 3V8m4 7V5m4 10v-5"', $dashboard);
        $this->assertStringNotContainsString('M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2', $dashboard);
    }
}
