<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'price' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'category_id' => 'required|exists:categories,id',
            'is_active' => 'boolean',
            'short_description' => 'required|string|max:255',
            'variant_option_name' => 'nullable|string|max:100',
            'variant_option_value' => 'nullable|string|max:100',
            'variant_sku' => 'nullable|string|max:100|unique:product_variants,sku',
            'variant_stock' => 'nullable|integer|min:0|max:2147483647',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $price = $this->input('price');
            $product = $this->route('product');
            if ($price === null || $price === '' || ! is_numeric($price) || ! $product instanceof Product) {
                return;
            }

            $basePrice = (float) $price;
            foreach ($product->variants as $variant) {
                $total = $basePrice + (float) $variant->price_modifier;
                if ($total < 0 || $total > 9_999_999_999.99) {
                    $validator->errors()->add('price', 'السعر الأساسي يجعل أحد أسعار المتغيرات خارج النطاق المسموح.');
                    break;
                }
            }
        });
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
            'variant_option_name' => 'اسم الخيار',
            'variant_option_value' => 'قيمة الخيار',
            'variant_sku' => 'رمز المخزون',
            'variant_stock' => 'المخزون',
            'images' => 'الصور',
        ];
    }
}
