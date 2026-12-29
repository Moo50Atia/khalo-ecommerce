@extends('layouts.app')

@section('title', __('admin.titles.product_create'))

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
                        <label for="description" class="form-label">وصف المنتج *</label>
                        <textarea id="description" name="description" class="form-textarea" required>{{ old('description') }}</textarea>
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
                        <select id="category_id" name="category_id" class="form-input" required>
                            <option value="">اختر التصنيف</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="error-message">{{ $message }}</p>@enderror
                    </div>

                    <fieldset class="form-group md:col-span-2 rounded-lg border border-gray-200 p-4">
                        <legend class="px-2 font-semibold text-gray-800">الخيار الأول والمخزون</legend>
                        <p class="mb-4 text-sm text-gray-600">أضف خياراً واحداً على الأقل ليتمكن العميل من شراء المنتج.</p>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label for="variant_option_name" class="form-label">اسم الخيار *</label>
                                <input id="variant_option_name" name="variant_option_name" type="text" class="form-input"
                                       value="{{ old('variant_option_name', 'Size') }}" maxlength="100" required>
                                @error('variant_option_name')<p class="error-message">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="variant_option_value" class="form-label">قيمة الخيار *</label>
                                <input id="variant_option_value" name="variant_option_value" type="text" class="form-input"
                                       value="{{ old('variant_option_value', 'Standard') }}" maxlength="100" required>
                                @error('variant_option_value')<p class="error-message">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="variant_sku" class="form-label">رمز المخزون</label>
                                <input id="variant_sku" name="variant_sku" type="text" class="form-input"
                                       value="{{ old('variant_sku') }}" maxlength="100">
                                @error('variant_sku')<p class="error-message">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="variant_stock" class="form-label">الكمية المتاحة *</label>
                                <input id="variant_stock" name="variant_stock" type="number" class="form-input"
                                       value="{{ old('variant_stock', 0) }}" min="0" step="1" required>
                                @error('variant_stock')<p class="error-message">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </fieldset>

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
