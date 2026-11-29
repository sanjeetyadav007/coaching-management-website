<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Spatie permission on the Phase 1 `permissions` table (UUID ids).
 * Extra columns (slug, module, action, description) are kept; the permission
 * name used by Spatie/Gates is the slug, e.g. `students.view`.
 */
class Permission extends SpatiePermission
{
    use HasUuids, SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'name', 'slug', 'guard_name', 'module', 'action', 'description',
    ];
}
