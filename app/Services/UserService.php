<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Paginate users with optional keyword search.
     */
    public function paginateUsers(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        $keyword = is_string($search) ? trim($search) : '';

        return User::query()
            ->when($keyword !== '', function (Builder $query) use ($keyword): void {
                $query->where(function (Builder $subQuery) use ($keyword): void {
                    $subQuery->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%")
                        ->orWhere('employee_no', 'like', "%{$keyword}%")
                        ->orWhere('department', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a new staff or admin user.
     *
     * @param  array<string, mixed>  $data
     */
    public function createUser(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'employee_no' => $data['employee_no'] ?? null,
            'department' => $data['department'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_admin' => (bool) ($data['is_admin'] ?? false),
            'is_active' => true,
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Update an existing user's profile and optional password.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateUser(User $user, array $data): User
    {
        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
            'employee_no' => $data['employee_no'] ?? null,
            'department' => $data['department'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_admin' => (bool) ($data['is_admin'] ?? false),
        ];

        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make($data['password']);
        }

        $user->update($attributes);

        return $user->refresh();
    }

    /**
     * Toggle active status for a user.
     */
    public function toggleActive(User $user): User
    {
        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        return $user->refresh();
    }
}
