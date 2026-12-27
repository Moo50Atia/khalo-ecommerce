<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    protected $fillable = [
        'option_name',
        'option_value',
        'sku',
        'price_modifier',
        'stock',
        'product_id',
        'is_available',
    ];

    // Mutators
    public function setOptionNameAttribute($value)
    {
        $this->attributes['option_name'] = trim(ucwords(strtolower($value)));
    }

    public function setOptionValueAttribute($value)
    {
        $this->attributes['option_value'] = trim(ucwords(strtolower($value)));
    }

    public function setPriceModifierAttribute($value)
    {
        $this->attributes['price_modifier'] = round((float) $value, 2);
    }

    protected $casts = [

        'price_modifier' => 'float',
        'stock' => 'int',
        'is_available' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
