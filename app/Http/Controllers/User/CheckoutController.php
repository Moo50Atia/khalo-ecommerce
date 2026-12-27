<?php

namespace App\Http\Controllers\User;

use App\Actions\Checkout\SubmitOrderAction;
use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Cart;
use App\Models\Order;
use App\Services\CouponValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function show(int $id, CouponValidationService $coupons)
    {
        $cart = Cart::query()
            ->with(['items.product', 'items.variant', 'coupon'])
            ->find($id);

        if (! $cart) {
            return redirect()->route('user.cart')->with('error', 'سلة التسوق غير موجودة.');
        }

        $this->authorize('update', $cart);
        abort_if($cart->items->isEmpty(), 404);

        foreach ($cart->items as $item) {
            $product = $item->product;
            $variant = $item->variant;
            if (
                ! $product ||
                ! $product->is_active ||
                ! $variant ||
                $variant->product_id !== $product->id ||
                ! $variant->is_available ||
                (int) $item->quantity < 1 ||
                (int) $item->quantity > (int) $variant->stock
            ) {
                return redirect()->route('user.cart')->with('error', __('checkout.cart_item_unavailable'));
            }

            $currentUnitPiastres = CalculateOrderTotalsAction::toPiastres($product->price)
                + CalculateOrderTotalsAction::toPiastres($variant->price_modifier);
            if ((int) $item->unit_price_piastres !== $currentUnitPiastres) {
                return redirect()->route('user.cart')->with('error', __('checkout.price_changed'));
            }
        }

        $NumOfProduct = $cart->items->sum('quantity');
        $subtotalPiastres = $cart->totalPiastres();
        $discountPiastres = 0;
        if ($cart->coupon) {
            try {
                $result = $coupons->validate(
                    $cart->coupon->code,
                    (int) Auth::id(),
                    $subtotalPiastres,
                    $cart->items->pluck('product_id')->map(fn ($productId): int => (int) $productId),
                );
                $discountPiastres = $result['discount_piastres'];
            } catch (ValidationException $exception) {
                return redirect()->route('user.cart')->withErrors($exception->errors());
            }
        }
        $subtotal = CalculateOrderTotalsAction::fromPiastres($subtotalPiastres);
        $discount = CalculateOrderTotalsAction::fromPiastres($discountPiastres);
        $total = CalculateOrderTotalsAction::fromPiastres(max(0, $subtotalPiastres - $discountPiastres));
        $idempotencyKey = (string) Str::uuid();

        return view('user.checkout', [
            'cart' => $cart,
            'order' => $cart,
            'NumOfProduct' => $NumOfProduct,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'idempotencyKey' => $idempotencyKey,
        ]);
    }

    public function store(CheckoutRequest $request, int $id, SubmitOrderAction $submitOrder)
    {
        $cart = Cart::query()->findOrFail($id);
        $this->authorize('update', $cart);
        $requested = trim((string) $request->input('requested_coupon_code', $request->input('coupon_code', '')));
        $applied = (string) ($cart->coupon?->code ?? '');
        $key = $request->validated('idempotency_key');
        $isRetry = $key && Order::query()->where('user_id', Auth::id())->where('idempotency_key', $key)->exists();
        if (! $isRetry && ($request->has('requested_coupon_code') || $requested !== '') && $requested !== $applied) {
            return redirect()->route('user.checkout', $cart->id)->withInput($request->except(['_token']))
                ->withErrors(['coupon_code' => __('checkout.apply_before_submit')]);
        }

        $validated = $request->validated();
        unset($validated['coupon_code'], $validated['requested_coupon_code']);
        $order = $submitOrder->executeFromCart(
            $id,
            (int) Auth::id(),
            $validated,
            $request->boolean('same_as_shipping', true),
        );

        return redirect()
            ->route('user.order-details', $order->id)
            ->with('success', 'تم استلام طلبك بنجاح وهو الآن في انتظار موافقة الإدارة.');
    }

    public function updateCoupon(Request $request, int $id, CouponValidationService $coupons)
    {
        $cart = Cart::query()->with('items')->findOrFail($id);
        $this->authorize('update', $cart);
        $data = $request->validate([
            'coupon_action' => ['required', 'in:apply,remove'],
            'requested_coupon_code' => ['required_if:coupon_action,apply', 'nullable', 'string', 'max:100'],
        ]);
        $input = $request->only(['name', 'email', 'phone', 'governorate', 'city', 'street', 'building_number',
            'floor', 'apartment', 'instructions', 'notes', 'idempotency_key']);

        if ($data['coupon_action'] === 'remove') {
            $cart->update(['coupon_id' => null]);

            return redirect()->route('user.checkout', $cart->id)->withInput($input)
                ->with('success', __('checkout.coupon_removed'));
        }

        try {
            $result = $coupons->validate(
                $data['requested_coupon_code'],
                (int) Auth::id(),
                $cart->totalPiastres(),
                $cart->items->pluck('product_id')->map(fn ($productId): int => (int) $productId),
            );
        } catch (ValidationException $exception) {
            return redirect()->route('user.checkout', $cart->id)
                ->withInput($input + ['requested_coupon_code' => $data['requested_coupon_code']])
                ->withErrors(['coupon_code' => $exception->validator->errors()->first('coupon_code')]);
        }

        $cart->update(['coupon_id' => $result['coupon']->id]);

        return redirect()->route('user.checkout', $cart->id)->withInput($input)
            ->with('success', __('checkout.coupon_applied'));
    }
}
