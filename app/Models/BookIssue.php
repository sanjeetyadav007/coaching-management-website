<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookIssue extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id',
        'book_id',
        'library_member_id',
        'student_id',
        'issue_date',
        'due_date',
        'return_date',
        'status',
        'fine_paise',
        'renewed_count',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'return_date' => 'date',
            'fine_paise' => 'integer',
            'renewed_count' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsto(School::class, 'school_id');
    }

    public function book(): BelongsTo
    {
        return $this->belongsto(Book::class, 'book_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsto(LibraryMember::class, 'library_member_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsto(Student::class, 'student_id');
    }

}
