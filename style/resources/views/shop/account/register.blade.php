@extends('layouts.auth-shop')

@section('title', 'Crear cuenta · Style Geek Wear')

@section('content')
    <div class="grid w-full max-w-5xl grid-cols-1 overflow-hidden rounded-[28px] bg-white shadow-[0_24px_80px_rgba(15,23,42,0.10)] lg:h-[800px] lg:grid-cols-2">
        {{-- Imagen lateral --}}
        <div class="relative min-h-[260px] overflow-hidden lg:min-h-full">
            <img src="{{ asset('images/shop/banner-login.jpg') }}" alt="Style Geek Wear" class="h-full w-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/20 to-transparent"></div>
            <div class="absolute inset-0 flex flex-col justify-end p-8 text-white md:p-10">
                <div class="max-w-md space-y-4 pb-2">
                    <h2 class="text-5xl sm:text-7xl font-neue font-semibold leading-tight md:text-8xl">Únete a Nosotros</h2>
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
                    <h1 class="font-neue text-2xl font-black tracking-tight text-shop-dark md:text-3xl text-center">Regístrate gratis</h1>
                </div>

                <a href="{{ route('shop.account.login.google') }}" class="inline-flex w-full items-center justify-center gap-2.5 rounded-3xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-shop-dark transition hover:border-shop-dark hover:shadow-sm">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.27c0-.85-.08-1.66-.22-2.45H12v4.64h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.26-2.09 3.57-5.16 3.57-8.81z"/><path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.94-2.91l-3.87-3c-1.08.72-2.45 1.15-4.07 1.15-3.13 0-5.78-2.11-6.73-4.96H1.29v3.1A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.27 14.28A7.2 7.2 0 0 1 4.89 12c0-.79.14-1.56.38-2.28v-3.1H1.29a12 12 0 0 0 0 10.76l3.98-3.1z"/><path fill="#EA4335" d="M12 4.77c1.76 0 3.35.61 4.6 1.8l3.42-3.42A11.98 11.98 0 0 0 12 0 12 12 0 0 0 1.29 6.62l3.98 3.1C6.22 6.88 8.87 4.77 12 4.77z"/></svg>
                    Registrarse con Google
                </a>
                <div class="my-5 flex items-center gap-3 text-[11px] font-bold uppercase tracking-widest text-slate-400" aria-hidden="true">
                    <span class="h-px flex-1 bg-slate-200"></span> o <span class="h-px flex-1 bg-slate-200"></span>
                </div>

                <form id="shop-register-form" method="POST" action="{{ route('shop.account.register.post') }}" novalidate class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="shop-register-first" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Nombres</label>
                            <input type="text" id="shop-register-first" name="first_name" value="{{ old('first_name') }}" required minlength="2" maxlength="100" autocomplete="given-name" autofocus aria-describedby="shop-register-first-error" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('first_name') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-teal-500 focus:ring-teal-500/15' }}">
                            <p id="shop-register-first-error" @if(!$errors->has('first_name')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('first_name'){{ $message }}@enderror</p>
                        </div>
                        <div>
                            <label for="shop-register-last" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Apellidos</label>
                            <input type="text" id="shop-register-last" name="last_name" value="{{ old('last_name') }}" required minlength="2" maxlength="100" autocomplete="family-name" aria-describedby="shop-register-last-error" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('last_name') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-teal-500 focus:ring-teal-500/15' }}">
                            <p id="shop-register-last-error" @if(!$errors->has('last_name')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('last_name'){{ $message }}@enderror</p>
                        </div>
                    </div>

                    <div>
                        <label for="shop-register-email" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Correo electrónico</label>
                        <input type="email" id="shop-register-email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email" aria-describedby="shop-register-email-error" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('email') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-teal-500 focus:ring-teal-500/15' }}">
                        <p id="shop-register-email-error" @if(!$errors->has('email')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('email'){{ $message }}@enderror</p>
                    </div>

                    <div>
                        <label for="shop-register-password" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Contraseña</label>
                        <div class="relative">
                            <input type="password" id="shop-register-password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="shop-register-password-error" class="w-full rounded-xl border bg-white px-3.5 py-2.5 pr-11 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('password') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-teal-500 focus:ring-teal-500/15' }}">
                            <button type="button" id="shop-register-toggle" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-teal-600" aria-label="Mostrar contraseña">
                                <x-lucide-eye class="h-5 w-5" />
                            </button>
                        </div>
                        <p id="shop-register-password-error" @if(!$errors->has('password')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('password'){{ $message }}@enderror</p>
                    </div>

                    <div>
                        <label for="shop-register-password-confirm" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Confirmar contraseña</label>
                        <div class="relative">
                            <input type="password" id="shop-register-password-confirm" name="password_confirmation" required minlength="8" autocomplete="new-password" aria-describedby="shop-register-confirm-error" class="w-full rounded-xl border border-[#E5E7EB] bg-white px-3.5 py-2.5 pr-11 text-sm text-shop-dark focus:border-teal-500 focus:outline-none focus:ring-4 focus:ring-teal-500/15 transition">
                            <button type="button" id="shop-register-confirm-toggle" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-teal-600" aria-label="Mostrar confirmación">
                                <x-lucide-eye class="h-5 w-5" />
                            </button>
                        </div>
                        <p id="shop-register-confirm-error" hidden class="mt-1.5 text-xs font-medium text-red-500"></p>
                    </div>

                    <label class="flex cursor-pointer items-start gap-2.5 text-xs leading-5 text-slate-600">
                        <input type="checkbox" id="shop-register-terms" required class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                        <span>Acepto los <button type="button" data-legal-modal="terms" class="font-bold text-shop-dark underline transition hover:text-teal-600">términos</button> y la <button type="button" data-legal-modal="privacy" class="font-bold text-shop-dark underline transition hover:text-teal-600">política de privacidad</button> de Style Geek Wear.</span>
                    </label>
                    <p id="shop-register-terms-error" hidden class="text-xs font-medium text-red-500">Debes aceptar los términos para continuar.</p>

                    <button type="submit" id="shop-register-submit" class="relative inline-flex w-full items-center justify-center overflow-hidden rounded-3xl border border-black bg-black px-8 py-3 text-sm font-semibold text-white transition-colors duration-300 hover:text-white disabled:cursor-not-allowed disabled:opacity-70">
                        <span class="absolute inset-0 flex items-center justify-center overflow-hidden"><span id="shop-register-submit-fill" class="aspect-square w-full rounded-full bg-teal-500 transition-transform duration-300 ease-out translate-y-full"></span></span>
                        <span class="relative z-10" id="shop-register-submit-label">Crear cuenta</span>
                    </button>
                </form>

                <p class="mt-5 text-center text-xs text-slate-500">¿Ya tienes cuenta? <a href="{{ route('shop.account.login') }}" class="font-bold text-shop-dark underline transition hover:text-teal-600">Inicia sesión</a></p>
            </div>
        </div>
    </div>

    {{-- Modal Términos y condiciones --}}
    <div id="legal-terms-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="legal-terms-title">
        <div class="flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden rounded-3xl bg-white shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-6">
                <div>
                    <h3 id="legal-terms-title" class="mt-1 font-neue text-xl font-black uppercase text-shop-dark text-center">Términos y condiciones</h3>
                </div>
                <button type="button" data-legal-close class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:border-shop-dark hover:text-shop-dark" aria-label="Cerrar términos"><x-lucide-x class="h-4 w-4" /></button>
            </div>
            <div data-legal-scroll class="space-y-4 overflow-y-auto p-6 text-xs leading-6 text-slate-600">
                <p><strong class="text-shop-dark">1. La tienda.</strong> Style Geek Wear es una tienda online peruana de polos anime y streetwear, con envíos a todo el Perú.</p>
                <p><strong class="text-shop-dark">2. Productos y stock.</strong> Los diseños, tallas y precios publicados pueden variar según disponibilidad. Si un producto se agota tras tu compra, te contactamos para cambio o devolución.</p>
                <p><strong class="text-shop-dark">3. Pedidos.</strong> El pedido queda registrado al confirmarse en el checkout. Lo preparamos cuando el pago es verificado.</p>
                <p><strong class="text-shop-dark">4. Pagos.</strong> Aceptamos Yape y Plin, además de tarjeta de crédito o débito mediante Mercado Pago. Los pagos con Yape o Plin se verifican manualmente antes del envío; los pagos con tarjeta se confirman automáticamente.</p>
                <p><strong class="text-shop-dark">5. Envíos.</strong> Express S/ 17 solo Lima Norte y Lima Centro con entrega en centros comerciales. Regular S/ 15: Lima Norte y Centro (2 a 4 días hábiles), Lima Sur por courier (3 a 4 días hábiles) y provincias por courier Shalom (3 a 7 días hábiles).</p>
                <p><strong class="text-shop-dark">6. Cambios y devoluciones.</strong> Por higiene, solo se aceptan cambios por talla o defecto de fábrica dentro de los 7 días, con prenda sin uso y etiqueta. Escríbenos con tu número de pedido y fotos.</p>
                <p><strong class="text-shop-dark">7. Cuenta.</strong> Eres responsable de tu contraseña y de mantener tus datos actualizados. No compartas tu cuenta.</p>
                <p><strong class="text-shop-dark">8. Contacto.</strong> Consultas por el formulario de contacto o WhatsApp de la tienda en horario de atención.</p>
                <p class="rounded-xl bg-shop-bg p-3 text-[11px] text-slate-500">Este es un resumen. Puedes leer la versión completa en la página <a href="{{ route('shop.terms') }}" class="font-bold text-shop-dark underline transition hover:text-teal-600">Términos y condiciones</a>.</p>
            </div>
            <div class="border-t border-slate-100 p-4">
                <p data-legal-hint class="mb-2 text-center text-[11px] font-medium text-slate-400">Lee hasta el final para cerrar.</p>
                <button type="button" data-legal-accept class="relative inline-flex w-full items-center justify-center overflow-hidden rounded-3xl border border-black bg-black px-6 py-3 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-40" disabled>Entendido, cerrar</button>
            </div>
        </div>
    </div>

    {{-- Modal Política de privacidad --}}
    <div id="legal-privacy-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="legal-privacy-title">
        <div class="flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden rounded-3xl bg-white shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-6">
                <div>
                    <h3 id="legal-privacy-title" class="mt-1 font-neue text-xl font-black uppercase text-shop-dark text-center">Política de privacidad</h3>
                </div>
                <button type="button" data-legal-close class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:border-shop-dark hover:text-shop-dark" aria-label="Cerrar privacidad"><x-lucide-x class="h-4 w-4" /></button>
            </div>
            <div data-legal-scroll class="space-y-4 overflow-y-auto p-6 text-xs leading-6 text-slate-600">
                <p><strong class="text-shop-dark">1. Datos que recogemos.</strong> Nombre, apellidos, correo, celular, DNI (para comprobantes), direcciones de entrega y detalle de tus pedidos.</p>
                <p><strong class="text-shop-dark">2. Para qué los usamos.</strong> Crear tu cuenta, procesar y enviar pedidos, validar pagos, avisarte del estado de compra y mejorar la tienda. No vendemos tus datos.</p>
                <p><strong class="text-shop-dark">3. Base legal.</strong> Tu consentimiento al registrarte y comprar, conforme a la Ley N.º 29733 de Protección de Datos Personales del Perú.</p>
                <p><strong class="text-shop-dark">4. Con quién los compartimos.</strong> Solo con el courier (Shalom) para el envío y pasarelas de pago para procesarlo. Nada más.</p>
                <p><strong class="text-shop-dark">5. Tus derechos (ARCO).</strong> Puedes pedir acceso, rectificación, cancelación u oposición de tus datos escribiendo a la tienda con tu DNI. Respondemos en los plazos de ley.</p>
                <p><strong class="text-shop-dark">6. Seguridad.</strong> Contraseñas cifradas, sesiones protegidas y acceso restringido al panel administrativo.</p>
                <p><strong class="text-shop-dark">7. Cookies.</strong> Usamos cookies esenciales de sesión y carrito. Puedes desactivarlas, pero la tienda no funcionará correctamente.</p>
                <p><strong class="text-shop-dark">8. Conservación.</strong> Guardamos tus datos mientras tu cuenta esté activa y por los plazos tributarios exigidos en Perú.</p>
                <p class="rounded-xl bg-shop-bg p-3 text-[11px] text-slate-500">Este es un resumen. Puedes leer la versión completa en la página <a href="{{ route('shop.privacy') }}" class="font-bold text-shop-dark underline transition hover:text-teal-600">Política de privacidad</a>.</p>
            </div>
            <div class="border-t border-slate-100 p-4">
                <p data-legal-hint class="mb-2 text-center text-[11px] font-medium text-slate-400">Lee hasta el final para cerrar.</p>
                <button type="button" data-legal-accept class="relative inline-flex w-full items-center justify-center overflow-hidden rounded-3xl border border-black bg-black px-6 py-3 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-40" disabled>Entendido, cerrar</button>
            </div>
        </div>
    </div>
@endsection
