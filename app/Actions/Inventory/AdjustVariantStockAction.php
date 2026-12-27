<?php

namespace App\Actions\Inventory;

use App\Enums\InventoryMovementType;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdjustVariantStockAction
{
    public function execute(int $variantId, int $delta, string $reason, int $actorId): ProductVariant
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'reason' => __('admin.inventory.adjustment_reason_required'),
            ]);
        }

        return DB::transaction(function () use ($variantId, $delta, $trimmedReason, $actorId): ProductVariant {
            $variant = ProductVariant::query()->whereKey($variantId)->lockForUpdate()->firstOrFail();

            $previousStock = (int) $variant->stock;
            $newStock = $previousStock + $delta;

            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => __('checkout.validation.insufficient_stock'),
                ]);
            }
            if ($newStock > 2_147_483_647) {
                throw ValidationException::withMessages([
                    'quantity' => __('admin.inventory.adjustment_quantity_out_of_range'),
                ]);
            }

            $variant->stock = $newStock;
            $variant->save();

            InventoryMovement::create([
                'product_id' => $variant->product_id,
                'variant_id' => $variant->id,
                'movement_type' => $delta >= 0 ? InventoryMovementType::IN->value : InventoryMovementType::ADJUSTMENT->value,
                'quantity' => $delta,
                'reference_type' => ProductVariant::class,
                'reference_id' => $variant->id,
                'previous_stock' => $previousStock,
                'new_stock' => $newStock,
                'created_by' => $actorId,
                'reason' => $trimmedReason,
            ]);

            return $variant;
        }, 3);
    }
}
