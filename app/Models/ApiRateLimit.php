<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiRateLimit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'limiter_key',
        'scope',
        'endpoint',
        'ip_address',
        'hit_count',
        'last_hit_at',
        'throttled',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'last_hit_at' => 'datetime',
            'throttled' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
