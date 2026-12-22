<?php

namespace App\Http\Controllers\all_pages;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReview;
use App\Repositories\Contracts\CouponRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\View\View;

class IndexController extends Controller
{
    public function index(ProductRepositoryInterface $products, CouponRepositoryInterface $coupons): View
    {
        return view('public.index', [
            'topRatedProducts' => $products->getTopRated(5),
            'describeCoupon' => $coupons->getRecentActive(5),
            'numofproducts' => Product::where('is_active', true)->count(),
            'customerReviews' => ProductReview::where('is_approved', true)
                ->whereHas('product', fn ($query) => $query->where('is_active', true))
                ->with('product')->latest()->take(10)->get(),
        ]);
    }
}
