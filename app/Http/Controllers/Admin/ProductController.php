<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\ImageUploadService;
use App\Services\SearchFilterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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
        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(CreateProductRequest $request)
    {
        $product = $this->productRepository->create([
            'name' => $request->get('name'),
            'description' => $request->get('description'),
            'price' => $request->get('price'),
            'category_id' => $request->get('category_id'),
            'is_active' => $request->boolean('is_active'),
            'short_description' => $request->get('short_description'),
        ]);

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

    public function destroy(Product $product)
    {
        if ($product->images) {
            foreach ($product->images as $image) {
                if (Storage::disk('public')->exists($image->url)) {
                    Storage::disk('public')->delete($image->url);
                }
                $image->delete();
            }
        }

        $this->productRepository->delete($product->id);

        return redirect()->route('admin.products.index')->with('success', 'تم حذف المنتج بنجاح');
    }
}
