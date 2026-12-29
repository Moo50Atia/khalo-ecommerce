<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعداد التحقق الثنائي (MFA) — مسلة</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen p-6">
    <div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-6 space-y-6">
        <div class="flex items-center justify-between border-b pb-4">
            <h1 class="text-xl font-bold">التحقق الثنائي لحساب الإدارة (TOTP MFA)</h1>
            <a href="{{ route('admin.dashboard') }}" class="text-sm text-indigo-600 hover:underline">العودة للوحة التحكم</a>
        </div>

        @if(session('success'))
            <div class="p-3 rounded bg-green-50 text-green-800 border border-green-200">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="p-3 rounded bg-red-50 text-red-800 border border-red-200">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!empty($recoveryCodes))
            <div class="p-4 rounded-lg bg-amber-50 border border-amber-300 space-y-2">
                <h2 class="font-semibold text-amber-900">رموز الاسترداد (احفظها الآن — لن تظهر مرة أخرى)</h2>
                <div class="grid grid-cols-2 gap-2 font-mono text-sm" dir="ltr">
                    @foreach($recoveryCodes as $code)
                        <div class="bg-white border rounded px-3 py-1.5 text-center">{{ $code }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(!$user->mfa_enabled)
            <div class="space-y-4">
                <p class="text-sm text-gray-700">أضف المفتاح التالي إلى تطبيق المصادقة (Google Authenticator أو Authy)، ثم أدخل الرمز المكون من 6 أرقام للتأكيد:</p>
                <div class="p-3 bg-gray-100 rounded font-mono text-center text-base tracking-widest select-all" dir="ltr">{{ $secret }}</div>
                <p class="text-xs text-gray-500 break-all" dir="ltr">{{ $provisioningUri }}</p>

                <form method="POST" action="{{ route('admin.mfa.confirm') }}" class="space-y-3">
                    @csrf
                    <label for="code" class="block text-sm font-medium">رمز التحقق (6 أرقام)</label>
                    <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" required dir="ltr"
                           class="w-full border rounded-lg px-3 py-2 font-mono text-center text-lg">
                    <button type="submit" class="w-full bg-indigo-600 text-white rounded-lg py-2.5 font-semibold hover:bg-indigo-700">
                        تأكيد وتفعيل التحقق الثنائي
                    </button>
                </form>
            </div>
        @else
            <div class="p-4 rounded bg-green-50 border border-green-200 text-green-900">
                التحقق الثنائي مفعل على حسابك منذ <bdi dir="ltr">{{ $user->mfa_confirmed_at?->format('d/m/Y H:i') }}</bdi>.
            </div>

            <form method="POST" action="{{ route('admin.mfa.recovery.regenerate') }}" class="space-y-3 border-t pt-4">
                @csrf
                <h2 class="font-semibold">إعادة توليد رموز الاسترداد</h2>
                <input name="password" type="password" required placeholder="كلمة المرور الحالية"
                       class="w-full border rounded-lg px-3 py-2">
                <button type="submit" class="bg-gray-800 text-white rounded-lg px-4 py-2 text-sm hover:bg-gray-900">
                    توليد رموز جديدة
                </button>
            </form>

            <form method="POST" action="{{ route('admin.mfa.disable') }}" class="space-y-3 border-t pt-4">
                @csrf
                <h2 class="font-semibold text-red-700">تعطيل التحقق الثنائي</h2>
                <input name="password" type="password" required placeholder="كلمة المرور الحالية"
                       class="w-full border rounded-lg px-3 py-2">
                <input name="code" type="text" required placeholder="رمز التحقق أو رمز استرداد" dir="ltr"
                       class="w-full border rounded-lg px-3 py-2 font-mono">
                <button type="submit" class="bg-red-600 text-white rounded-lg px-4 py-2 text-sm hover:bg-red-700">
                    تعطيل التحقق الثنائي
                </button>
            </form>
        @endif
    </div>
</body>
</html>
