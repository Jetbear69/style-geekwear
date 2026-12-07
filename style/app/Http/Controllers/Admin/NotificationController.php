<?php

namespace App\Http\Controllers\Admin;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    /**
     * Retorna las notificaciones activas del usuario autenticado
     * (no resueltas, ordenadas por fecha descendente).
     *
     * GET /api/notifications
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $notifications = Notification::whereHas('users', function ($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->whereNull('resolved_at');
            })
            ->with(['users' => function ($q) use ($userId) {
                $q->where('user_id', $userId);
            }])
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(fn($n) => [
                'id'         => $n->id,
                'type'       => $n->type,
                'title'      => $n->title,
                'message'    => $n->message,
                'data'       => $n->data,
                'read_at'    => $n->users->first()?->pivot->read_at,
                'resolved_at' => $n->users->first()?->pivot->resolved_at,
                'created_at' => $n->created_at,
                'time_ago'   => $n->created_at->diffForHumans(),
            ]);

        return response()->json([
            'notifications' => $notifications,
        ]);
    }

    /**
     * Retorna el conteo de notificaciones activas (no resueltas) del usuario autenticado.
     * Incluye tanto no leídas como leídas que aún no se resolvieron.
     *
     * GET /api/notifications/count
     */
    public function count(Request $request): JsonResponse
    {
        $count = Notification::activeForUser($request->user()->id)->count();

        return response()->json(['count' => $count]);
    }

    /**
     * Marca una notificación como leída para el usuario autenticado.
     *
     * POST /api/notifications/{id}/read
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return response()->json(['message' => 'Notificación no encontrada'], 404);
        }

        $notification->markAsReadForUser($request->user()->id);

        return response()->json(['message' => 'Notificación marcada como leída']);
    }

    /**
     * Retorna la URL de redirección para una notificación de inventario.
     * La notificación se marca como leída al hacer click.
     *
     * POST /api/notifications/{id}/click
     */
    public function click(Request $request, int $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return response()->json(['message' => 'Notificación no encontrada'], 404);
        }

        // Marcar como leída
        $notification->markAsReadForUser($request->user()->id);

        // Determinar URL de redirección (data.url para tipos nuevos; inventario por compatibilidad)
        $url = $notification->data['url'] ?? null;

        if (! $url) {
            $productId = $notification->data['product_id'] ?? null;
            $url = '/inventory' . ($productId ? '?open_edit=' . $productId : '');
        }

        return response()->json(['url' => $url]);
    }
}
