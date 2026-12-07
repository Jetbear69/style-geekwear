<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CustomerLoginRequest;
use App\Http\Requests\Shop\CustomerRegisterRequest;
use App\Models\Customer;
use App\Services\Shop\CustomerAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

class AccountController extends Controller
{
    public function __construct(
        private readonly CustomerAuthService $authService
    ) {}

    public function login(): View
    {
        return view('shop.account.login');
    }

    public function doLogin(CustomerLoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Recuperar el carrito que el cliente dejó guardado en su cuenta.
        $this->authService->restoreCart($request);

        $request->session()->regenerate();

        return redirect()->intended($this->authService->redirectTarget($request));
    }

    /**
     * Inicio con Google (requiere laravel/socialite + credenciales OAuth en .env).
     */
    public function redirectToGoogle(): RedirectResponse
    {
        abort_unless(class_exists(Socialite::class), 501, 'Login con Google pendiente de configuración (laravel/socialite).');

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        abort_unless(class_exists(Socialite::class), 501, 'Login con Google pendiente de configuración (laravel/socialite).');

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Laravel\Socialite\Two\InvalidStateException $e) {
            return redirect()
                ->route('shop.account.login')
                ->withErrors(['email' => 'La sesión de Google expiró. Inténtalo de nuevo.']);
        }

        $email = strtolower((string) $googleUser->getEmail());

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()
                ->route('shop.account.login')
                ->withErrors(['email' => 'Google no compartió un correo válido. Revisa los permisos de la cuenta.']);
        }

        $fullName = trim((string) $googleUser->getName());
        $firstName = strtok($fullName, ' ') ?: 'Cliente';
        $lastName = trim(strstr($fullName, ' ') ?: '');

        // Email previamente borrado (soft delete): no revivir la cuenta.
        if (Customer::withTrashed()->where('email', $email)->whereNotNull('deleted_at')->exists()) {
            return redirect()
                ->route('shop.account.login')
                ->withErrors(['email' => 'Esa cuenta fue desactivada. Contáctanos por WhatsApp.']);
        }

        $customer = Customer::firstOrCreate(
            ['email' => $email],
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'google_id' => $googleUser->getId(),
                'password' => str()->random(32),
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );

        // Cuenta existente (p. ej. registrada a mano): completar datos OAuth
        // sin tocar la contraseña propia ni el estado.
        $customer->fill([
            'google_id' => $customer->google_id ?: $googleUser->getId(),
            'email_verified_at' => $customer->email_verified_at ?: now(),
            'first_name' => $customer->first_name ?: $firstName,
            'last_name' => $customer->last_name ?: $lastName,
        ])->save();

        if ($customer->status !== 'ACTIVE') {
            return redirect()
                ->route('shop.account.login')
                ->withErrors(['email' => 'Tu cuenta está inhabilitada. Contáctanos por WhatsApp.']);
        }

        Auth::guard('customer')->login($customer, true);

        // Recuperar el carrito guardado y conservar el que venía de invitado.
        $this->authService->restoreCart($request);

        $request->session()->regenerate();

        return redirect()->intended($this->authService->redirectTarget($request));
    }

    public function register(): View
    {
        return view('shop.account.register');
    }

    public function doRegister(CustomerRegisterRequest $request): RedirectResponse
    {
        $customer = $request->createCustomer();

        Auth::guard('customer')->login($customer);

        // El carrito de invitado pasa a ser el carrito guardado de la cuenta.
        $this->authService->syncCart();

        $request->session()->regenerate();

        return redirect()->intended($this->authService->redirectTarget($request));
    }

    public function orders(): RedirectResponse
    {
        return redirect()->route('shop.account.dashboard');
    }

    public function logout(Request $request)
    {
        $this->authService->logout($request);

        return redirect('/');
    }
}
