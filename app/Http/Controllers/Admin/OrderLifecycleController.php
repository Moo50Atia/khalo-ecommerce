<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\AdvanceOrderStatusAction;
use App\Actions\Orders\ApproveOrderAction;
use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\RejectOrderAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderLifecycleController extends Controller
{
    public function approve(Request $request, int $id, ApproveOrderAction $approveOrder)
    {
        Order::query()->forAdmin(Auth::user())->findOrFail($id);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $approveOrder->execute($id, (int) Auth::id(), $validated['notes'] ?? null);

        return redirect()->route('admin.orders.show', $id)->with('success', 'تمت الموافقة على الطلب وبدأ تجهيزه.');
    }

    public function reject(Request $request, int $id, RejectOrderAction $rejectOrder)
    {
        Order::query()->forAdmin(Auth::user())->findOrFail($id);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $rejectOrder->execute($id, (int) Auth::id(), $validated['reason']);

        return redirect()->route('admin.orders.show', $id)->with('success', 'تم رفض الطلب وإعادة الكمية إلى المخزون.');
    }

    public function cancel(Request $request, int $id, CancelOrderAction $cancelOrder)
    {
        Order::query()->forAdmin(Auth::user())->findOrFail($id);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $cancelOrder->execute($id, Auth::user(), $validated['reason'] ?? null);

        return redirect()->route('admin.orders.show', $id)->with('success', 'تم إلغاء الطلب وإعادة الكمية إلى المخزون.');
    }

    public function advance(Request $request, int $id, AdvanceOrderStatusAction $advanceStatus)
    {
        Order::query()->forAdmin(Auth::user())->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:ready_for_delivery,shipped,delivered'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $advanceStatus->execute(
            $id,
            OrderStatus::from($validated['status']),
            (int) Auth::id(),
            $validated['notes'] ?? null,
        );

        return redirect()->route('admin.orders.show', $id)->with('success', 'تم تحديث حالة الطلب بنجاح.');
    }
}
