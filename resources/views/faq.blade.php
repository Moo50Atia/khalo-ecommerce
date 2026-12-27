@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-16">
    <h1 class="mb-8 text-center text-4xl font-extrabold">الأسئلة الشائعة</h1>
    <div class="mx-auto max-w-3xl space-y-4">
        <details class="rounded-2xl border bg-white p-6">
            <summary class="cursor-pointer text-lg font-bold">كيف يمكنني تتبع طلبي؟</summary>
            <p class="mt-4">انتقل إلى طلباتي واختر تتبع بجوار الطلب لمشاهدة حالته.</p>
        </details>
        <details class="rounded-2xl border bg-white p-6">
            <summary class="cursor-pointer text-lg font-bold">كيف يتم تأكيد الطلب؟</summary>
            <p class="mt-4">بعد إرسال الطلب ينتظر موافقة الإدارة. لم تُحدد وسيلة دفع عند الإرسال.</p>
        </details>
        <details class="rounded-2xl border bg-white p-6">
            <summary class="cursor-pointer text-lg font-bold">كيف يمكنني إلغاء طلبي؟</summary>
            <p class="mt-4">يمكنك إلغاء الطلب من تفاصيله قبل موافقة الإدارة عليه.</p>
        </details>
    </div>
</div>
@endsection
