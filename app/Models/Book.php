<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'book_category_id',
        'title',
        'isbn',
        'author',
        'publisher',
        'edition',
        'published_year',
        'total_copies',
        'available_copies',
        'shelf_location',
        'price_paise',
    ];

    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'total_copies' => 'integer',
            'available_copies' => 'integer',
            'price_paise' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsto(BookCategory::class, 'book_category_id');
    }

    public function issues(): HasMany
    {
        return $this->hasmany(BookIssue::class, 'book_id');
    }

}
