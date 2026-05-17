<?php

namespace App\Models;

use App\Enums\OperationalLogStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'filename',
        'storage_disk',
        'file_path',
        'file_format',
        'duplicate_strategy',
        'status',
        'total_rows',
        'processed_rows',
        'success_count',
        'failure_count',
        'failure_report_path',
        'failure_details',
        'metadata',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OperationalLogStatus::class,
            'failure_details' => 'array',
            'metadata' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
