@extends('layouts.auth-shop')

@section('title', 'Nueva contraseña · Style Geek Wear')

@section('content')
    <div class="grid w-full max-w-5xl grid-cols-1 overflow-hidden rounded-[28px] bg-white shadow-[0_24px_80px_rgba(15,23,42,0.10)] lg:h-[800px] lg:grid-cols-2">
        {{-- Imagen lateral --}}
        <div class="relative min-h-[260px] overflow-hidden lg:min-h-full">
            <img src="{{ asset('images/shop/banner-login.jpg') }}" alt="Style Geek Wear" class="h-full w-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/20 to-transparent"></div>
            <div class="absolute inset-0 flex flex-col justify-end p-8 text-white md:p-10">
                <div class="max-w-md space-y-4 pb-2">
                    <h2 class="text-5xl sm:text-7xl font-neue font-semibold leading-tight md:text-8xl">Cambia<br>tu Clave</h2>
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
                    <h1 class="font-neue text-2xl font-black tracking-tight text-shop-dark md:text-3xl text-center">Crea tu nueva contraseña</h1>
                    <p class="text-xs leading-5 text-slate-500">Cuenta: <strong class="text-shop-dark">{{ request('email') }}</strong></p>
                </div>

                <form id="shop-reset-form" method="POST" action="{{ route('shop.account.password.store') }}" novalidate class="space-y-4">
                    @csrf
                    <input type="hidden" name="token" value="{{ request('token') }}">
                    <input type="hidden" name="email" value="{{ request('email') }}">

                    <div>
                        <label for="shop-reset-password" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Nueva contraseña</label>
                        <div class="relative">
                            <input type="password" id="shop-reset-password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="shop-reset-password-error" class="w-full rounded-xl border bg-white px-3.5 py-2.5 pr-11 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('password') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-teal-500 focus:ring-teal-500/15' }}">
                            <button type="button" id="shop-reset-toggle" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-teal-600" aria-label="Mostrar contraseña">
                                <x-lucide-eye class="h-5 w-5" />
                            </button>
                        </div>
                        <p id="shop-reset-password-error" @if(!$errors->has('password')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('password'){{ $message }}@enderror</p>
                    </div>

                    <div>
                        <label for="shop-reset-password-confirm" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Confirmar contraseña</label>
                        <div class="relative">
                            <input type="password" id="shop-reset-password-confirm" name="password_confirmation" required minlength="8" autocomplete="new-password" aria-describedby="shop-reset-confirm-error" class="w-full rounded-xl border border-[#E5E7EB] bg-white px-3.5 py-2.5 pr-11 text-sm text-shop-dark focus:border-teal-500 focus:outline-none focus:ring-4 focus:ring-teal-500/15 transition">
                            <button type="button" id="shop-reset-confirm-toggle" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-teal-600" aria-label="Mostrar confirmación">
                                <x-lucide-eye class="h-5 w-5" />
                            </button>
                        </div>
                        <p id="shop-reset-confirm-error" hidden class="mt-1.5 text-xs font-medium text-red-500"></p>
                    </div>

                    <p class="text-[11px] leading-5 text-slate-400">Mínimo 8 caracteres, combina letras y números.</p>

                    <button type="submit" id="shop-reset-submit" class="relative inline-flex w-full items-center justify-center overflow-hidden rounded-3xl border border-black bg-black px-8 py-3 text-sm font-semibold text-white transition-colors duration-300 hover:text-white disabled:cursor-not-allowed disabled:opacity-70">
                        <span class="absolute inset-0 flex items-center justify-center overflow-hidden"><span id="shop-reset-submit-fill" class="aspect-square w-full rounded-full bg-teal-500 transition-transform duration-300 ease-out translate-y-full"></span></span>
                        <span class="relative z-10" id="shop-reset-submit-label">Restablecer contraseña</span>
                    </button>
                    {{-- Error de enlace/token (caducado o inválido): debajo del formulario. --}}
                    @error('email')
                        <p class="text-xs font-medium text-red-500">{{ $message }}</p>
                    @enderror
                    @error('token')
                        <p class="text-xs font-medium text-red-500">{{ $message }}</p>
                    @enderror
                </form>

                <p class="mt-5 text-center text-xs text-slate-500">¿No solicitaste esto? <a href="{{ route('shop.home') }}" class="font-bold text-shop-dark underline transition hover:text-teal-600">Volver a la tienda</a></p>
            </div>
        </div>
    </div>
@endsection
