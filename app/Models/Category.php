<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class Category extends Model implements Auditable
{
    /** @use HasFactory<CategoryFactory> */
    use AuditableTrait, HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'image_url',
    ];

    public function books() : HasMany
    {
        return $this->hasMany(Book::class);
    }
}
