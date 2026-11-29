<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RazorpayWebhookLog extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['event_id', 'event_type', 'payload', 'signature_valid', 'processed', 'error'];

    protected function casts(): array
    {
        return ['signature_valid' => 'boolean', 'processed' => 'boolean'];
    }
}
