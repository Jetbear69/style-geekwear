<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'roles';

    protected $fillable = [
        'name',
        'description'
    ];

    public $timestamps = false;

    /**
     * Nombre legible del rol en español.
     */
    public function getDisplayNameAttribute(): string
    {
        return config('roles.display_names.' . $this->name, $this->name);
    }

    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'user_roles',
            'role_id',
            'user_id'
        )->withPivot('assigned_at');
    }
}

