<?php

namespace App\Http\Controllers\User;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Cart\RemoveCartItemAction;
use App\Actions\Cart\UpdateCartAction;
use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Services\CouponValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function index()
    {
        $cart = Cart::query()
            ->with(['items.product', 'items.variant', 'coupon'])
            ->where('user_id', Auth::id())
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return view('user.cart', [
                'cart' => $cart,
                'order' => null,
                'total' => 0,
                'priceChanges' => [],
            ]);
        }

        $priceChanges = [];
        foreach ($cart->items as $item) {
            if (! $item->product || ! $item->variant) {
                continue;
            }
            $livePiastres = CalculateOrderTotalsAction::toPiastres($item->product->price)
                + CalculateOrderTotalsAction::toPiastres($item->variant->price_modifier);
            if ($livePiastres !== (int) $item->unit_price_piastres) {
                $priceChanges[] = [
                    'product' => $item->product->name,
                    'old' => CalculateOrderTotalsAction::fromPiastres((int) $item->unit_price_piastres),
                    'new' => CalculateOrderTotalsAction::fromPiastres($livePiastres),
                ];
            }
        }

        $total = CalculateOrderTotalsAction::fromPiastres($cart->totalPiastres());

        return view('user.cart', [
            'cart' => $cart,
            'order' => $cart,
            'total' => $total,
            'priceChanges' => $priceChanges,
        ]);
    }

    public function store(Request $request, AddToCartAction $addToCart)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);

        $addToCart->execute((int) Auth::id(), $data);

        return redirect()->route('user.cart')->with('done', 'تمت إضافة المنتج إلى سلة التسوق بنجاح.');
    }

    public function update(Request $request, int $id, UpdateCartAction $updateCart)
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $updateCart->execute($id, $data['items']);

        return redirect()->route('user.checkout', $id)->with('success', 'تم تحديث السلة بنجاح.');
    }

    public function destroy(int $id, RemoveCartItemAction $removeCartItem)
    {
        $removeCartItem->execute($id);

        return redirect()->route('user.cart')->with('success', 'تم حذف العنصر من السلة.');
    }

    public function applyCoupon(Request $request, CouponValidationService $coupons)
    {
        $data = $request->validate([
            'coupon_code' => ['required', 'string', 'max:100'],
        ]);

        $cart = Cart::query()->with('items')->where('user_id', Auth::id())->firstOrFail();
        $productIds = $cart->items->pluck('product_id')->map(fn ($id) => (int) $id);
        $result = $coupons->validate($data['coupon_code'], (int) Auth::id(), $cart->totalPiastres(), $productIds);

        $cart->update(['coupon_id' => $result['coupon']->id]);

        return redirect()->route('user.cart')->with('success', 'تم تطبيق الكوبون بنجاح.');
    }

    public function removeCoupon()
    {
        Cart::query()->where('user_id', Auth::id())->update(['coupon_id' => null]);

        return redirect()->route('user.cart')->with('success', 'تم إزالة الكوبون.');
    }
}
