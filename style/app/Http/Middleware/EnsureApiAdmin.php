<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->status !== 'ACTIVE' || ! $user->hasRole('ADMIN')) {
            abort(403, 'Esta aplicación está disponible solo para administradores activos.');
        }

        return $next($request);
    }
}
