<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HandleOrdersControler extends Controller
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
        protected UserRepositoryInterface $userRepository,
        protected ProductRepositoryInterface $productRepository,
        protected OrderService $orderService,
    ) {}

    public function Wishlist()
    {
        $wishlists = $this->userRepository->getWishlist(Auth::id());

        return view('user.wishlist', compact('wishlists'));
    }

    public function DeleteWishlist(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']]);
        $this->userRepository->removeFromWishlist(Auth::id(), $data['product_id']);

        return redirect()->route('user.wishlist');
    }

    public function GetCart()
    {
        $order = $this->orderRepository->getPendingOrder(Auth::id());
        if (! $order || $order->items->isEmpty()) {
            return redirect()->route('products.index')->with('NoProduct', 'No product in the cart');
        }

        $total = $order->items->sum(fn ($item) => (float) $item->price * (int) $item->quantity);

        return view('user.cart', compact('order', 'total'));
    }

    public function GetCheckout($id)
    {
        $order = $this->orderRepository->find((int) $id);
        if (! $order) {
            return redirect()->route('user.cart')->with('error', 'Order not found');
        }
        $this->authorize('update', $order);
        abort_unless($order->status === 'pending' && $order->items()->exists(), 404);

        $NumOfProduct = $order->items->sum('quantity');

        return view('user.checkout', compact('order', 'NumOfProduct'));
    }

    public function PostCheckout(CheckoutRequest $request, $orderId)
    {
        DB::transaction(function () use ($request, $orderId) {
            $order = Order::query()->whereKey((int) $orderId)->lockForUpdate()->first();
            if (! $order) {
                abort(404);
            }
            if ($order->user_id === Auth::id() && $order->status !== 'pending') {
                abort(409, 'This order has already been submitted.');
            }
            $this->authorize('update', $order);
            abort_unless($order->status === 'pending', 409, 'This order has already been submitted.');
            $items = $order->items()->with(['product' => fn ($query) => $query->lockForUpdate()])->lockForUpdate()->get();
            abort_if($items->isEmpty(), 422, 'Add at least one item before checkout.');

            $subtotal = 0;
            foreach ($items as $item) {
                $variant = ProductVariant::query()->whereKey($item->variant_id)->lockForUpdate()->first();
                if (! $item->product || ! $item->product->is_active || ! $variant || $variant->product_id !== $item->product_id || $item->quantity < 1 || $item->quantity > $variant->stock) {
                    throw ValidationException::withMessages(['items' => 'A cart item is no longer available in the requested quantity.']);
                }
                $currentPrice = round((float) $item->product->price + (float) $variant->price_modifier, 2);
                if (round((float) $item->price, 2) !== $currentPrice) {
                    throw ValidationException::withMessages(['items' => 'A product price changed. Review your cart before placing the order.']);
                }
                $subtotal += $currentPrice * (int) $item->quantity;

                $previousStock = (int) $variant->stock;
                $variant->stock = $previousStock - (int) $item->quantity;
                $variant->save();
                InventoryMovement::create([
                    'product_id' => $item->product_id,
                    'variant_id' => $variant->id,
                    'movement_type' => 'out',
                    'quantity' => -(int) $item->quantity,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'previous_stock' => $previousStock,
                    'new_stock' => (int) $variant->stock,
                    'created_by' => Auth::id(),
                ]);
            }

            $shipping = [
                'address' => $request->validated('shipping_address'),
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'phone' => $request->validated('phone'),
            ];
            $billing = $request->boolean('same_as_shipping')
                ? $shipping
                : ['address' => $request->validated('billing_address')];
            $order->total_amount = $subtotal;
            $order->grand_total = $this->orderService->calculateGrandTotal($order);
            $order->shipping_address = $shipping;
            $order->billing_address = $billing;
            $order->payment_method = $request->validated('payment_method');
            $order->notes = $request->validated('notes');
            $order->status = 'processing';
            $order->save();
        }, 3);

        return redirect()->route('user.orders')->with('success', 'تم تأكيد الطلب!');
    }

    public function GetOrders()
    {
        $orders = $this->orderRepository->getByUser(Auth::id())->where('status', '!=', 'pending');

        return view('user.orders', compact('orders'));
    }

    public function GetVariants(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']]);
        $product = $this->productRepository->find($data['product_id']);
        abort_unless($product && $product->is_active, 404);
        $product->load('variants');

        return view('user.choes_product_variant', compact('product'));
    }

    public function PostCart(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);
        DB::transaction(function () use ($data) {
            // Serialize creation even when the customer has no pending cart yet.
            User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $product = $this->productRepository->find($data['product_id']);
            $variant = ProductVariant::query()->whereKey($data['variant_id'])
                ->where('product_id', $data['product_id'])->first();
            if (! $product || ! $product->is_active || ! $variant) {
                throw ValidationException::withMessages(['variant_id' => 'Choose an available variant for this product.']);
            }
            $quantity = $data['quantity'] ?? 1;
            if ((int) $variant->stock < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'The selected quantity is not in stock.']);
            }

            $order = Order::where('user_id', Auth::id())->where('status', 'pending')
                ->latest('id')->lockForUpdate()->first()
                ?? $this->orderRepository->createPendingOrder(Auth::id());
            $existing = $order->items()->where('product_id', $product->id)->where('variant_id', $variant->id)->first();
            $newQuantity = $quantity + ($existing?->quantity ?? 0);
            if ($newQuantity > 99 || $newQuantity > $variant->stock) {
                throw ValidationException::withMessages(['quantity' => 'The selected quantity is not in stock.']);
            }
            $price = round((float) $product->price + (float) $variant->price_modifier, 2);
            if ($existing) {
                $existing->update(['quantity' => $newQuantity, 'price' => $price]);
            } else {
                $this->orderRepository->addItem($order->id, [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'vendor_id' => $product->vendor_id,
                    'quantity' => $quantity,
                    'price' => $price,
                ]);
            }
            $this->syncCartTotals($order);

        }, 3);

        return redirect()->route('user.cart')->with('done', 'Your product was added to the cart.');
    }

    public function GetOrderDetails($id)
    {
        $order = $this->orderRepository->find((int) $id);
        if (! $order) {
            return redirect()->route('user.orders')->with('error', 'Order not found');
        }
        $this->authorize('view', $order);
        $order->load('items.product.image', 'items.variant');
        $order_items = $order->items;

        return view('user.order-details', compact('order', 'order_items'));
    }

    public function DestroyItem($id)
    {
        DB::transaction(function () use ($id) {
            $orderId = OrderItem::findOrFail($id)->order_id;
            $order = Order::lockForUpdate()->findOrFail($orderId);
            $this->authorize('update', $order);
            $order->items()->findOrFail($id)->delete();
            $this->syncCartTotals($order);
        }, 3);

        return redirect()->route('user.cart');
    }

    public function UpdateCart(Request $request, $orderId)
    {
        $data = $request->validate(['items' => ['required', 'array'], 'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        DB::transaction(function () use ($data, $orderId) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            $this->authorize('update', $order);
            $items = $order->items()->with(['product', 'variant'])->get()->keyBy('id');
            foreach ($data['items'] as $itemId => $itemData) {
                $item = $items->get($itemId);
                if (! $item?->product?->is_active || ! $item->variant ||
                    $item->variant->product_id !== $item->product_id || $itemData['quantity'] > $item->variant->stock) {
                    throw ValidationException::withMessages(['items' => 'One or more cart items are no longer available.']);
                }
                $item->update([
                    'quantity' => $itemData['quantity'],
                    'price' => round($item->product->price + $item->variant->price_modifier, 2),
                ]);
            }
            $this->syncCartTotals($order);
        }, 3);

        return redirect()->route('user.checkout', $orderId)->with('success', 'Cart updated successfully!');
    }

    private function syncCartTotals(Order $order): void
    {
        $order->load('items');
        $subtotal = $order->items->sum(fn ($item) => (float) $item->price * (int) $item->quantity);
        $order->total_amount = $subtotal;
        $this->orderRepository->update($order->id, [
            'total_amount' => $subtotal,
            'grand_total' => $this->orderService->calculateGrandTotal($order),
        ]);
    }
}
