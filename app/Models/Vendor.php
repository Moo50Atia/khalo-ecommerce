<?php

namespace App\Models;

use App\Traits\AdminScopeable;
use App\Traits\HasActivityLog;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Str;

class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use AdminScopeable, HasActivityLog, HasFactory;

    protected $fillable = [
        'store_name',
        'slug',
        'description',
        'commission_rate',
        'rating',
        'email',
        'phone',
        'user_id',
    ];

    /**
     * Relationship path from Vendor to user_addresses for admin city scoping.
     * Vendor → User → Addresses
     */
    protected function getAdminCityRelationPath(): string
    {
        return 'user.addresses';
    }

    // Mutators
    public function setStoreNameAttribute($value)
    {
        $this->attributes['store_name'] = trim(ucwords(strtolower($value)));
        // Auto-generate slug if not provided
        if (empty($this->attributes['slug'])) {
            $this->attributes['slug'] = Str::slug($value);
        }
    }

    public function setSlugAttribute($value)
    {
        $this->attributes['slug'] = Str::slug($value);
    }

    public function setDescriptionAttribute($value)
    {
        $this->attributes['description'] = trim(strip_tags($value));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function image(): MorphOne
    {
        return $this->morphOne(Image::class, 'imageable');
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_items', 'vendor_id', 'order_id')
            ->withPivot(['product_id', 'quantity', 'price', 'variant_id'])
            ->withTimestamps()
            ->distinct();
    }
}
