<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderRequest;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Services\SearchFilterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    protected $searchFilterService;

    protected $orderRepository;

    public function __construct(
        SearchFilterService $searchFilterService,
        OrderRepositoryInterface $orderRepository
    ) {
        $this->searchFilterService = $searchFilterService;
        $this->orderRepository = $orderRepository;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        $orders = $this->orderRepository->getForAdmin($user, [
            'search' => $request->get('search'),
            'status' => $request->get('status'),
            'payment_status' => $request->get('payment_status'),
            'payment_method' => $request->get('payment_method'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
            'min_amount' => $request->get('min_amount'),
            'max_amount' => $request->get('max_amount'),
            'per_page' => 15,
        ]);

        $statistics = $this->orderRepository->getAdminStatistics($user);

        $statuses = collect(OrderStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()]);
        $paymentMethods = $this->orderRepository->getPaymentMethodsForAdmin($user);
        $paymentStatuses = ['unpaid' => 'غير مدفوع', 'paid' => 'مدفوع', 'failed' => 'فشل الدفع'];

        return view('admin.manage-orders', compact(
            'orders',
            'statistics',
            'statuses',
            'paymentMethods',
            'paymentStatuses'
        ));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product', 'items.variant', 'statusHistory.changer']);

        return view('admin.orders.show', compact('order'));
    }

    public function edit(Order $order)
    {
        $order->load(['user', 'items.product']);
        $cases = OrderStatus::phaseOneCases();

        return view('admin.orders.edit', compact('order', 'cases'));
    }

    public function update(UpdateOrderRequest $request, Order $order)
    {
        // Legacy direct status and financial mutations are blocked for submitted orders.
        // All status changes must go through approved lifecycle Actions.
        $data = [];
        if ($request->exists('notes')) {
            $data['notes'] = $request->input('notes');
        }

        if ($request->filled('status') && $request->input('status') !== $order->status && $request->input('status') !== $order->lifecycle_status) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('error', 'استخدم إجراءات الموافقة أو الرفض أو الإلغاء أو تحديث المرحلة لتغيير حالة الطلب.');
        }

        if ($data !== []) {
            $this->orderRepository->update($order->id, $data);
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'تم تحديث ملاحظات الطلب بنجاح');
    }

    public function destroy(Order $order)
    {
        // TC-22: Submitted orders can never be permanently deleted through the admin panel.
        abort(403, __('orders.messages.cannot_delete_submitted'));
    }
}
