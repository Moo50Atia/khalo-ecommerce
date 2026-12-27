<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InventoryMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateProductRequest;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\ImageUploadService;
use App\Services\SearchFilterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    protected $imageUploadService;

    protected $searchFilterService;

    protected $productRepository;

    public function __construct(
        ImageUploadService $imageUploadService,
        SearchFilterService $searchFilterService,
        ProductRepositoryInterface $productRepository
    ) {
        $this->imageUploadService = $imageUploadService;
        $this->searchFilterService = $searchFilterService;
        $this->productRepository = $productRepository;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        $products = $this->productRepository->getForAdmin($user, [
            'search' => $request->get('search'),
            'category_id' => $request->get('category_id'),
            'is_active' => $request->get('is_active'),
            'min_price' => $request->get('min_price'),
            'max_price' => $request->get('max_price'),
            'sort_by' => $request->get('sort_by'),
            'per_page' => 15,
        ]);

        $statistics = $this->productRepository->getAdminStatistics($user);

        return view('admin.manage-products', compact(
            'products',
            'statistics'
        ));
    }

    public function create()
    {
        if ($this->hasCityRestriction()) {
            return redirect()->route('admin.products.index')
                ->with('error', 'اطلب من مالك المتجر إنشاء المنتج حتى يتم تحديد نطاقه.');
        }

        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(CreateProductRequest $request)
    {
        abort_if($this->hasCityRestriction(), 403, 'اطلب من مالك المتجر إنشاء المنتج حتى يتم تحديد نطاقه.');

        $data = $request->validated();
        $product = DB::transaction(function () use ($request, $data): Product {
            $product = $this->productRepository->create([
                'name' => $data['name'],
                'description' => $data['description'],
                'price' => $data['price'],
                'category_id' => $data['category_id'],
                'is_active' => $request->boolean('is_active'),
                'short_description' => $data['short_description'],
            ]);
            $variant = $product->variants()->create([
                'option_name' => $data['variant_option_name'] ?? 'Version',
                'option_value' => $data['variant_option_value'] ?? 'Standard',
                'sku' => ($data['variant_sku'] ?? null) ?: 'KHALO-'.$product->id.'-'.Str::upper(Str::random(6)),
                'stock' => (int) ($data['variant_stock'] ?? 0),
                'price_modifier' => 0,
                'is_available' => true,
            ]);
            if ((int) $variant->stock > 0) {
                InventoryMovement::query()->create([
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'movement_type' => InventoryMovementType::IN->value,
                    'quantity' => (int) $variant->stock,
                    'previous_stock' => 0,
                    'new_stock' => (int) $variant->stock,
                    'created_by' => (int) Auth::id(),
                    'reference_type' => Product::class,
                    'reference_id' => $product->id,
                    'reason' => 'Initial stock on product creation',
                ]);
            }

            return $product;
        });

        if ($request->hasFile('image')) {
            $this->imageUploadService->uploadSingleImage($request->file('image'), $product, 'card');
        }
        if ($request->hasFile('images')) {
            $this->imageUploadService->uploadMultipleImages($request->file('images'), $product, 'detail');
        }

        return redirect()->route('admin.products.index')->with('success', 'تم إنشاء المنتج بنجاح');
    }

    public function show(Product $product)
    {
        $product->load('variants');

        return view('admin.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(CreateProductRequest $request, Product $product)
    {
        $this->productRepository->update($product->id, [
            'name' => $request->get('name'),
            'description' => $request->get('description'),
            'price' => $request->get('price'),
            'category_id' => $request->get('category_id'),
            'is_active' => $request->boolean('is_active'),
            'short_description' => $request->get('short_description'),
        ]);

        if ($request->hasFile('image')) {
            $this->imageUploadService->updateOrCreateImage($request->file('image'), $product, 'card');
        }
        if ($request->hasFile('images')) {
            $this->imageUploadService->uploadMultipleImages($request->file('images'), $product, 'detail');
        }

        return redirect()->route('admin.products.show', $product)->with('success', 'تم تحديث المنتج بنجاح');
    }

    private function hasCityRestriction(): bool
    {
        $user = Auth::user();

        return $user->role === 'admin' && $user->addresses->pluck('city')->filter()->isNotEmpty();
    }

    public function destroy(Product $product)
    {
        // Keep order lines, variants and inventory history intact.
        $product->update(['is_active' => false]);

        return redirect()->route('admin.products.index')->with('success', 'تمت أرشفة المنتج بنجاح');
    }
}
