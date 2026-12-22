<form method="post" class="grid gap-4" action="{{ isset($coupon) ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
    @csrf
    @isset($coupon)
        @method('put')
    @endisset
    @foreach($errors->all() as $error)
        <p class="text-red-700">{{ $error }}</p>
    @endforeach
    <label>Code
        <input class="block w-full rounded" name="code" value="{{ old('code', $coupon->code ?? '') }}" maxlength="50" required>
    </label>
    <label>Description
        <textarea class="block w-full rounded" name="description" maxlength="255" required>{{ old('description', $coupon->description ?? '') }}</textarea>
    </label>
    <label>Discount type
        <select name="discount_type" class="block w-full rounded">
            @foreach(['percentage' => 'Percentage', 'fixed_amount' => 'Fixed amount'] as $value => $label)
                <option value="{{ $value }}" @selected(old('discount_type', $coupon->discount_type ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    @foreach(['discount_value' => 'Discount value', 'min_order_amount' => 'Minimum order', 'max_uses' => 'Maximum uses', 'product_id' => 'Product ID (optional)'] as $field => $label)
        <label>{{ $label }}
            <input class="block w-full rounded" type="number" name="{{ $field }}" min="0" step="{{ in_array($field, ['max_uses', 'product_id']) ? 1 : '0.01' }}" value="{{ old($field, $coupon->{$field} ?? '') }}" @required($field === 'discount_value')>
        </label>
    @endforeach
    @foreach(['valid_from' => 'Start', 'valid_to' => 'End'] as $field => $label)
        <label>{{ $label }}
            <input class="block w-full rounded" type="datetime-local" name="{{ $field }}" value="{{ old($field, isset($coupon) ? $coupon->{$field}?->format('Y-m-d\TH:i') : '') }}">
        </label>
    @endforeach
    <input type="hidden" name="is_active" value="0">
    <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active ?? true))> Active</label>
    <button type="submit" class="rounded bg-indigo-700 px-4 py-3 text-white">Save coupon</button>
</form>
