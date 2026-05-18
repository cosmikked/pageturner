<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditArchive extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'archive_disk',
        'archive_path',
        'manifest_path',
        'checksum',
        'row_count',
        'archived_from',
        'archived_to',
        'retention_until',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'row_count' => 'integer',
            'archived_from' => 'datetime',
            'archived_to' => 'datetime',
            'retention_until' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
