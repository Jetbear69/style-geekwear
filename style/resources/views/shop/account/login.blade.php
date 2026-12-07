@extends('layouts.auth-shop')

@section('title', 'Iniciar sesión · Style Geek Wear')

@section('content')
    <div class="grid w-full max-w-5xl grid-cols-1 overflow-hidden rounded-[28px] bg-white shadow-[0_24px_80px_rgba(15,23,42,0.10)] lg:h-[800px] lg:grid-cols-2">
        {{-- Imagen lateral --}}
        <div class="relative min-h-[260px] overflow-hidden lg:min-h-full">
            <img src="{{ asset('images/shop/banner-login.jpg') }}" alt="Style Geek Wear" class="h-full w-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/20 to-transparent"></div>
            <div class="absolute inset-0 flex flex-col justify-end p-8 text-white md:p-10">
                <div class="max-w-md space-y-4 pb-2">
                    <h2 class="text-5xl sm:text-7xl font-neue font-semibold leading-tight md:text-8xl">Inicia<br>Sesión</h2>
                </div>
            </div>
        </div>

        {{-- Formulario --}}
        <div class="flex items-center justify-center bg-white px-6 py-8 md:px-10 lg:overflow-y-auto">
            <div class="w-full max-w-md">
                <div class="mb-6 flex justify-center">
                    <a href="{{ route('shop.home') }}" aria-label="Volver a la tienda">
                        <img src="{{ asset('images/logo.png') }}" alt="Style Geek Wear" class="h-28 w-auto object-contain">
                    </a>
                </div>

                <div class="mb-6 space-y-2">
                    <h1 class="font-neue text-2xl font-black tracking-tight text-shop-dark md:text-3xl text-center">Bienvenido de vuelta</h1>
                </div>

                @if(session('status'))
                    <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-teal-200 bg-teal-50 p-3.5 text-xs leading-5 text-teal-900" role="status">
                        <x-lucide-check-circle-2 class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" />
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                <a href="{{ route('shop.account.login.google') }}" class="inline-flex w-full items-center justify-center gap-2.5 rounded-3xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-shop-dark transition hover:border-shop-dark hover:shadow-sm">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.27c0-.85-.08-1.66-.22-2.45H12v4.64h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.26-2.09 3.57-5.16 3.57-8.81z"/><path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.94-2.91l-3.87-3c-1.08.72-2.45 1.15-4.07 1.15-3.13 0-5.78-2.11-6.73-4.96H1.29v3.1A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.27 14.28A7.2 7.2 0 0 1 4.89 12c0-.79.14-1.56.38-2.28v-3.1H1.29a12 12 0 0 0 0 10.76l3.98-3.1z"/><path fill="#EA4335" d="M12 4.77c1.76 0 3.35.61 4.6 1.8l3.42-3.42A11.98 11.98 0 0 0 12 0 12 12 0 0 0 1.29 6.62l3.98 3.1C6.22 6.88 8.87 4.77 12 4.77z"/></svg>
                    Continuar con Google
                </a>
                <div class="my-5 flex items-center gap-3 text-[11px] font-bold uppercase tracking-widest text-slate-400" aria-hidden="true">
                    <span class="h-px flex-1 bg-slate-200"></span> o <span class="h-px flex-1 bg-slate-200"></span>
                </div>

                <form id="shop-login-form" method="POST" action="{{ route('shop.account.login.post') }}" novalidate class="space-y-4">
                    @csrf
                    <div>
                        <label for="shop-login-email" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Correo electrónico</label>
                        <input type="email" id="shop-login-email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email" autofocus aria-describedby="shop-login-email-error" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('email') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-teal-500 focus:ring-teal-500/15' }}">
                        <p id="shop-login-email-error" @if(!$errors->has('email')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('email'){{ $message }}@enderror</p>
                    </div>

                    <div>
                        <label for="shop-login-password" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Contraseña</label>
                        <div class="relative">
                            <input type="password" id="shop-login-password" name="password" required autocomplete="current-password" aria-describedby="shop-login-password-error" class="w-full rounded-xl border bg-white px-3.5 py-2.5 pr-11 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('password') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-teal-500 focus:ring-teal-500/15' }}">
                            <button type="button" id="shop-login-toggle" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-teal-600" aria-label="Mostrar contraseña">
                                <x-lucide-eye class="h-5 w-5" />
                            </button>
                        </div>
                        <p id="shop-login-password-error" @if(!$errors->has('password')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('password'){{ $message }}@enderror</p>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label class="inline-flex cursor-pointer items-center gap-2 font-medium text-slate-600">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                            Recuérdame
                        </label>
                        <a href="{{ route('shop.account.password.request') }}" class="font-semibold text-shop-dark transition hover:text-teal-600">¿Olvidaste tu contraseña?</a>
                    </div>

                    <button type="submit" id="shop-login-submit" class="relative inline-flex w-full items-center justify-center overflow-hidden rounded-3xl border border-black bg-black px-8 py-3 text-sm font-semibold text-white transition-colors duration-300 hover:text-white disabled:cursor-not-allowed disabled:opacity-70">
                        <span class="absolute inset-0 flex items-center justify-center overflow-hidden"><span id="shop-login-submit-fill" class="aspect-square w-full rounded-full bg-teal-500 transition-transform duration-300 ease-out translate-y-full"></span></span>
                        <span class="relative z-10" id="shop-login-submit-label">Iniciar sesión</span>
                    </button>
                </form>

                <p class="mt-5 text-center text-xs text-slate-500">¿Aún no tienes cuenta? <a href="{{ route('shop.account.register') }}" class="font-bold text-shop-dark underline transition hover:text-teal-600">Regístrate aquí</a></p>
            </div>
        </div>
    </div>
@endsection
