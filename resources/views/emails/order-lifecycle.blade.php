<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ $headline }}</title>
</head>
<body style="font-family: Arial, sans-serif; direction: rtl; text-align: right; background: #f9fafb; padding: 24px; color: #111827;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px;">
        <p style="margin: 0 0 12px; color: #174c42; font-size: 18px; font-weight: bold;">مسلة</p>
        <h1 style="margin: 0 0 12px; font-size: 20px; color: #111827;">{{ $headline }}</h1>
        <p style="margin: 0 0 16px; line-height: 1.7;">{{ $bodyMessage }}</p>
        <div style="background: #f3f4f6; border-radius: 8px; padding: 14px; font-size: 14px;">
            <p style="margin: 0 0 6px;"><strong>رقم الطلب:</strong> <bdi dir="ltr">#{{ $order->order_number }}</bdi></p>
            <p style="margin: 0 0 6px;"><strong>الحالة الحالية:</strong> {{ __('orders.statuses.' . ($order->lifecycle_status ?? $order->status)) }}</p>
            <p style="margin: 0;"><strong>الإجمالي الحالي:</strong> <bdi dir="ltr">{{ \App\Support\MoneyFormatter::egp($order->grand_total ?? 0) }}</bdi></p>
        </div>
        <p style="margin: 18px 0 0; font-size: 12px; color: #6b7280;">شكراً لتسوقك مع مسلة.</p>
    </div>
</body>
</html>
