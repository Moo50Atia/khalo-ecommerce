<?php

namespace App\Actions\Cart;

use App\Actions\Pricing\CalculateOrderTotalsAction;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddToCartAction
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
        protected ProductRepositoryInterface $productRepository,
        protected SyncCartTotalsAction $syncCartTotals,
    ) {}

    /**
     * @param  array{product_id: int, variant_id: int, quantity?: int}  $data
     */
    public function execute(int $userId, array $data): Order
    {
        return DB::transaction(function () use ($userId, $data): Order {
            // Serialize creation even when the customer has no pending cart yet.
            User::whereKey($userId)->lockForUpdate()->firstOrFail();

            $product = $this->productRepository->find((int) $data['product_id']);
            $variant = ProductVariant::query()
                ->whereKey((int) $data['variant_id'])
                ->where('product_id', (int) $data['product_id'])
                ->first();

            if (! $product || ! $product->is_active || ! $variant) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Choose an available variant for this product.',
                ]);
            }

            $quantity = (int) ($data['quantity'] ?? 1);
            if ((int) $variant->stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'The selected quantity is not in stock.',
                ]);
            }

            $order = Order::where('user_id', $userId)
                ->where('status', 'pending')
                ->latest('id')
                ->lockForUpdate()
                ->first()
                ?? $this->orderRepository->createPendingOrder($userId);

            $existing = $order->items()
                ->where('product_id', $product->id)
                ->where('variant_id', $variant->id)
                ->first();

            $newQuantity = $quantity + (int) ($existing?->quantity ?? 0);
            if ($newQuantity > 99 || $newQuantity > (int) $variant->stock) {
                throw ValidationException::withMessages([
                    'quantity' => 'The selected quantity is not in stock.',
                ]);
            }

            $unitPiastres = CalculateOrderTotalsAction::toPiastres($product->price)
                + CalculateOrderTotalsAction::toPiastres($variant->price_modifier);
            $price = CalculateOrderTotalsAction::fromPiastres($unitPiastres);

            if ($existing) {
                $existing->update([
                    'quantity' => $newQuantity,
                    'price' => $price,
                ]);
            } else {
                $this->orderRepository->addItem($order->id, [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'vendor_id' => $product->vendor_id,
                    'quantity' => $quantity,
                    'price' => $price,
                ]);
            }

            $this->syncCartTotals->execute($order);

            return $order->fresh();
        }, 3);
    }
}
