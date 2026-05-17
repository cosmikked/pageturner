<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class Order extends Model implements Auditable
{
    /** @use HasFactory<OrderFactory> */
    use AuditableTrait, HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'total_amount',
        'status',
        'street',
        'baranggay',
        'city',
        'province',
        'country',
        'postal_code',
        'reference_number',
        'item_count'
    ];

    protected function address() : Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFullAddress(),
        );
    }

    public function customer() : BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function orderItems() : HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getFullAddress(): string
    {
        return implode(', ', array_filter([
            $this->street,
            $this->baranggay,
            $this->city,
            $this->province,
            $this->country,
            $this->postal_code,
        ]));
    }

    public function getStatusBadgeClass(): string
    {
        return match($this->status) {
            'pending' => 'badge-warning',
            'processing' => 'badge-info',
            'shipped' => 'badge-primary',
            'completed' => 'badge-success',
            'cancelled' => 'badge-error',
            default => 'badge-neutral',
        };
    }

    public function getStatusLabel(): string
    {
        return ucfirst($this->status);
    }
}
