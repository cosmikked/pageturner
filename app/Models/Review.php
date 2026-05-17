<?php

namespace App\Models;

use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class Review extends Model implements Auditable
{
    /** @use HasFactory<ReviewFactory> */
    use AuditableTrait, HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'book_id',
        'rating',
        'comment',
    ];

    public function customer() : BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function book() : BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    protected static function booted() {
        static::created(function (Review $review) {
            $review->book->update([
                'average_rating' => $review->book->getAverageRating()
            ]);
        });

        static::deleted(function ($review) {
        $review->book->update([
            'average_rating' => $review->book->getAverageRating()
        ]);
    });
    }
}
