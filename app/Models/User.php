<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable, SoftDeletes, HasRoles;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'must_change_password',
        'organization_id',
        'school_id',
        'campus_id',
        'name',
        'email',
        'password',
        'phone',
        'avatar_path',
        'status',
        'last_login_at',
        'two_factor_secret',
        'two_factor_enabled',
        'two_factor_confirmed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'must_change_password' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            // Phase 7: the TOTP secret is encrypted at rest (Laravel
            // `encrypted` cast, APP_KEY). Never store or log it plaintext.
            'two_factor_secret' => 'encrypted',
            'password' => 'hashed',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Phase 1-compatible permission check, now backed by Spatie. Returns
     * false (never throws) when the permission is not registered.
     */
    public function hasPermission(string $permission): bool
    {
        try {
            return $this->can($permission);
        } catch (\Throwable) {
            return false;
        }
    }

    /** Backed by Spatie HasRoles::hasRole (accepts name or slug via lookup). */
    public function hasRoleName(string $role): bool
    {
        return $this->hasRole($role)
            || $this->roles->contains('slug', \Illuminate\Support\Str::slug($role));
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function employeeProfiles(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function sectionsAsClassTeacher(): HasMany
    {
        return $this->hasMany(Section::class, 'class_teacher_user_id');
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class)->latest();
    }

    public function parentGuardians(): HasMany
    {
        return $this->hasMany(ParentGuardian::class);
    }

    /** Students linked to this user through their parent/guardian profile(s). */
    public function linkedStudentIds(): array
    {
        if (! $this->hasRoleName('Parent/Guardian')) {
            return [];
        }

        return ParentGuardian::where('user_id', $this->id)
            ->with('students:id')
            ->get()
            ->flatMap(fn ($g) => $g->students->pluck('id'))
            ->unique()->values()->all();
    }
}
