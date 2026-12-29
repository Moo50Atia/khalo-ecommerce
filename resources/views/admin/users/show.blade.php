@extends('layouts.app')

@section('title', __('admin.titles.user_details'))

@section('content')



  <div class="max-w-2xl mx-auto bg-white shadow-lg rounded-lg p-6" data-aos="zoom-in">
    <h2 class="text-2xl font-bold text-green-800 mb-6">تفاصيل الحساب</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
      @foreach (['name', 'email', 'email_verified_at', 'phone', 'role', 'status'] as $field)
        <div>
          <span class="font-semibold text-gray-700 capitalize">{{ str_replace('_', ' ', $field) }}:</span>
          <p class="text-gray-800 mt-1">
            {{ $user->$field ?? '-' }}
          </p>
        </div>
      @endforeach
    </div>

    @if($user->role !== 'superadmin')
      <div class="mt-6 flex flex-wrap gap-4">
        <a class="underline" href="{{ route('admin.users.edit', $user) }}">تعديل الحساب</a>
        @if($user->id !== auth()->id())
          <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('هل تريد حذف هذا الحساب؟')">
            @csrf
            @method('DELETE')
            <button class="text-red-700 underline" type="submit">حذف الحساب</button>
          </form>
        @endif
      </div>
    @endif

    <div class="mt-6">
      <h3 class="font-semibold text-gray-800 mb-2">الصورة الشخصية</h3>
      @php $avatar = $user->images()->where('type','avatar')->first(); @endphp
      <x-image-fallback :src="$avatar?->url" :alt="$user->name" kind="avatar" class="w-24 h-24 rounded-full" />
    </div>
  </div>
@endsection
