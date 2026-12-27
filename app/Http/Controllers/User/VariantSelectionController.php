<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Http\Request;

class VariantSelectionController extends Controller
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function show(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $product = $this->productRepository->find($data['product_id']);
        abort_unless($product && $product->is_active, 404);
        $product->load('variants');

        return view('user.choes_product_variant', compact('product'));
    }
}
