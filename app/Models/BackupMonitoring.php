<?php

namespace App\Models;

use App\Enums\OperationalLogStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupMonitoring extends Model
{
    use HasFactory;

    protected $table = 'backup_monitoring';

    protected $fillable = [
        'initiated_by',
        'backup_type',
        'storage_disk',
        'archive_path',
        'archive_size_bytes',
        'status',
        'verification_status',
        'health_status',
        'failure_message',
        'status_payload',
        'metadata',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OperationalLogStatus::class,
            'status_payload' => 'array',
            'metadata' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }
}
