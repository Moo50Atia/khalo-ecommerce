<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Non-destructively extends inventory_movements.movement_type to include 'restore'
 * so order cancellation/rejection stock restorations match InventoryMovementType::RESTORE.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->enum('movement_type', ['in', 'out', 'adjustment', 'restore'])->change();
        });
    }

    public function down(): void
    {
        if (DB::table('inventory_movements')->where('movement_type', 'restore')->exists()) {
            return;
        }

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->enum('movement_type', ['in', 'out', 'adjustment'])->change();
        });
    }
};
