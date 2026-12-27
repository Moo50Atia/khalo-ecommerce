<?php

use App\Support\MoneyFormatter;

it('formats EGP consistently with two decimal places and grouped thousands', function () {
    expect(MoneyFormatter::egp(1234.5))->toBe('1,234.50 ج.م')
        ->and(MoneyFormatter::egp('0'))->toBe('0.00 ج.م')
        ->and(MoneyFormatter::egp(null))->toBe('—');
});
