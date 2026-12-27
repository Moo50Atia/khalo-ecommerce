<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve existing data and surface invalid legacy references for review.
        if (DB::table('subscriptions')->whereNotNull('plan_id')
            ->whereNotIn('plan_id', DB::table('plans')->select('id'))->exists()) {
            throw new RuntimeException('Resolve orphaned subscription plan IDs before migrating.');
        }

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->foreign('plan_id')->references('id')->on('plans')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropForeign(['plan_id']);
        });
    }
};
