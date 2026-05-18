<?php

namespace App\Models;

use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class Book extends Model implements Auditable
{
    /** @use HasFactory<BookFactory> */
    use AuditableTrait, HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'title',
        'isbn',
        'price',
        'stock_quantity',
        'description',
        'cover_image_url',
        'author',
        'publication_year',
    ];

    public function category() : BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems() : HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews() : HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function viewHistories() : HasMany
    {
        return $this->hasMany(BookViewHistory::class);
    }

    public function getAverageRating(): float
    {
        $average = $this->reviews()->avg('rating');
        return $average ? round($average, 2) : 0;
    }
}
