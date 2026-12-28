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
use Illuminate\Validation\ValidationException;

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
                'subtotal' => 0,
                'discount' => 0,
                'couponError' => null,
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

        $subtotalPiastres = $cart->totalPiastres();
        $discountPiastres = 0;
        $couponError = null;
        if ($cart->coupon) {
            try {
                $result = app(CouponValidationService::class)->validate(
                    $cart->coupon->code,
                    (int) Auth::id(),
                    $subtotalPiastres,
                    $cart->items->pluck('product_id')->map(fn ($id): int => (int) $id),
                );
                $discountPiastres = $result['discount_piastres'];
            } catch (ValidationException $exception) {
                $couponError = $exception->validator->errors()->first('coupon_code');
            }
        }
        $subtotal = CalculateOrderTotalsAction::fromPiastres($subtotalPiastres);
        $discount = CalculateOrderTotalsAction::fromPiastres($discountPiastres);
        $total = CalculateOrderTotalsAction::fromPiastres(max(0, $subtotalPiastres - $discountPiastres));

        return view('user.cart', [
            'cart' => $cart,
            'order' => $cart,
            'total' => $total,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'couponError' => $couponError,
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
            'intent' => ['nullable', 'in:update,checkout'],
        ], [
            'items.required' => 'يرجى إضافة منتج إلى السلة أولاً.',
            'items.array' => 'تعذر قراءة عناصر السلة. يرجى تحديث الصفحة والمحاولة مجدداً.',
            'items.*.quantity.required' => 'يرجى إدخال كمية لكل منتج.',
            'items.*.quantity.integer' => 'يرجى إدخال كمية بعدد صحيح.',
            'items.*.quantity.min' => 'يجب أن تكون الكمية واحداً على الأقل.',
            'items.*.quantity.max' => 'الحد الأقصى للكمية هو 99.',
            'intent.in' => 'تعذر تحديد الإجراء المطلوب. يرجى تحديث الصفحة والمحاولة مجدداً.',
        ]);

        $updateCart->execute($id, $data['items']);

        if (($data['intent'] ?? 'checkout') === 'update') {
            return redirect()->route('user.cart')->with('success', 'تم تحديث السلة بنجاح.');
        }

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
