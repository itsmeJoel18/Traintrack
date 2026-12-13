<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'status',
        'phone',
        'avatar_path',
        'last_login_at',
        'deactivated_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function applicant(): HasOne
    {
        return $this->hasOne(Applicant::class);
    }

    public function traineeProfile(): HasOne
    {
        return $this->hasOne(TraineeProfile::class);
    }

    public function trainer(): HasOne
    {
        return $this->hasOne(Trainer::class);
    }

    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class)->latest();
    }

    public function unreadNotificationsCount(): int
    {
        return $this->userNotifications()->where('is_read', false)->count();
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'Active';
    }

    public function hasRole(string|array $slugs): bool
    {
        $roleSlug = $this->role?->slug;
        if (! $roleSlug) {
            return false;
        }
        $slugs = is_array($slugs) ? $slugs : [$slugs];

        return in_array($roleSlug, $slugs, true);
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        return $this->role?->permissions()->where('slug', $permissionSlug)->exists() ?? false;
    }

    public function dashboardRoute(): string
    {
        return match ($this->role?->slug) {
            'admin' => route('admin.dashboard'),
            'management' => route('management.dashboard'),
            'staff' => route('staff.dashboard'),
            'trainee' => route('trainee.dashboard'),
            default => route('applicant.dashboard'),
        };
    }
}
