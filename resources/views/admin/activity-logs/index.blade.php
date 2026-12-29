@extends('layouts.app')

@section('title', __('admin.titles.activity_logs'))

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">سجل النشاطات</h1>
        <p class="text-gray-600">مراقبة جميع التغييرات والنشاطات التي تتم في النظام</p>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">المستخدم</th>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">النوع</th>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">الحدث</th>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">الوقت</th>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">التفاصيل</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($logs as $log)
                    @php
                        $typeLabels = ['user' => 'مستخدم', 'product' => 'منتج', 'order' => 'طلب', 'blog' => 'مقال', 'category' => 'تصنيف', 'coupon' => 'كوبون خصم', 'mfa' => 'التحقق الثنائي'];
                        $eventLabels = [
                            'Logged in' => 'تسجيل الدخول',
                            'mfa_enabled' => 'تفعيل التحقق الثنائي',
                            'mfa_challenge_passed' => 'اجتياز تحدي التحقق الثنائي',
                            'mfa_challenge_failed' => 'فشل تحدي التحقق الثنائي',
                            'mfa_recovery_regenerated' => 'إعادة إصدار رموز الاسترداد',
                            'mfa_disabled' => 'تعطيل التحقق الثنائي',
                        ];
                        $actionLabels = ['created' => 'أُنشئ', 'updated' => 'حُدّث', 'deleted' => 'حُذف'];
                        [$eventType, $eventAction] = array_pad(explode('.', $log->event, 2), 2, null);
                        $eventLabel = $eventLabels[$log->event] ?? trim(($typeLabels[$eventType] ?? 'نشاط') . ' ' . ($actionLabels[$eventAction] ?? 'تغيّر'));
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-700 font-bold text-xs">
                                    {{ substr($log->causer->name ?? 'S', 0, 1) }}
                                </div>
                                <span class="font-medium text-gray-900">{{ $log->causer->name ?? 'النظام' }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">
                                {{ $typeLabels[$log->log_type] ?? 'نشاط' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-900 font-medium">
                            {{ $eventLabel }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ $log->created_at->diffForHumans() }}
                        </td>
                        <td class="px-6 py-4">
                            @if($log->properties)
                            <details><summary class="cursor-pointer text-indigo-600 text-sm font-bold">عرض التفاصيل</summary>
                                <pre class="max-w-sm overflow-auto whitespace-pre-wrap text-xs">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </details>
                            @else
                            <span class="text-gray-400 text-xs">لا توجد قيم</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                            لا توجد نشاطات مسجلة حالياً
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-6">
        {{ $logs->links() }}
    </div>
</div>
@endsection
