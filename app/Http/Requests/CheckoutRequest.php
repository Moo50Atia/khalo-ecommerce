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
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'shipping_address' => 'required|string|max:500',
            'same_as_shipping' => 'sometimes|boolean',
            'billing_address' => 'required_unless:same_as_shipping,1|nullable|string|max:500',
            'payment_method' => 'required|in:credit_card,cod,bank_transfer',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
