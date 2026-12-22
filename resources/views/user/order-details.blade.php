@extends('layouts.app')

@section('content')
  @php
    $effectiveStatus = $order->lifecycle_status ?? $order->status;
    $statusLabel = __('orders.statuses.' . $effectiveStatus);
    $canCancel = $effectiveStatus === \App\Enums\OrderStatus::AWAITING_APPROVAL->value;
  @endphp

  <div dir="rtl" class="container mx-auto px-4 py-8 text-right">
    @if(session('success'))
      <div class="mb-6 rounded border border-green-400 bg-green-100 px-4 py-3 text-green-700" role="alert">
        {{ session('success') }}
      </div>
    @endif

    @if($errors->any())
      <div class="mb-6 rounded border border-red-300 bg-red-100 px-4 py-3 text-red-800" role="alert">
        {{ $errors->first() }}
      </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
      <h1 class="text-3xl font-bold">تفاصيل الطلب #{{ $order->order_number }}</h1>
      <span class="rounded-full bg-indigo-100 px-4 py-2 text-sm font-semibold text-indigo-800">
        {{ $statusLabel }}
      </span>
    </div>

    <div class="mb-8 rounded-lg bg-white p-6 shadow-md">
      <h2 class="mb-4 text-xl font-semibold">معلومات الطلب</h2>
      <div class="grid grid-cols-1 gap-4 text-gray-700 md:grid-cols-2">
        <p><span class="font-semibold">التاريخ:</span> {{ $order->created_at?->format('Y-m-d H:i') }}</p>
        <p><span class="font-semibold">الحالة:</span> {{ $statusLabel }}</p>
        <p><span class="font-semibold">حالة الدفع:</span> لم يُحدد بعد (مؤجل لحين تأكيد الإدارة)</p>
        <div>
          <h3 class="font-semibold">عنوان التوصيل</h3>
          @if(is_array($order->shipping_address))
            <p>{{ $order->shipping_address['address'] ?? $order->shipping_address['street'] ?? '' }}</p>
            @if(!empty($order->shipping_address['governorate']))<p>{{ $order->shipping_address['governorate'] }} {{ $order->shipping_address['city'] ?? '' }}</p>@endif
            @if(!empty($order->shipping_address['name']))<p>{{ $order->shipping_address['name'] }}</p>@endif
            @if(!empty($order->shipping_address['phone']))<p>{{ $order->shipping_address['phone'] }}</p>@endif
          @else
            <p>{{ $order->shipping_address }}</p>
          @endif
        </div>
      </div>

      @if($canCancel)
        <form method="POST" action="{{ route('user.orders.cancel', $order->id) }}" class="mt-6 border-t pt-4">
          @csrf
          <label for="cancel_reason" class="mb-1 block text-sm font-medium">سبب الإلغاء (اختياري)</label>
          <div class="flex flex-wrap gap-3">
            <input id="cancel_reason" name="reason" maxlength="500" placeholder="اكتب سبب الإلغاء إن رغبت" class="flex-1 rounded border p-2">
            <button type="submit" class="rounded bg-red-600 px-5 py-2 font-semibold text-white hover:bg-red-700">
              {{ __('orders.actions.cancel') }}
            </button>
          </div>
        </form>
      @endif
    </div>

    <div class="rounded-lg bg-white p-6 shadow-md">
      <h2 class="mb-4 text-xl font-semibold">المنتجات</h2>
      <div class="space-y-4">
        @foreach($order_items as $item)
          <div class="flex items-center justify-between border-b pb-4">
            <div class="flex items-center gap-4">
              @if($item->product?->image?->url)
                <img src="{{ asset('storage/'.$item->product->image->url) }}" alt="{{ $item->product->name }}" class="h-20 w-20 rounded object-cover">
              @endif
              <div>
                <h3 class="font-semibold">{{ $item->product?->name ?? 'منتج مؤرشف' }}</h3>
                <p class="text-sm text-gray-500">الكمية: {{ $item->quantity }}</p>
              </div>
            </div>
            <div class="text-left">
              <p class="text-gray-700">{{ number_format((float) $item->price, 2) }} {{ __('storefront.currency') }}</p>
            </div>
          </div>
        @endforeach
      </div>

      <div class="mt-6 border-t pt-4 text-left">
        <p class="text-lg font-bold">الإجمالي الحالي: <span class="text-blue-600">{{ number_format((float) $order->grand_total, 2) }}</span> {{ __('storefront.currency') }}</p>
      </div>
    </div>
  </div>
@endsection
