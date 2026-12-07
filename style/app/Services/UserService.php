<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserService
{
    /**
     * Create a new user with role and temporary password.
     */
    public function createUser(array $validated): array
    {
        $temporaryPassword = $validated['temporary_password'] ?? Str::random(10);

        $user = User::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($temporaryPassword),
            'status' => 'ACTIVE',
        ]);

        $user->roles()->sync([$validated['role_id']]);

        return [
            'user' => $user,
            'temporary_password' => $temporaryPassword,
        ];
    }

    /**
     * Update an existing user and sync roles.
     */
    public function updateUser(User $user, array $validated): User
    {
        $user->update([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'status' => $validated['status'],
        ]);

        $user->roles()->sync([$validated['role_id']]);

        return $user;
    }

    /**
     * Delete a user and detach all roles.
     */
    public function deleteUser(User $user): void
    {
        $user->roles()->detach();
        $user->delete();
    }

    /**
     * Format a user for JSON responses.
     */
    public function formatUserResponse(User $user): array
    {
        return [
            'id' => $user->id,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->roles->first()->display_name ?? 'SIN ROL',
            'status' => $user->status,
            'created_at' => $user->created_at->format('d/m/Y h:i A'),
            'last_login_at' => $user->last_login_at
                ? $user->last_login_at->format('d/m/Y h:i A')
                : null,
        ];
    }

    /**
     * Build the query for user listing with optional filters.
     */
    public function buildQuery(?string $search = null, ?int $roleId = null): \Illuminate\Database\Eloquent\Builder
    {
        return User::query()
            ->with(['roles' => fn ($q) => $q->select('roles.id', 'roles.name')])
            ->when($search, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%{$s}%")
                    ->orWhere('last_name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            }))
            ->when($roleId, fn ($q, $id) => $q->whereHas('roles', fn ($q) => $q->where('roles.id', $id)))
            ->latest();
    }
}
