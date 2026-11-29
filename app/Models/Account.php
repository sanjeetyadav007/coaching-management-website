<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const TYPES = ['asset', 'liability', 'income', 'expense', 'equity'];

    protected $fillable = [
        'school_id', 'code', 'name', 'type', 'parent_id', 'is_cash', 'is_bank',
        'opening_balance_paise', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_cash' => 'boolean',
            'is_bank' => 'boolean',
            'opening_balance_paise' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    /** Net balance in paise: debits - credits + opening (asset/expense normal debit). */
    public function balancePaise(): int
    {
        $debits = (int) $this->journalLines()->sum('debit_paise');
        $credits = (int) $this->journalLines()->sum('credit_paise');
        $net = in_array($this->type, ['asset', 'expense'], true)
            ? $debits - $credits
            : $credits - $debits;

        return (int) $this->opening_balance_paise + $net;
    }
}
