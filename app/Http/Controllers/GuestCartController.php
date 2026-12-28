<?php

namespace App\Http\Controllers;

use App\Actions\Cart\AddToCartAction;
use App\Actions\Cart\MergeGuestCartAction;
use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Models\Cart;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class GuestCartController extends Controller
{
    public function index(Request $request): Response
    {
        $sessionItems = $request->session()->get('guest_cart.items', []);
        if ($request->user()?->role === 'user' && $sessionItems === []) {
            return redirect()->route('user.cart')->header('Cache-Control', 'no-store, private');
        }

        abort_if($request->user() && $request->user()->role !== 'user', 403);
        $items = [];
        $totalPiastres = 0;

        foreach ($sessionItems as $variantId => $quantity) {
            $normalizedQuantity = filter_var($quantity, FILTER_VALIDATE_INT);
            $variant = ProductVariant::query()->with(['product.image'])->find((int) $variantId);
            $product = $variant?->product;
            $valid = $variant
                && $product
                && $product->is_active
                && $variant->is_available
                && $normalizedQuantity !== false
                && $normalizedQuantity > 0;
            $unitPiastres = $valid
                ? CalculateOrderTotalsAction::toPiastres($product->price)
                    + CalculateOrderTotalsAction::toPiastres($variant->price_modifier)
                : 0;
            $lineTotal = $valid ? $unitPiastres * (int) $normalizedQuantity : 0;
            if ($unitPiastres < 0 || $unitPiastres > 999_999_999_999) {
                $valid = false;
                $lineTotal = 0;
            }

            $items[] = [
                'variant_id' => (int) $variantId,
                'quantity' => $normalizedQuantity === false ? 0 : (int) $normalizedQuantity,
                'variant' => $variant,
                'product' => $product,
                'valid' => (bool) $valid && $unitPiastres >= 0,
                'unit_price' => CalculateOrderTotalsAction::fromPiastres($unitPiastres),
                'line_total' => CalculateOrderTotalsAction::fromPiastres($lineTotal),
                'stock' => (int) ($variant?->stock ?? 0),
            ];
            $totalPiastres += $lineTotal;
        }

        return response()->view('guest-cart.index', [
            'items' => $items,
            'total' => CalculateOrderTotalsAction::fromPiastres($totalPiastres),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, AddToCartAction $addToCart): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $variant = ProductVariant::query()->with('product')->find((int) $data['variant_id']);
        $this->assertAvailable($variant, (int) $data['quantity']);

        if ($request->user()) {
            abort_unless($request->user()->role === 'user', 403);
            $addToCart->execute((int) $request->user()->id, [
                'product_id' => $variant->product_id,
                'variant_id' => $variant->id,
                'quantity' => (int) $data['quantity'],
            ]);

            return redirect()->route('user.cart')->with('success', 'أُضيف المنتج إلى سلة التسوق.');
        }

        $items = $request->session()->get('guest_cart.items', []);
        $quantity = (int) ($items[$variant->id] ?? 0) + (int) $data['quantity'];
        $this->assertAvailable($variant, $quantity);

        $items[$variant->id] = $quantity;
        $request->session()->put('guest_cart.items', $items);
        $request->session()->put('guest_cart.token', $request->session()->get('guest_cart.token', (string) Str::uuid()));

        return redirect()->route('guest.cart.index')->with('success', 'أُضيف المنتج إلى سلة التسوق.');
    }

    public function update(Request $request, int $variantId): RedirectResponse
    {
        if ($request->user()?->role === 'user' && $request->session()->get('guest_cart.items', []) === []) {
            return redirect()->route('user.cart');
        }

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
        $variant = ProductVariant::query()->with('product')->find($variantId);
        $this->assertAvailable($variant, (int) $data['quantity']);

        $items = $request->session()->get('guest_cart.items', []);
        if (! array_key_exists($variantId, $items)) {
            throw ValidationException::withMessages(['quantity' => 'لم يعد هذا العنصر موجوداً في سلتك.']);
        }
        $items[$variantId] = (int) $data['quantity'];
        $request->session()->put('guest_cart.items', $items);

        return redirect()->route('guest.cart.index')->with('success', 'تم تحديث الكمية.');
    }

    public function destroy(Request $request, int $variantId): RedirectResponse
    {
        if ($request->user()?->role === 'user' && $request->session()->get('guest_cart.items', []) === []) {
            return redirect()->route('user.cart');
        }

        $items = $request->session()->get('guest_cart.items', []);
        unset($items[$variantId]);
        $request->session()->put('guest_cart.items', $items);
        if ($items === []) {
            $request->session()->forget(['guest_cart.items', 'guest_cart.token']);
        }

        return redirect()->route('guest.cart.index')->with('success', 'تم حذف المنتج من السلة.');
    }

    public function merge(Request $request, MergeGuestCartAction $merge): RedirectResponse
    {
        abort_unless($request->user()?->role === 'user', 403);
        try {
            $cart = $this->mergeSession($request, $merge);
        } catch (ValidationException $exception) {
            return redirect()->route('guest.cart.index')->withErrors($exception->errors());
        }

        return redirect()->route('user.cart')->with('success', 'تم دمج سلة الزائر مع سلتك.');
    }

    public function checkout(Request $request, MergeGuestCartAction $merge): RedirectResponse
    {
        if (! $request->user()) {
            return redirect()->guest(route('login'));
        }
        abort_unless($request->user()->role === 'user', 403);

        try {
            $cart = $this->mergeSession($request, $merge);
        } catch (ValidationException $exception) {
            return redirect()->route('guest.cart.index')->withErrors($exception->errors());
        }
        abort_if($cart->items->isEmpty(), 404);

        return redirect()->route('user.checkout', $cart->id);
    }

    private function mergeSession(Request $request, MergeGuestCartAction $merge): Cart
    {
        $items = $request->session()->get('guest_cart.items', []);
        if ($items === []) {
            return Cart::query()->with(['items.product', 'items.variant'])
                ->firstOrCreate(['user_id' => $request->user()->id], ['currency' => 'EGP']);
        }

        $token = $request->session()->get('guest_cart.token') ?? (string) Str::uuid();
        $request->session()->put('guest_cart.token', $token);

        try {
            $cart = $merge->execute(
                (int) $request->user()->id,
                $token,
                $items,
            );
        } catch (ValidationException $exception) {
            throw $exception;
        }

        $request->session()->forget(['guest_cart.items', 'guest_cart.token']);

        return $cart;
    }

    private function assertAvailable(?ProductVariant $variant, int $quantity): void
    {
        $unitPrice = $variant && $variant->product
            ? CalculateOrderTotalsAction::toPiastres($variant->product->price)
                + CalculateOrderTotalsAction::toPiastres($variant->price_modifier)
            : -1;

        if (
            ! $variant ||
            ! $variant->product?->is_active ||
            ! $variant->is_available ||
            $unitPrice < 0 ||
            $unitPrice > 999_999_999_999 ||
            $quantity < 1 ||
            $quantity > 99 ||
            $quantity > (int) $variant->stock
        ) {
            throw ValidationException::withMessages([
                'quantity' => 'هذا الخيار غير متاح أو أن الكمية تتجاوز المخزون الحالي.',
            ]);
        }
    }
}
