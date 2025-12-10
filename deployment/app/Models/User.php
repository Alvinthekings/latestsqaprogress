<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'username',
        'password',
        'phone',
        'date_of_birth',
        'gender',
        'address',
        'city',
        'zip_code',
        'occupation',
        'monthly_income',
        'initial_deposit',
        'is_admin',
        'admin_since',
        'admin_role',
        'last_login_at',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'admin_since' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Get the accounts for the user.
     */
    public function accounts()
    {
        return $this->hasMany(Account::class);
    }

    /**
     * Get the primary account for the user (singular relationship for convenience).
     */
    public function account()
    {
        return $this->hasOne(Account::class)->where('status', 'active');
    }

    /**
     * Get the primary active account for the user.
     */
    public function getPrimaryActiveAccount()
    {
        // Return primary active account (savings first, then checking, then any active)
        return $this->accounts()
            ->where('status', 'active')
            ->orderByRaw("CASE WHEN account_type = 'savings' THEN 1 WHEN account_type = 'checking' THEN 2 ELSE 3 END")
            ->first();
    }

    /**
     * Get the primary account for the user.
     */
    public function primaryAccount()
    {
        return $this->accounts()->where('account_type', 'savings')->first();
    }

    /**
     * Check if user is an admin
     */
    public function isAdmin(): bool
    {
        return $this->is_admin;
    }

    /**
     * Check if user is a super admin
     */
    public function isSuperAdmin(): bool
    {
        return $this->is_admin && $this->admin_role === 'super_admin';
    }

    /**
     * Check if user is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if user is suspended
     */
    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    /**
     * Check if user is banned
     */
    public function isBanned(): bool
    {
        return $this->status === 'banned';
    }

    /**
     * Make user an admin
     */
    public function makeAdmin(string $role = 'admin'): void
    {
        $this->update([
            'is_admin' => true,
            'admin_since' => now(),
            'admin_role' => $role
        ]);
    }

    /**
     * Remove admin privileges
     */
    public function removeAdmin(): void
    {
        $this->update([
            'is_admin' => false,
            'admin_since' => null,
            'admin_role' => null
        ]);
    }

    /**
     * Suspend user account
     */
    public function suspend(): void
    {
        $this->update(['status' => 'suspended']);
    }

    /**
     * Unsuspend user account
     */
    public function unsuspend(): void
    {
        $this->update(['status' => 'active']);
    }

    /**
     * Ban user account
     */
    public function ban(): void
    {
        $this->update(['status' => 'banned']);
    }

    /**
     * Update last login timestamp
     */
    public function updateLastLogin(): void
    {
        $this->update(['last_login_at' => now()]);
    }

    /**
     * Get formatted admin role
     */
    public function getFormattedAdminRoleAttribute(): string
    {
        return match($this->admin_role) {
            'super_admin' => 'Super Admin',
            'admin' => 'Administrator',
            'moderator' => 'Moderator',
            default => 'User'
        };
    }

    /**
     * Get formatted status
     */
    public function getFormattedStatusAttribute(): string
    {
        return match($this->status) {
            'active' => 'Active',
            'suspended' => 'Suspended',
            'banned' => 'Banned',
            default => 'Unknown'
        };
    }

    /**
     * Scope for admin users only
     */
    public function scopeAdmins($query)
    {
        return $query->where('is_admin', true);
    }

    /**
     * Scope for active users only
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for suspended users only
     */
    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }


}
