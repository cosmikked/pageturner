<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use OwenIt\Auditing\Models\Audit as BaseAudit;

class Audit extends BaseAudit
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_type',
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'url',
        'ip_address',
        'user_agent',
        'tags',
        'metadata',
        'checksum',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'metadata' => 'array',
        ]);
    }

    protected static function booted(): void
    {
        static::creating(function (self $audit): void {
            app(\App\Services\AuditTrailService::class)->prepareForPersistence($audit);
        });

        static::created(function (self $audit): void {
            app(\App\Services\AuditTrailService::class)->handlePersisted($audit);
        });

        static::updating(function (): void {
            throw new \RuntimeException('Audit rows are append-only and cannot be updated.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
