<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageTemplate extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const CATEGORIES = ['announcement', 'circular', 'notice', 'fee', 'exam', 'attendance', 'general'];

    public const CHANNELS = ['in_app', 'email', 'sms', 'whatsapp', 'push'];

    protected $fillable = ['school_id', 'name', 'category', 'channel', 'subject', 'body', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** Render {placeholders} from a context array. */
    public function render(?string $text, array $context = []): string
    {
        $text ??= '';
        $replacements = [];
        foreach ($context as $key => $value) {
            $replacements['{'.$key.'}'] = (string) $value;
        }

        return strtr($text, $replacements);
    }
}
