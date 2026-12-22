<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'category_id' => 'required|exists:categories,id',
            'is_active' => 'boolean',
            'short_description' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم المنتج مطلوب',
            'name.max' => 'اسم المنتج طويل جدًا',
            'is_active.boolean' => 'قيمة التفعيل غير صحيحة',
            'images.*.image' => 'الملف يجب أن يكون صورة',
            'images.*.mimes' => 'امتداد الصورة غير مدعوم',
            'images.*.max' => 'حجم الصورة يجب ألا يتجاوز 2MB',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'اسم المنتج',
            'description' => 'الوصف',
            'is_active' => 'مفعل',
            'short_description' => 'الوصف المختصر',
            'images' => 'الصور',
        ];
    }
}
