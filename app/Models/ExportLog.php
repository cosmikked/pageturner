<?php

namespace App\Models;

use App\Enums\OperationalLogStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'export_type',
        'file_format',
        'filters',
        'selected_columns',
        'status',
        'record_count',
        'storage_disk',
        'output_path',
        'metadata',
        'queued_at',
        'started_at',
        'finished_at',
        'downloaded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OperationalLogStatus::class,
            'filters' => 'array',
            'selected_columns' => 'array',
            'metadata' => 'array',
            'queued_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'downloaded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
