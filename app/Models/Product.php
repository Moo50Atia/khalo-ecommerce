<?php

namespace App\Models;

use App\Traits\AdminScopeable;
use App\Traits\HasActivityLog;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use AdminScopeable, HasActivityLog, HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'weight',
        'dimensions',
        'short_description',
        'category_id',
        'vendor_id',
        'is_active',
        'is_featured',
    ];

    /**
     * Relationship path from Product to user_addresses for admin city scoping.
     * Product → Vendor → User → Addresses
     */
    protected function getAdminCityRelationPath(): string
    {
        return 'vendor.user.addresses';
    }

    // Mutators
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = trim(ucwords(strtolower($value)));
    }

    public function setPriceAttribute($value)
    {
        $this->attributes['price'] = round((float) $value, 2);
    }

    public function setWeightAttribute($value)
    {
        // Convert to grams if needed, or keep as is
        $this->attributes['weight'] = round((float) $value, 2);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function productReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function coupon(): HasOne
    {
        return $this->hasOne(Coupon::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function getVendorNameAttribute()
    {
        return $this->vendor->user->name ?? 'Unknown Vendor';
    }

    public function image(): MorphOne
    {
        return $this->morphOne(Image::class, 'imageable')
            ->ofMany(['id' => 'max'], static fn ($query) => $query->where('type', 'card'))
            ->where('type', 'card');
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable')->where('type', 'detail');
    }

    public function getTotalStockAttribute()
    {
        return $this->variants->sum('stock');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_items')
            ->withPivot('quantity', 'price', 'variant_id')
            ->withTimestamps();
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }
}
