<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalEntry extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'school_id', 'entry_no', 'voucher_type', 'entry_date', 'narration',
        'source_type', 'source_id', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return ['entry_date' => 'date'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function totalDebitPaise(): int
    {
        return (int) $this->lines()->sum('debit_paise');
    }

    public function totalCreditPaise(): int
    {
        return (int) $this->lines()->sum('credit_paise');
    }

    public function isBalanced(): bool
    {
        return $this->totalDebitPaise() === $this->totalCreditPaise();
    }
}
