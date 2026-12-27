<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $variant = $this->route('variant');
        $product = $this->route('product');
        $basePrice = (float) ($product?->price ?? 0);
        $maximumPrice = 9_999_999_999.99;
        $maximumModifier = 99_999_999.99;
        $minimumModifier = max(-$maximumModifier, -$basePrice);
        $upperModifier = min($maximumModifier, $maximumPrice - $basePrice);

        return [
            'option_name' => ['required', 'string', 'max:100'],
            'option_value' => ['required', 'string', 'max:100'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('product_variants', 'sku')->ignore($variant)],
            'price_modifier' => ['nullable', 'numeric', 'decimal:0,2', 'min:'.$minimumModifier, 'max:'.$upperModifier],
            'stock' => $this->isMethod('post') ? ['required', 'integer', 'min:0', 'max:2147483647'] : ['prohibited'],
            'reason' => $this->isMethod('post') ? ['required', 'string', 'min:3', 'max:255'] : ['prohibited'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $product = $this->route('product');
            $modifier = $this->input('price_modifier');
            if (! $product || $modifier === null || $modifier === '' || ! is_numeric($modifier)) {
                return;
            }

            $total = (float) $product->price + (float) $modifier;
            if ($total < 0 || $total > 9_999_999_999.99) {
                $validator->errors()->add('price_modifier', 'سعر المتغير النهائي يجب أن يكون بين صفر والحد الأعلى المسموح.');
            }
        });
    }
}
