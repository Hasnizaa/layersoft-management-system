<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'is_admin',
    'employee_no',
    'department',
    'phone',
    'is_active',
    'locale',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Module permissions assigned to this user.
     */
    public function modulePermissions(): HasMany
    {
        return $this->hasMany(ModuleUser::class);
    }

    /**
     * Leave balances belonging to this user.
     */
    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    /**
     * Leave requests submitted by this user.
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Claims submitted by this user.
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * Determine whether the user can access the given module.
     */
    public function canAccess(string $module): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->is_admin) {
            return true;
        }

        if ($this->relationLoaded('modulePermissions')) {
            return $this->modulePermissions
                ->contains(fn (ModuleUser $permission): bool => $permission->module === $module && $permission->can_view);
        }

        return $this->modulePermissions()
            ->where('module', $module)
            ->where('can_view', true)
            ->exists();
    }
}
