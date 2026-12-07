<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login', [
            'rememberedLogin' => request()->cookie('style_login_identifier'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $loginIdentifier = $request->input('login', $request->input('email'));

        if ($request->boolean('remember')) {
            Cookie::queue(
                cookie(
                    'style_login_identifier',
                    $loginIdentifier,
                    60 * 24 * 365,
                    null,
                    null,
                    config('session.secure'),
                    false,
                    false,
                    config('session.same_site', 'lax')
                )
            );
        } else {
            Cookie::queue(Cookie::forget('style_login_identifier'));
        }

        $request->user()?->forceFill([
            'last_login_at' => now(),
        ])->save();

        return redirect()->route('admin.dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // La sesión es compartida con el guard de clientes de la tienda.
        // Regeneramos (no invalidamos) para cerrar solo el acceso admin y
        // conservar la sesión del cliente que esté abierta en el navegador.
        $request->session()->regenerate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
