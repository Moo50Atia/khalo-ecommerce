<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $fillable = [
        'event',
        'channel',
        'recipient',
        'notifiable_type',
        'notifiable_id',
        'status',
        'error_message',
        'attempts',
        'sent_at',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'sent_at' => 'datetime',
    ];
}
