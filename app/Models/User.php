<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const SUPPORTED_LOCALES = ['en', 'ur', 'pa', 'sd'];

    public const RTL_LOCALES = ['ur', 'pa', 'sd'];

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'location_id', 'house_no',
        'designation', 'is_approved', 'approved_at', 'approved_by',
        'can_submit_duplicates', 'is_active', 'locale', 'last_login_at', 'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_approved' => 'boolean',
            'is_active' => 'boolean',
            'can_submit_duplicates' => 'boolean',
        ];
    }

    /* ----------------------------------------------------------------- Roles */

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff;
    }

    public function isResident(): bool
    {
        return $this->role === UserRole::Resident;
    }

    public function hasRole(string|UserRole ...$roles): bool
    {
        foreach ($roles as $role) {
            $value = $role instanceof UserRole ? $role : UserRole::tryFrom($role);
            if ($value === $this->role) {
                return true;
            }
        }

        return false;
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            UserRole::Admin => 'admin.dashboard',
            UserRole::Staff => 'staff.dashboard',
            default => 'resident.dashboard',
        };
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $initials = mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1);

        return mb_strtoupper($initials ?: '?');
    }

    public function unitLabel(): ?string
    {
        if (! $this->location && ! $this->house_no) {
            return null;
        }

        return trim(($this->location?->name ?? '').' · '.($this->house_no ?? ''), ' ·');
    }

    /* ------------------------------------------------------------- Relations */

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function assignedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'assigned_to');
    }

    public function feedbackReceived(): HasMany
    {
        return $this->hasMany(Feedback::class, 'staff_id');
    }

    /* ---------------------------------------------------------------- Scopes */

    public function scopeRole(Builder $query, UserRole $role): Builder
    {
        return $query->where('role', $role->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeActiveStaff(Builder $query): Builder
    {
        return $query->role(UserRole::Staff)->active();
    }

    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->role(UserRole::Resident)->where('is_approved', false)->where('is_active', true);
    }

    public function openTaskCount(): int
    {
        return $this->assignedComplaints()->whereIn('status', ComplaintStatus::activeValues())->count();
    }
}
