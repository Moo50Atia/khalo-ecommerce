<?php

namespace App\Http\Controllers\User;

use App\Actions\Orders\CancelOrderAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderCancellationController extends Controller
{
    public function store(Request $request, int $id, CancelOrderAction $cancelOrder)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $cancelOrder->execute($id, Auth::user(), $validated['reason'] ?? null);

        return redirect()
            ->route('user.order-details', $id)
            ->with('success', __('orders.messages.canceled_by_customer'));
    }
}
