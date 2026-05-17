<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class OrderItem extends Model implements Auditable
{
    /** @use HasFactory<OrderItemFactory> */
    use AuditableTrait, HasFactory, SoftDeletes;

    protected $fillable = [
        'order_id',
        'book_id',
        'quantity',
        'unit_price',
    ];

    public function order() : BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function book() : BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
