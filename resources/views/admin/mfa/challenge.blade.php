<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التحقق الثنائي — خالو</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen flex items-center justify-center p-6">
    <div class="w-full max-w-md bg-white rounded-xl shadow p-6 space-y-5">
        <h1 class="text-xl font-bold text-center">مطلوب التحقق الثنائي</h1>
        <p class="text-sm text-gray-600 text-center">أدخل الرمز المكون من 6 أرقام من تطبيق المصادقة أو أحد رموز الاسترداد.</p>

        @if($errors->any())
            <div class="p-3 rounded bg-red-50 text-red-800 border border-red-200 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.mfa.verify') }}" class="space-y-4">
            @csrf
            <input name="code" type="text" required autofocus autocomplete="one-time-code" dir="ltr"
                   placeholder="123456 أو XXXXX-XXXXX"
                   class="w-full border rounded-lg px-3 py-2.5 text-center font-mono text-lg">
            <button type="submit" class="w-full bg-indigo-600 text-white rounded-lg py-2.5 font-semibold hover:bg-indigo-700">
                تأكيد الدخول
            </button>
        </form>
    </div>
</body>
</html>
