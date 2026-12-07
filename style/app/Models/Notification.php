<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Notification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    protected $fillable = [
        'type',
        'title',
        'message',
        'data',
    ];

    protected $casts = [
        'data'       => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ─── Relationships ───────────────────────────────────

    /**
     * Usuarios que reciben esta notificación (con pivote read_at / resolved_at).
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'notification_user',
            'notification_id',
            'user_id'
        )->withPivot('read_at', 'resolved_at', 'created_at');
    }

    // ─── Scopes ─────────────────────────────────────────

    /**
     * Notificaciones que aún no se han resuelto para un usuario dado.
     */
    public function scopeActiveForUser($query, int $userId)
    {
        return $query->whereHas('users', function ($q) use ($userId) {
            $q->where('user_id', $userId)
              ->whereNull('resolved_at');
        });
    }

    /**
     * Notificaciones no leídas para un usuario dado.
     */
    public function scopeUnreadForUser($query, int $userId)
    {
        return $query->whereHas('users', function ($q) use ($userId) {
            $q->where('user_id', $userId)
              ->whereNull('read_at')
              ->whereNull('resolved_at');
        });
    }

    // ─── Helpers ─────────────────────────────────────────

    /**
     * ¿Esta notificación está activa (no resuelta) para un usuario?
     */
    public function isActiveForUser(int $userId): bool
    {
        return $this->users()
            ->where('user_id', $userId)
            ->wherePivotNull('resolved_at')
            ->exists();
    }

    /**
     * Marca la notificación como leída para un usuario.
     */
    public function markAsReadForUser(int $userId): void
    {
        $this->users()->updateExistingPivot($userId, [
            'read_at' => now(),
        ]);
    }

    /**
     * Marca la notificación como resuelta para un usuario.
     */
    public function markAsResolvedForUser(int $userId): void
    {
        $this->users()->updateExistingPivot($userId, [
            'resolved_at' => now(),
        ]);
    }

    /**
     * Resuelve la notificación para todos los usuarios asignados.
     */
    public function resolveForAll(): void
    {
        $this->users()->each(function ($user) {
            if (is_null($user->pivot->resolved_at)) {
                $this->markAsResolvedForUser($user->id);
            }
        });
    }
}
