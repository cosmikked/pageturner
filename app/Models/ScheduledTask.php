<?php

namespace App\Models;

use App\Enums\OperationalLogStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduledTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'initiated_by',
        'task_key',
        'command_name',
        'status',
        'exit_code',
        'duration_ms',
        'message',
        'error_summary',
        'run_context',
        'status_payload',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OperationalLogStatus::class,
            'run_context' => 'array',
            'status_payload' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }
}
