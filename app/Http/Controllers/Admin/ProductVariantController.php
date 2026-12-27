<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Inventory\AdjustVariantStockAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductVariantRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductVariantController extends Controller
{
    public function store(ProductVariantRequest $request, Product $product, AdjustVariantStockAction $adjustStock)
    {
        $this->ensureProductAccess($product);
        $data = $request->validated();
        DB::transaction(function () use ($product, $request, $data, $adjustStock): void {
            $sku = trim((string) ($data['sku'] ?? ''));
            if ($sku === '') {
                do {
                    $sku = 'KHALO-'.$product->id.'-'.strtoupper(bin2hex(random_bytes(4)));
                } while (ProductVariant::query()->where('sku', $sku)->exists());
            }
            $variant = $product->variants()->create([
                'option_name' => $data['option_name'],
                'option_value' => $data['option_value'],
                'sku' => $sku,
                'price_modifier' => $data['price_modifier'] ?? 0,
                'stock' => 0,
                'is_available' => $request->boolean('is_available', true),
            ]);
            if ((int) $data['stock'] > 0) {
                $adjustStock->execute((int) $variant->id, (int) $data['stock'], $data['reason'], (int) Auth::id());
            }
        });

        return redirect()->route('admin.products.show', $product)->with('success', 'تمت إضافة المتغير بنجاح.');
    }

    public function update(ProductVariantRequest $request, Product $product, ProductVariant $variant)
    {
        $this->ensureVariantAccess($product, $variant);
        $data = $request->validated();
        $variant->update([
            'option_name' => $data['option_name'],
            'option_value' => $data['option_value'],
            'sku' => trim((string) ($data['sku'] ?? '')) !== '' ? $data['sku'] : $variant->sku,
            'price_modifier' => $data['price_modifier'] ?? 0,
            'is_available' => $request->boolean('is_available'),
        ]);

        return redirect()->route('admin.products.show', $product)->with('success', 'تم تحديث المتغير بنجاح.');
    }

    public function adjustStock(Request $request, Product $product, ProductVariant $variant, AdjustVariantStockAction $adjustStock)
    {
        $this->ensureVariantAccess($product, $variant);
        $data = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0', 'between:-2147483647,2147483647'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $adjustStock->execute((int) $variant->id, (int) $data['delta'], $data['reason'], (int) Auth::id());

        return redirect()->route('admin.products.show', $product)->with('success', 'تم تعديل المخزون وتسجيل الحركة.');
    }

    private function ensureProductAccess(Product $product): void
    {
        abort_unless(Product::query()->forAdmin(Auth::user())->whereKey($product->id)->exists(), 404);
    }

    private function ensureVariantAccess(Product $product, ProductVariant $variant): void
    {
        $this->ensureProductAccess($product);
        abort_unless((int) $variant->product_id === (int) $product->id, 404);
    }
}
