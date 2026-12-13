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
        return in_array($this->status, [1, '1', 'Active', true], true);
    }

    public function notifyAdministratorsOfDeactivationAttempt(): void
    {
        $administrators = static::whereHas('role', fn ($query) => $query->where('slug', 'admin'))
            ->where(fn ($query) => $query->whereIn('status', ['1', 'Active']))
            ->get();

        foreach ($administrators as $administrator) {
            $notificationExists = $administrator->userNotifications()
                ->where('title', 'Inactive account access attempt')
                ->where('is_read', false)
                ->where('message', 'like', '%'."{$this->email}".'%')
                ->exists();

            if (! $notificationExists) {
                $administrator->userNotifications()->create([
                    'title' => 'Inactive account access attempt',
                    'message' => "{$this->name} ({$this->email}) attempted to access a deactivated account and should be reviewed for reactivation.",
                    'type' => 'warning',
                    'link' => '/admin/users',
                ]);
            }
        }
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
