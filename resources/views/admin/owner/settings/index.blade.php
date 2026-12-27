<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعدادات المتجر — لوحة المالك</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen p-6">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">إعدادات المتجر</h1>
            <div class="flex gap-3 text-sm">
                <a href="{{ route('admin.owner.staff.index') }}" class="text-indigo-600 hover:underline">إدارة المديرين</a>
                <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:underline">العودة</a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3 rounded bg-green-50 text-green-800 border border-green-200">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <ul role="alert" class="rounded border border-red-300 bg-red-50 p-3 text-red-800">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('admin.owner.settings.update') }}" class="bg-white rounded-xl shadow p-6 space-y-4">
            @csrf
            @method('PUT')

            @php
                $defaults = [
                    ['key' => 'store_name', 'label' => 'اسم المتجر', 'group' => 'general'],
                    ['key' => 'store_phone', 'label' => 'هاتف التواصل', 'group' => 'contact'],
                    ['key' => 'store_email', 'label' => 'بريد الدعم', 'group' => 'contact'],
                    ['key' => 'currency', 'label' => 'العملة', 'group' => 'general'],
                ];
                $byKey = $settings->keyBy('key');
            @endphp

            @foreach($defaults as $idx => $item)
                <div class="space-y-1">
                    <label for="setting-{{ $idx }}" class="block text-sm font-medium">{{ $item['label'] }}</label>
                    <input type="hidden" name="settings[{{ $idx }}][key]" value="{{ $item['key'] }}">
                    <input type="hidden" name="settings[{{ $idx }}][group]" value="{{ $item['group'] }}">
                    <input id="setting-{{ $idx }}" type="text" name="settings[{{ $idx }}][value]"
                           value="{{ old('settings.'.$idx.'.value', $byKey->get($item['key'])?->value ?? ($item['key'] === 'currency' ? 'EGP' : '')) }}"
                           class="w-full border rounded-lg px-3 py-2">
                </div>
            @endforeach

            <div class="p-3 rounded bg-amber-50 border border-amber-200 text-xs text-amber-900">
                ملاحظة: بوابات الدفع الإلكتروني وتكاليف الشحن الآلية مؤجلة في المرحلة الأولى من المشروع.
            </div>

            <button type="submit" class="bg-indigo-600 text-white rounded-lg px-6 py-2.5 font-semibold hover:bg-indigo-700">
                حفظ الإعدادات
            </button>
        </form>
    </div>
</body>
</html>
