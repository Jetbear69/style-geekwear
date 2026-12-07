<?php

namespace App\Models;

use Illuminate\Auth\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    protected $table = 'users';

    protected $fillable = [
        'first_name',
        'last_name',
        'username',
        'email',
        'password',
        'phone',
        'profile_photo',
        'status',
        'remember_token'
    ];

    protected $hidden = [
        'password',
        'remember_token'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'last_login_at' => 'datetime'
    ];

    protected $appends = [
        'full_name',
        'profile_photo_url',
    ];

    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? '')) ?: ($this->username ?? $this->email ?? 'Usuario');
    }

    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'user_roles',
            'user_id',
            'role_id'
        )->withPivot('assigned_at');
    }

    public function hasRole($role)
    {
        return $this->roles()->where('name', $role)->exists();
    }

    public function fullName(): Attribute
    {
        return Attribute::get(function (): string {
            $fullName = trim(implode(' ', array_filter([
                $this->first_name,
                $this->last_name,
            ])));

            return $fullName !== ''
                ? $fullName
                : ($this->username ?? $this->email ?? 'Usuario');
        });
    }

    public function profilePhotoUrl(): Attribute
    {
        return Attribute::get(function (): string {
            $photo = $this->profile_photo;

            if (!$photo) {
                return asset('images/default-avatar.jpg');
            }

            if (is_string($photo) && str_starts_with($photo, 'profile-photos/')) {
                return asset('storage/' . $photo);
            }

            return asset('images/default-avatar.jpg');
        });
    }
}
