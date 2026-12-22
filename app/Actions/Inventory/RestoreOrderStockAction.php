<?php

namespace App\Actions\Inventory;

use App\Enums\InventoryMovementType;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Validation\ValidationException;

/**
 * Restores stock for a canceled or rejected order exactly once (TC-14).
 * Must be called inside an active database transaction while holding a lock on $order.
 */
class RestoreOrderStockAction
{
    public function execute(Order $order, int $actorId, string $reason): bool
    {
        // Safety guard: never restore stock that was never deducted or was already restored.
        if ($order->stock_deducted_at === null || $order->stock_restored_at !== null) {
            return false;
        }

        // Deterministic ordering by variant_id prevents deadlocks across concurrent transactions.
        $items = $order->items()->orderBy('variant_id')->get();

        foreach ($items as $item) {
            if (! $item->variant_id) {
                continue;
            }

            $variant = ProductVariant::query()->whereKey($item->variant_id)->lockForUpdate()->first();
            if (! $variant) {
                continue;
            }

            $previousStock = (int) $variant->stock;
            $quantity = (int) $item->quantity;
            if ($quantity < 1) {
                continue;
            }

            $variant->stock = $previousStock + $quantity;
            $variant->save();

            InventoryMovement::create([
                'product_id' => $item->product_id,
                'variant_id' => $variant->id,
                'movement_type' => InventoryMovementType::RESTORE->value,
                'quantity' => $quantity,
                'reference_type' => Order::class,
                'reference_id' => $order->id,
                'previous_stock' => $previousStock,
                'new_stock' => (int) $variant->stock,
                'created_by' => $actorId,
                'reason' => $reason,
            ]);
        }

        $order->forceFill(['stock_restored_at' => now()])->save();

        return true;
    }

    /**
     * Atomically deducts stock for every line item while holding deterministic locks.
     */
    public function deductForOrder(Order $order, int $actorId): void
    {
        if ($order->stock_deducted_at !== null) {
            return;
        }

        $items = $order->items()->with('product')->orderBy('variant_id')->get();

        foreach ($items as $item) {
            $variant = ProductVariant::query()->whereKey($item->variant_id)->lockForUpdate()->first();
            if (
                ! $item->product ||
                ! $item->product->is_active ||
                ! $variant ||
                $variant->product_id !== $item->product_id ||
                $variant->is_available === false ||
                (int) $item->quantity < 1 ||
                (int) $item->quantity > (int) $variant->stock
            ) {
                throw ValidationException::withMessages([
                    'items' => __('checkout.validation.insufficient_stock'),
                ]);
            }

            $previousStock = (int) $variant->stock;
            $quantity = (int) $item->quantity;
            $variant->stock = $previousStock - $quantity;
            $variant->save();

            InventoryMovement::create([
                'product_id' => $item->product_id,
                'variant_id' => $variant->id,
                'movement_type' => InventoryMovementType::OUT->value,
                'quantity' => -$quantity,
                'reference_type' => Order::class,
                'reference_id' => $order->id,
                'previous_stock' => $previousStock,
                'new_stock' => (int) $variant->stock,
                'created_by' => $actorId,
                'reason' => 'Order submitted',
            ]);
        }

        $order->forceFill(['stock_deducted_at' => now()])->save();
    }
}
