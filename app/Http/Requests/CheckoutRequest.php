<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('same_as_shipping')) {
            $this->merge(['same_as_shipping' => $this->boolean('same_as_shipping') ? '1' : '0']);
        }

        // Compose a readable shipping_address summary when structured Egyptian fields are supplied.
        if (! $this->filled('shipping_address') && $this->filled('governorate') && $this->filled('city') && $this->filled('street') && $this->filled('building_number')) {
            $parts = array_filter([
                $this->input('street'),
                'عمارة '.$this->input('building_number'),
                $this->filled('floor') ? 'دور '.$this->input('floor') : null,
                $this->filled('apartment') ? 'شقة '.$this->input('apartment') : null,
                $this->input('city'),
                $this->input('governorate'),
            ]);
            $this->merge(['shipping_address' => implode('، ', $parts)]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            // Egyptian mobile number validation: 010/011/012/015 + 8 digits (with optional +20 / 20 prefix).
            'phone' => ['required', 'string', 'max:20', 'regex:/^(?:\+20|20|0)1[0125][0-9]{8}$/'],
            'governorate' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:255'],
            'building_number' => ['required', 'string', 'max:50'],
            'floor' => ['nullable', 'string', 'max:30'],
            'apartment' => ['nullable', 'string', 'max:30'],
            'instructions' => ['nullable', 'string', 'max:500'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'same_as_shipping' => ['sometimes', 'boolean'],
            'billing_address' => ['required_unless:same_as_shipping,1', 'nullable', 'string', 'max:500'],
            // Payment integration is deferred in Phase 1 — never require payment_method or assume COD.
            'payment_method' => ['nullable', 'in:credit_card,cod,bank_transfer'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:100'],
            'requested_coupon_code' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'الاسم الكامل مطلوب.',
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'phone.required' => 'رقم الهاتف المصري مطلوب.',
            'phone.regex' => 'يرجى إدخال رقم هاتف محمول مصري صحيح (مثال: 01012345678).',
            'governorate.required' => 'المحافظة مطلوبة.',
            'city.required' => 'المدينة أو الحي مطلوب.',
            'street.required' => 'اسم الشارع مطلوب.',
            'building_number.required' => 'رقم العمارة أو المبنى مطلوب.',
            'shipping_address.required' => 'عنوان الشحن مطلوب.',
            'shipping_address.string' => 'يرجى إدخال عنوان شحن نصي صحيح.',
            'shipping_address.max' => 'يجب ألا يتجاوز عنوان الشحن :max حرفاً.',
        ];
    }
}
