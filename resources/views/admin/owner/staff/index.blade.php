<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المديرين — لوحة المالك</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen p-6">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">إدارة حسابات الإدارة (صلاحية المالك فقط)</h1>
            <div class="flex gap-3 text-sm">
                <a href="{{ route('admin.owner.settings.index') }}" class="text-indigo-600 hover:underline">إعدادات المتجر</a>
                <a href="{{ route('admin.mfa.setup') }}" class="text-indigo-600 hover:underline">التحقق الثنائي</a>
                <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:underline">العودة</a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-3 rounded bg-green-50 text-green-800 border border-green-200">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="p-3 rounded bg-red-50 text-red-800 border border-red-200">
                <ul class="list-disc list-inside text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-xl shadow p-6">
            <h2 class="text-lg font-semibold mb-4">إضافة مدير جديد</h2>
            <form method="POST" action="{{ route('admin.owner.staff.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                @csrf
                <input name="name" type="text" required placeholder="الاسم الكامل" class="border rounded-lg px-3 py-2">
                <input name="email" type="email" required placeholder="البريد الإلكتروني" class="border rounded-lg px-3 py-2" dir="ltr">
                <input name="password" type="password" required minlength="12" placeholder="كلمة المرور (12 حرفاً على الأقل)" class="border rounded-lg px-3 py-2">
                <button type="submit" class="bg-indigo-600 text-white rounded-lg px-4 py-2 font-semibold hover:bg-indigo-700">
                    إنشاء حساب مدير
                </button>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow overflow-hidden">
            <table class="w-full text-sm text-right">
                <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th class="p-3">الاسم</th>
                        <th class="p-3">البريد</th>
                        <th class="p-3">الدور</th>
                        <th class="p-3">الحالة</th>
                        <th class="p-3">التحقق الثنائي</th>
                        <th class="p-3">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($staff as $member)
                        <tr>
                            <td class="p-3 font-medium">{{ $member->name }}</td>
                            <td class="p-3" dir="ltr">{{ $member->email }}</td>
                            <td class="p-3">{{ $member->role === 'superadmin' ? 'مالك' : 'مدير' }}</td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded text-xs {{ $member->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $member->status === 'active' ? 'نشط' : 'موقوف' }}
                                </span>
                            </td>
                            <td class="p-3">{{ $member->mfa_enabled ? 'مفعل' : 'غير مفعل' }}</td>
                            <td class="p-3">
                                @if($member->role === 'admin')
                                    <form method="POST" action="{{ route('admin.owner.staff.toggle-status', $member->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs px-3 py-1 rounded border hover:bg-gray-50">
                                            {{ $member->status === 'active' ? 'إيقاف الحساب' : 'تفعيل الحساب' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">حساب المالك</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
