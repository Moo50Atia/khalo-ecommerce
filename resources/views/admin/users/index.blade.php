@extends('layouts.app')

@section('title', __('admin.titles.users'))

@section('content')


  <div class="container mx-auto">
    <h2 class="text-3xl font-bold mb-6 text-center text-blue-800" data-aos="fade-down">{{ __('admin.titles.users') }}</h2>

    <div class="flex justify-end mb-4">
      <a href="{{ route('admin.users.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-md shadow-md transition" data-aos="fade-left">+ إضافة حساب</a>
    </div>

    <div class="overflow-x-auto shadow-lg rounded-lg bg-white" data-aos="fade-up" data-aos-delay="200">
      <table class="min-w-full text-sm text-left text-gray-700">
        <thead class="bg-gray-200 text-gray-600 uppercase text-xs">
          <tr>
            <th class="px-4 py-3">الاسم</th>
            <th class="px-4 py-3">البريد الإلكتروني</th>
            <th class="px-4 py-3">تاريخ تأكيد البريد الإلكتروني</th>
            <th class="px-4 py-3">الهاتف</th>
            <th class="px-4 py-3">الصورة الشخصية</th>
            <th class="px-4 py-3">الدور</th>
            <th class="px-4 py-3">الحالة</th>
            <th class="px-4 py-3 text-center">الإجراءات</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($users as $item)
            <tr class="border-b hover:bg-gray-50 transition">
              <td class="px-4 py-3">{{ $item->name }}</td>
              <td class="px-4 py-3" dir="ltr">{{ $item->email }}</td>
              <td class="px-4 py-3"><bdi dir="ltr">{{ $item->email_verified_at?->format('d/m/Y H:i') ?? '-' }}</bdi></td>
              <td class="px-4 py-3"><bdi dir="ltr">{{ $item->phone }}</bdi></td>
              <td class="px-4 py-3">
                <div class="w-12 h-12 rounded-full overflow-hidden mx-auto">
                  @php($avatar = $item->images->first())
                  <x-image-fallback :src="$avatar?->url" :alt="$item->name" kind="avatar" class="w-full h-full" />
                </div>
              </td>
              <td class="px-4 py-3">{{ ['superadmin' => 'مالك', 'admin' => 'مدير', 'vendor' => 'بائع', 'user' => 'عميل'][$item->role] ?? 'غير معروف' }}</td>
              <td class="px-4 py-3">
                @if ($item->status == 'active')
                  <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs">نشط</span>
                @else
                  <span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs">غير نشط</span>
                @endif
              </td>
              <td class="px-4 py-3 text-center">
                <a href="{{ route('admin.users.edit', $item->id) }}" class="text-yellow-600 hover:text-yellow-800 font-medium mr-2">تعديل</a>
                <form action="{{ route('admin.users.destroy', $item->id) }}" method="POST" class="inline-block" onsubmit="return confirm('هل تريد حذف هذا الحساب؟')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="text-red-600 hover:text-red-800 font-medium">حذف</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  @endsection
