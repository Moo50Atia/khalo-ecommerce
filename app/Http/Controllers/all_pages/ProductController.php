<?php

namespace App\Http\Controllers\all_pages;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductReviewRequest;
use App\Models\Product;
use App\Models\Wishlist;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\ReviewManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    protected $reviewManagementService;

    protected $productRepository;

    public function __construct(
        ReviewManagementService $reviewManagementService,
        ProductRepositoryInterface $productRepository
    ) {

        $this->reviewManagementService = $reviewManagementService;
        $this->productRepository = $productRepository;
    }

    public function index(): View
    {
        $products = $this->productRepository->getForPublic(['per_page' => 10]);

        return view('public.products.index', compact('products'));
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);
        $product->load(['image', 'variants', 'productReviews.user']);
        $totalStock = $product->variants
            ->where('is_available', true)
            ->sum('stock');

        return view('public.products.show', compact('product', 'totalStock'));
    }

    public function addToWishlist(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);
        // Check if product already exists in user's wishlist
        $existingWishlist = Wishlist::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->first();

        // If product is not in wishlist, add it
        if (! $existingWishlist) {
            Wishlist::create([
                'user_id' => Auth::id(),
                'product_id' => $product->id,
            ]);

            return back()->with('success', 'تمت إضافة المنتج إلى المفضلة');
        }

        // If product is already in wishlist, return with message
        return back()->with('info', 'المنتج موجود بالفعل في المفضلة');
    }

    public function search(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:255', 'max_price' => 'nullable|numeric|min:0']);
        $filters = [
            'search' => $request->input('search'),
            'max_price' => $request->input('max_price'),
            'per_page' => 10,
        ];

        $products = $this->productRepository->getForPublic($filters);

        return view('public.products.index', compact('products'));
    }

    public function storeReview(ProductReviewRequest $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);
        abort_if($product->vendor?->user_id === $request->user()->id, 403);
        $result = $this->reviewManagementService->createProductReview($request, $product);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        } else {
            return back()->with('error', $result['message']);
        }
    }
}
