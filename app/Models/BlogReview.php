<?php

namespace App\Models;

use Database\Factories\BlogReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogReview extends Model
{
    /** @use HasFactory<BlogReviewFactory> */
    use HasFactory;

    protected $fillable = ['rate', 'user_id', 'blog_id'];

    public function blog(): BelongsTo
    {
        return $this->belongsTo(Blog::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
