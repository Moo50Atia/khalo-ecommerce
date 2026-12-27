<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller
{
    public function index()
    {
        $movements = InventoryMovement::with(['product', 'variant', 'createdByUser'])
            ->whereHas('product', fn ($query) => $query->forAdmin(Auth::user()))
            ->latest()
            ->paginate(15);

        return view('admin.inventory.index', compact('movements'));
    }

    public function show(Product $product)
    {
        abort_unless(Product::query()->forAdmin(Auth::user())->whereKey($product->id)->exists(), 404);
        $movements = $product->inventoryMovements()->with('variant')->latest()->get();

        return view('admin.inventory.show', compact('product', 'movements'));
    }
}
