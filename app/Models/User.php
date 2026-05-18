<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class User extends Authenticatable implements Auditable, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use AuditableTrait, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $auditExclude = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    public function importLogs()
    {
        return $this->hasMany(ImportLog::class);
    }

    public function exportLogs()
    {
        return $this->hasMany(ExportLog::class);
    }

    public function bookViewHistories()
    {
        return $this->hasMany(BookViewHistory::class);
    }

    public function initiatedScheduledTasks()
    {
        return $this->hasMany(ScheduledTask::class, 'initiated_by');
    }

    public function initiatedBackups()
    {
        return $this->hasMany(BackupMonitoring::class, 'initiated_by');
    }

    public function apiRateLimits()
    {
        return $this->hasMany(ApiRateLimit::class);
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }
}
