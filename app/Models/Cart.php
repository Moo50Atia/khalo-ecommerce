<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    protected $fillable = [
        'user_id',
        'coupon_id',
        'currency',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function totalPiastres(): int
    {
        $this->loadMissing('items');

        return $this->items->sum(
            fn (CartItem $item): int => (int) $item->unit_price_piastres * (int) $item->quantity,
        );
    }

    public function isEmpty(): bool
    {
        return $this->items()->count() === 0;
    }
}
