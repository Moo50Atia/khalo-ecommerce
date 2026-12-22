<?php

namespace App\Models;

use App\Traits\AdminScopeable;
use App\Traits\HasActivityLog;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Str;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use AdminScopeable, HasActivityLog, HasFactory;

    public bool $skipObserverHistory = false;

    protected $fillable = [
        'status',
        'lifecycle_status',
        'idempotency_key',
        'total_amount',
        'discount_amount',
        'shipping_amount',
        'grand_total',
        'payment_method',
        'payment_status',
        'shipping_address',
        'billing_address',
        'address_snapshot',
        'notes',
        'order_number',
        'user_id',
        'coupon_id',
        'coupon_code_snapshot',
        'expires_at',
        'stock_deducted_at',
        'stock_restored_at',
        'approved_at',
        'approved_by',
        'rejected_at',
        'rejected_by',
        'rejection_reason',
        'canceled_at',
        'canceled_by',
        'cancellation_reason',
    ];

    protected function getAdminCityRelationPath(): string
    {
        return 'user.addresses';
    }

    public function setTotalAmountAttribute($value): void
    {
        $this->attributes['total_amount'] = round((float) $value, 2);
    }

    public function setDiscountAmountAttribute($value): void
    {
        $this->attributes['discount_amount'] = round((float) $value, 2);
    }

    public function setShippingAmountAttribute($value): void
    {
        $this->attributes['shipping_amount'] = round((float) $value, 2);
    }

    public function setGrandTotalAttribute($value): void
    {
        $this->attributes['grand_total'] = round((float) $value, 2);
    }

    public function setOrderNumberAttribute($value): void
    {
        if (empty($value)) {
            $this->attributes['order_number'] = 'ORD-'.strtoupper(uniqid());
        } else {
            $this->attributes['order_number'] = $value;
        }
    }

    protected $casts = [
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'address_snapshot' => 'array',
        'total_amount' => 'float',
        'discount_amount' => 'float',
        'shipping_amount' => 'float',
        'grand_total' => 'float',
        'stock_deducted_at' => 'datetime',
        'stock_restored_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'canceled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (empty($order->order_number)) {
                $order->order_number = 'ORD-'.strtoupper(Str::random(12));
            }
        });

        static::saving(function (Order $order): void {
            if ($order->total_amount !== null) {
                $order->grand_total = (float) $order->total_amount
                    - (float) ($order->discount_amount ?? 0)
                    + (float) ($order->shipping_amount ?? 0);
            }
        });
    }

    public function isSubmitted(): bool
    {
        return $this->lifecycle_status !== null || $this->status !== 'pending';
    }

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
        return $this->hasMany(OrderItem::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'order_items')
            ->withPivot('quantity', 'price', 'variant_id')
            ->withTimestamps();
    }

    public function vendor(): HasOneThrough
    {
        return $this->hasOneThrough(Vendor::class, OrderItem::class, 'order_id', 'id', 'id', 'vendor_id');
    }

    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'order_items', 'order_id', 'vendor_id')->distinct();
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }
}
