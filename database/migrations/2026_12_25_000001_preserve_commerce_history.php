<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep historical orders and inventory records when a parent is removed.
     * All columns retain their original nullability, so rollback is safe even
     * after new records have been created.
     */
    public function up(): void
    {
        $this->replaceDeleteRule('orders', 'user_id', 'users', 'restrict');
        $this->replaceDeleteRule('order_items', 'product_id', 'products', 'restrict');
        $this->replaceDeleteRule('order_status_history', 'order_id', 'orders', 'restrict');
        $this->replaceDeleteRule('inventory_movements', 'product_id', 'products', 'restrict');
        $this->replaceDeleteRule('inventory_movements', 'created_by', 'users', 'restrict');
    }

    public function down(): void
    {
        $this->replaceDeleteRule('inventory_movements', 'created_by', 'users', 'cascade');
        $this->replaceDeleteRule('inventory_movements', 'product_id', 'products', 'cascade');
        $this->replaceDeleteRule('order_status_history', 'order_id', 'orders', 'cascade');
        $this->replaceDeleteRule('order_items', 'product_id', 'products', 'cascade');
        $this->replaceDeleteRule('orders', 'user_id', 'users', 'cascade');
    }

    private function replaceDeleteRule(string $table, string $column, string $parent, string $rule): void
    {
        Schema::table($table, function (Blueprint $blueprint) use ($column, $parent, $rule): void {
            $blueprint->dropForeign([$column]);
            $blueprint->foreign($column)->references('id')->on($parent)->onDelete($rule);
        });
    }
};
