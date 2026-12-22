<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;

class OrderObserver
{
    public function created(Order $order): void
    {
        DashboardService::clearCache();

        if ($order->skipObserverHistory) {
            return;
        }

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => $order->lifecycle_status ?? $order->status ?? 'pending',
            'changed_by' => Auth::id(),
            'notes' => 'Order created',
        ]);
    }

    public function updated(Order $order): void
    {
        DashboardService::clearCache();

        if ($order->skipObserverHistory) {
            return;
        }

        if ($order->isDirty('lifecycle_status') && $order->lifecycle_status !== null) {
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $order->getOriginal('lifecycle_status') ?? $order->getOriginal('status'),
                'to_status' => $order->lifecycle_status,
                'changed_by' => Auth::id(),
                'notes' => null,
            ]);

            return;
        }

        if ($order->isDirty('status')) {
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $order->getOriginal('status'),
                'to_status' => $order->status,
                'changed_by' => Auth::id(),
                'notes' => null,
            ]);
        }
    }

    public function deleted(Order $order): void
    {
        DashboardService::clearCache();
    }
}
