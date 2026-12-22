@extends('layouts.app')

@section('style')
<style>
    .form-group {
        margin-bottom: 1.5rem;
    }
    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: #374151;
    }
    .form-input {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        transition: all 0.2s;
    }
    .form-input:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    .form-textarea {
        min-height: 120px;
        resize: vertical;
    }
    .error-message {
        color: #dc2626;
        font-size: 0.875rem;
        margin-top: 0.25rem;
    }
</style>
@endsection

@section('content')
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">إضافة منتج جديد</h1>
                    <p class="text-gray-600 mt-2">أضف منتج جديد إلى المتجر</p>
                </div>
                <a href="{{ route('admin.products.index') }}" class="btn-secondary">
                    العودة إلى المنتجات
                </a>
            </div>
        </div>

        <!-- Form -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Product Name -->
                    <div class="form-group">
                        <label for="name" class="form-label">اسم المنتج *</label>
                        <input type="text" id="name" name="name" class="form-input" value="{{ old('name') }}" required>
                        @error('name')
                            <p class="error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Product Price -->
                    <div class="form-group">
                        <label for="price" class="form-label">السعر *</label>
                        <input type="number" id="price" name="price" class="form-input" value="{{ old('price') }}" step="0.01" min="0" required>
                        @error('price')
                            <p class="error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Product Description -->
                    <div class="form-group md:col-span-2">
                        <label for="description" class="form-label">وصف المنتج</label>
                        <textarea id="description" name="description" class="form-textarea">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="short_description" class="form-label">الوصف المختصر *</label>
                        <input type="text" id="short_description" name="short_description" class="form-input" value="{{ old('short_description') }}" maxlength="255" required>
                        @error('short_description')<p class="error-message">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="category_id" class="form-label">التصنيف</label>
                        <select id="category_id" name="category_id" class="form-input">
                            <option value="">اختر التصنيف</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="error-message">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="vendor_id" class="form-label">المتجر</label>
                        <select id="vendor_id" name="vendor_id" class="form-input">
                            <option value="">اختر المتجر</option>
                            @foreach($vendors as $vendor)
                                <option value="{{ $vendor->id }}" @selected(old('vendor_id') == $vendor->id)>{{ $vendor->store_name }}</option>
                            @endforeach
                        </select>
                        @error('vendor_id')<p class="error-message">{{ $message }}</p>@enderror
                    </div>

                    <!-- Product Image -->
                    <div class="form-group">
                        <label for="image" class="form-label">صورة المنتج</label>
                        <input type="file" id="image" name="image" class="form-input" accept="image/*">
                        @error('image')
                            <p class="error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                            <span class="form-label mb-0">منتج نشط</span>
                        </label>
                        @error('is_active')<p class="error-message">{{ $message }}</p>@enderror
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="flex justify-end space-x-4 mt-8">
                    <a href="{{ route('admin.products.index') }}" class="btn-secondary">
                        إلغاء
                    </a>
                    <button type="submit" class="btn-primary">
                        إضافة المنتج
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
