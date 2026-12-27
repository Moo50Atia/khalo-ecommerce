<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'description',
        'discount_type',
        'discount_value',
        'max_uses',
        'per_customer_limit',
        'valid_from',
        'valid_to',
        'min_order_amount',
        'is_active',
        'product_id',
    ];

    protected $casts = [
        'valid_from' => 'datetime',
        'valid_to' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // app/Models/Coupon.php

    // جوه موديل Coupon
    public function getVendorNameAttribute()
    {
        return $this->product?->vendor?->store_name ?? 'Unknown Vendor';
    }
}
