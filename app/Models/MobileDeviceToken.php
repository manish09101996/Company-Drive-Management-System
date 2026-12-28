<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileDeviceToken extends Model
{
    protected $fillable = [
        'user_id',
        'platform',
        'device_name',
        'push_token',
        'is_active',
        'last_registered_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_registered_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
