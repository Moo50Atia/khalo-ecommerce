<?php

namespace App\Models;

use Database\Factories\CouponProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouponProduct extends Model
{
    /** @use HasFactory<CouponProductFactory> */
    use HasFactory;
}
