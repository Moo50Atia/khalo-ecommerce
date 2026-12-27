<?php

namespace App\Models;

use Database\Factories\UserAddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAddress extends Model
{
    /** @use HasFactory<UserAddressFactory> */
    use HasFactory;

    protected $fillable = [
        'address_line1',
        'address_line2',
        'city',
        'state',
        'country',
        'postal_code',
        'user_id',
        'is_default',
        'governorate',
        'building_number',
        'floor',
        'apartment',
        'instructions',
    ];

    // Mutators
    public function setAddressLine1Attribute($value)
    {
        $this->attributes['address_line1'] = trim(ucwords(strtolower($value)));
    }

    public function setAddressLine2Attribute($value)
    {
        $this->attributes['address_line2'] = $value === null ? null : trim(ucwords(strtolower($value)));
    }

    public function setCityAttribute($value)
    {
        $this->attributes['city'] = trim(ucwords(strtolower($value)));
    }

    public function setStateAttribute($value)
    {
        $this->attributes['state'] = trim(ucwords(strtolower($value)));
    }

    public function setCountryAttribute($value)
    {
        $this->attributes['country'] = trim(ucwords(strtolower($value)));
    }

    public function setPostalCodeAttribute($value)
    {
        $this->attributes['postal_code'] = strtoupper(trim($value));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
