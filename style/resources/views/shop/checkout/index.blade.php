@extends('layouts.shop')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-14 lg:px-8">
        <div class="mx-auto mb-11">
            <h1 class="font-neue text-4xl font-black uppercase leading-[0.95] text-shop-dark sm:text-5xl md:text-6xl">Checkout</h1>
        </div>

        {{-- Stepper --}}
        <ol class="mx-auto mt-11 mb-11 flex max-w-4xl items-center gap-2 sm:gap-3" aria-label="Progreso de compra">
            <li class="flex items-center gap-2">
                <a href="{{ route('cart.index') }}" class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-teal-500 text-xs font-bold text-white" aria-label="Volver al carrito"><x-lucide-check class="h-4 w-4" /></a>
                <a href="{{ route('cart.index') }}" class="text-xs font-bold uppercase tracking-wide text-shop-dark hover:text-teal-600">Carrito</a>
            </li>
            <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
            <li class="flex items-center gap-2">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-shop-dark text-xs font-bold text-white" aria-current="step">2</span>
                <span class="text-xs font-bold uppercase tracking-wide text-shop-dark">Checkout</span>
            </li>
            <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
            <li class="flex items-center gap-2">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-slate-300 text-xs font-bold text-slate-400">3</span>
                <span class="text-xs font-bold uppercase tracking-wide text-slate-400">Confirmación</span>
            </li>
        </ol>

        @if(!empty($stockNotice))
            <div class="mx-auto mt-8 max-w-4xl rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 lg:max-w-7xl">
                <p class="font-bold">Ajustamos tu carrito al stock disponible</p>
                <p class="mt-1 text-xs leading-5">{{ $stockNotice }}</p>
            </div>
        @endif

        @if(count($items) === 0)
            <div class="mx-auto mt-8 max-w-4xl rounded-xl border border-gray-100 bg-white p-10 text-center shadow-sm sm:p-14">
                <span class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-full bg-shop-bg text-shop-dark"><x-lucide-shopping-cart class="h-6 w-6" /></span>
                <h2 class="mt-4 font-neue text-2xl font-black uppercase text-shop-dark">Tu carrito está vacío</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-gray-600">Agrega productos antes de pasar al checkout.</p>
                <a href="{{ route('shop.products.index') }}" class="mt-6 inline-flex items-center justify-center rounded-3xl border border-black bg-teal-500 px-8 py-3 text-sm font-semibold text-white transition hover:text-white">Ver catálogo</a>
            </div>
        @else
            @if($errors->any())
                <div class="mx-auto mt-8 max-w-4xl rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700 lg:max-w-7xl">
                    <p class="font-bold">Revisa tu pedido antes de confirmar:</p>
                    <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-xs leading-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="mx-auto mt-8 flex max-w-4xl justify-start lg:max-w-7xl lg:justify-end">
                <a href="{{ route('cart.index') }}" class="group inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-shop-dark transition hover:text-purple-600 lg:w-[360px] lg:justify-left"><x-lucide-arrow-left class="h-4 w-4 text-shop-dark transition-transform duration-500 ease-out group-hover:-translate-x-1" /> Volver al carrito</a>
            </div>
            <form method="POST" action="{{ route('cart.checkout.store') }}" data-checkout-form data-orders-url="{{ route('shop.account.orders') }}">
                @csrf
                <div x-data="{ shipping: '', shippingPrice: 0, shipPoint: '{{ old('ship_point', '') }}', freeFrom: {{ number_format($freeShippingFrom, 2, '.', '') }}, payable: {{ number_format($subtotal - $discount, 2, '.', '') }}, payment: '', submitting: false, guest: {{ auth('customer')->check() ? 'false' : 'true' }} }" @submit="if (payment !== 'card') submitting = true" class="mx-auto mt-4 grid max-w-4xl grid-cols-1 items-start gap-6 lg:max-w-7xl lg:grid-cols-[minmax(0,1fr)_360px]">
                <input type="hidden" name="ship_point" :value="shipPoint">
                {{-- Formulario (izquierda) --}}
                <div class="space-y-6">
                    {{-- 1. Datos de contacto --}}
                    <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                        <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Datos de contacto</h2>
                        @guest('customer')
                            <p class="mt-3 flex items-start gap-2 rounded-xl bg-amber-50 p-3 text-xs leading-5 text-amber-800"><x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" /><span>Para comprar necesitas una cuenta registrada. <a href="{{ route('shop.account.login') }}" class="font-bold underline">Inicia sesión</a> o <a href="{{ route('shop.account.register') }}" class="font-bold underline">créala aquí</a>.</span></p>
                        @endguest('customer')
                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="checkout-name" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Nombres y apellidos <span class="text-purple-600">*</span></label>
                                <input type="text" id="checkout-name" name="name" value="{{ old('name', $customer?->full_name) }}" required autocomplete="name" class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2.5 text-sm text-shop-dark focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-500/15">
                            </div>
                            <div>
                                <label for="checkout-dni" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">DNI <span class="text-purple-600">*</span></label>
                                <input type="text" id="checkout-dni" name="dni" value="{{ old('dni', $customer?->dni) }}" required inputmode="numeric" maxlength="8" class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2.5 text-sm text-shop-dark focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-500/15">
                            </div>
                            <div>
                                <label for="checkout-email" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Correo <span class="text-purple-600">*</span></label>
                                <input type="email" id="checkout-email" name="email" value="{{ old('email', $customer?->email) }}" required autocomplete="email" class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2.5 text-sm text-shop-dark focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-500/15">
                            </div>
                            <div>
                                <label for="checkout-phone" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Teléfono <span class="text-purple-600">*</span></label>
                                <input type="tel" id="checkout-phone" name="phone" value="{{ old('phone', $customer?->phone) }}" required autocomplete="tel" inputmode="tel" maxlength="15" class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2.5 text-sm text-shop-dark focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-500/15">
                            </div>
                        </div>
                    </section>

                    {{-- 2. Método de envío --}}
                    <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                        <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Método de envío</h2>
                        <div class="mt-4 space-y-2.5">
                            @foreach($shippingZones as $zone)
                                <div class="overflow-hidden rounded-xl border transition" :class="shipping === '{{ $zone['id'] }}' ? 'border-purple-500 ring-4 ring-purple-500/15' : 'border-slate-200 hover:border-purple-500'">
                                    <label class="flex cursor-pointer items-start gap-3 p-4">
                                        <input type="radio" name="shipping_zone" value="{{ $zone['id'] }}" x-model="shipping" @change="shippingPrice = {{ number_format($zone['price'], 2, '.', '') }}; @if($zone['delivery'] === 'point') shipPoint = '0'; @endif" class="mt-1 text-black focus:ring-white">
                                        <span class="min-w-0 flex-1">
                                            <span class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
                                                <span>
                                                    <span class="block text-sm font-black text-shop-dark">{{ $zone['label'] }}</span>
                                                    <span class="block text-[11px] font-bold uppercase tracking-wide text-purple-600">{{ $zone['sublabel'] }}</span>
                                                </span>
                                                <span class="font-neue text-base font-black text-shop-dark">S/ {{ number_format($zone['price'], 2) }}</span>
                                            </span>
                                            <span class="mt-2 flex items-center gap-1.5 text-[11px] font-semibold text-slate-500"><x-lucide-clock class="h-3.5 w-3.5 text-black" /> {{ $zone['eta'] }}</span>
                                            <span class="mt-2 block">
                                                <span class="block text-[11px] font-bold uppercase tracking-wide text-shop-dark">{{ $zone['points_label'] }}</span>
                                                <span class="mt-0.5 block text-xs leading-5 text-slate-500">{{ $zone['points_summary'] }}</span>
                                            </span>
                                        </span>
                                    </label>

                                    <div x-show="shipping === '{{ $zone['id'] }}'" x-cloak x-transition.opacity class="border-t border-slate-100 bg-slate-50/70 p-4">
                                        @if($zone['delivery'] === 'point')
                                            <p class="text-[11px] font-bold uppercase tracking-wide text-shop-dark">Elige tu punto de entrega <span class="text-purple-600">*</span></p>
                                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                @foreach($zone['points'] as $i => $point)
                                                    <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 bg-white p-3 transition hover:border-purple-500 has-checked:border-purple-500 has-checked:ring-2 has-checked:ring-purple-500/20">
                                                        <input type="radio" name="ship_point_{{ $zone['id'] }}" value="{{ $i }}" x-model="shipPoint" :disabled="shipping !== '{{ $zone['id'] }}'" class="mt-0.5 text-black focus:ring-white">
                                                        <span class="min-w-0">
                                                            <span class="block text-xs font-bold text-shop-dark">{{ $point['name'] }}</span>
                                                            <span class="block text-[11px] text-slate-500">{{ $point['address'] }} · {{ $point['district'] }}</span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <div class="mt-3 flex items-start gap-2 rounded-lg bg-black p-3 text-[11px] leading-5 text-white">
                                                <x-lucide-info class="mt-0.5 h-4 w-4 shrink-0" />
                                                <span>Los envíos <strong>Express</strong> se entregan en estos puntos y puedes coordinar la hora de entrega dentro del rango horario por<a href="https://wa.me/51999999999" target="_blank" rel="noopener" class="font-bold underline"> WhatsApp</a> después de realizar el pago.</span>
                                            </div>
                                        @else
                                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label for="agency-{{ $zone['id'] }}" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Dirección donde recogerás <span class="text-purple-600">*</span></label>
                                                    <input type="text" id="agency-{{ $zone['id'] }}" name="agency_address" value="{{ old('agency_address') }}" :disabled="shipping !== '{{ $zone['id'] }}'" placeholder="Dirección de la agencia Shalom" class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2.5 text-sm text-shop-dark placeholder:text-slate-400 focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-500/15">
                                                </div>
                                                <div>
                                                    <label for="district-{{ $zone['id'] }}" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Distrito <span class="text-purple-600">*</span></label>
                                                    <input type="text" id="district-{{ $zone['id'] }}" name="district" value="{{ old('district') }}" :disabled="shipping !== '{{ $zone['id'] }}'" placeholder="Ej. San Martín de Porres" class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2.5 text-sm text-shop-dark placeholder:text-slate-400 focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-500/15">
                                                </div>
                                                <div class="sm:col-span-2">
                                                    <label for="reference-{{ $zone['id'] }}" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Referencia o Notas <span class="text-purple-600">*</span></label>
                                                    <input type="text" id="reference-{{ $zone['id'] }}" name="reference" value="{{ old('reference') }}" :disabled="shipping !== '{{ $zone['id'] }}'" placeholder="Ej. Shalom AV. VENEZUELA" class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2.5 text-sm text-shop-dark placeholder:text-slate-400 focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-500/15">
                                                </div>
                                                <div class="flex items-start gap-2 rounded-lg bg-black p-3 text-[11px] leading-5 text-white sm:col-span-2">
                                                    <x-lucide-info class="mt-0.5 h-4 w-4 shrink-0" />
                                                    <span>Para envíos regulares te sugerimos consultar <a href="https://shalom.com.pe/agencias" target="_blank" rel="noopener" class="font-bold underline">shalom.com.pe/agencias</a> y rellenar los campos con la información de la página, en Referencia o Notas coloca el nombre de la agencia que aparece en negrita.</span>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- 3. Método de pago --}}
                    <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                        <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Método de pago</h2>
                        <div class="mt-4 space-y-2.5">
                            {{-- Yape: la misma card se expande al seleccionarse --}}
                            <div class="overflow-hidden rounded-xl border transition" :class="payment === 'yape' ? 'border-purple-500 ring-4 ring-purple-500/20' : 'border-slate-200 hover:border-purple-500'">
                                <label class="flex cursor-pointer items-center gap-3 p-4">
                                    <input type="radio" name="payment" value="yape" x-model="payment" class="text-black focus:ring-white">
                                    <img src="{{ asset('storage/images/Yape.png') }}" alt="Yape" class="h-8 w-8 object-contain" onerror="this.style.display='none'">
                                    <span><span class="block text-sm font-bold text-shop-dark">Yape</span><span class="block text-[11px] text-slate-500">Pago inmediato con QR</span></span>
                                </label>
                                <div x-show="payment === 'yape'" x-cloak x-transition.opacity class="bg-gradient-to-br from-[#8E2D9B] to-[#5B1D6E]">
                                <div class="grid grid-cols-1 md:grid-cols-2">
                                    <div class="p-5 text-white">
                                        <p class="mx-auto max-w-sm text-center text-[13px] font-semibold leading-5">Haga click en "Confirmar pedido" y escanee nuestro QR con su aplicación Yape, o agregue nuestro número celular a sus contactos y realice su pago.</p>
                                        <div class="mt-4 flex justify-center">
                                            <div class="w-full max-w-[200px]">
                                                <div class="overflow-hidden rounded-xl bg-white p-3">
                                                    <img src="{{ asset(config('shop_payments.wallets.yape.qr')) }}" alt="QR de Yape" class="mx-auto block h-auto max-h-[200px] w-full object-contain" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                                                    <div style="display:none" class="flex h-[200px] w-full flex-col items-center justify-center gap-1.5 text-center">
                                                        <x-lucide-qr-code class="h-14 w-14 text-slate-300" />
                                                        <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">QR de Yape</span>
                                                    </div>
                                                </div>
                                                <p class="mt-2.5 text-center text-sm font-bold uppercase tracking-wide">{{ config('shop_payments.holder') }}</p>
                                                <p class="mt-2.5 text-center text-sm font-bold uppercase tracking-wide">{{ config('shop_payments.phone') }}</p>
                                            </div>
                                        </div>
                                        <div class="mt-4 flex flex-wrap items-center justify-center gap-x-5 gap-y-1.5 border-t border-white/20 pt-3 text-[10px] font-bold uppercase tracking-wide text-white/85">
                                            <span class="inline-flex items-center gap-1"><x-lucide-shield-check class="h-3.5 w-3.5" /> Pago seguro</span>
                                            <span class="inline-flex items-center gap-1"><x-lucide-award class="h-3.5 w-3.5" /> Satisfacción garantizada</span>
                                            <span class="inline-flex items-center gap-1"><x-lucide-lock class="h-3.5 w-3.5" /> Privacidad protegida</span>
                                        </div>
                                    </div>
                                    <div class="space-y-2.5 bg-gray-50 border border-t-1 p-5 text-xs leading-5 text-slate-700">
                                        <div class="flex justify-center py-1">
                                            <x-lucide-triangle-alert class="h-20 w-20 text-gray-300" />
                                        </div>
                                        <p class="text-sm font-bold text-shop-dark">Detalles Importantes:</p>
                                        <p class="pt-1.5">Envíanos una captura del comprobante de compra a nuestro número <span class="font-bold text-black">{{ config('shop_payments.phone') }}</span>.</p>
                                        <p class="pt-1.5">Cuando envíes la captura escribenos tambien el <strong>número de pedido</strong> con el que está registrado. Lo necesitamos para poder confirmar el pago.</p>
                                        <p>Una vez <strong>confirmado</strong> el pago , tu pedido será procesado y enviado.</p>
                                        <p class="font-bold uppercase text-red-500">El pago no es contraentrega.</p>
                                        <p class="font-semibold text-shop-dark italic">*Reservamos tu pedido por 24 horas mientras esperamos el envío del comprobante de pago.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Plin: la misma card se expande al seleccionarse --}}
                            <div class="overflow-hidden rounded-xl border transition" :class="payment === 'plin' ? 'border-purple-500 ring-4 ring-purple-500/20' : 'border-slate-200 hover:border-purple-500'">
                                <label class="flex cursor-pointer items-center gap-3 p-4">
                                    <input type="radio" name="payment" value="plin" x-model="payment" class="text-black focus:ring-white">
                                    <img src="{{ asset('storage/images/Plin.png') }}" alt="Plin" class="h-8 w-8 object-contain" onerror="this.style.display='none'">
                                    <span><span class="block text-sm font-bold text-shop-dark">Plin</span><span class="block text-[11px] text-slate-500">Pago inmediato con QR</span></span>
                                </label>
                                <div x-show="payment === 'plin'" x-cloak x-transition.opacity class="bg-gradient-to-br from-[#0FD6C0] to-[#0BA5E8]">
                                <div class="grid grid-cols-1 md:grid-cols-2">
                                    <div class="p-5 text-white">
                                        <p class="mx-auto max-w-sm text-center text-[13px] font-semibold leading-5">Haga click en "Confirmar pedido" y escanee nuestro QR con su aplicación Plin, o agregue nuestro número celular a sus contactos y realice su pago.</p>
                                        <div class="mt-4 flex justify-center">
                                            <div class="w-full max-w-[200px]">
                                                <div class="overflow-hidden rounded-xl bg-white p-3">
                                                    <img src="{{ asset(config('shop_payments.wallets.plin.qr')) }}" alt="QR de Plin" class="mx-auto block h-auto max-h-[200px] w-full object-contain" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                                                    <div style="display:none" class="flex h-[200px] w-full flex-col items-center justify-center gap-1.5 text-center">
                                                        <x-lucide-qr-code class="h-14 w-14 text-slate-300" />
                                                        <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">QR de Plin</span>
                                                    </div>
                                                </div>
                                                <p class="mt-2.5 text-center text-sm font-bold uppercase tracking-wide">{{ config('shop_payments.holder') }}</p>
                                                <p class="mt-2.5 text-center text-sm font-bold uppercase tracking-wide">{{ config('shop_payments.phone') }}</p>
                                            </div>
                                        </div>
                                        <div class="mt-4 flex flex-wrap items-center justify-center gap-x-5 gap-y-1.5 border-t border-white/20 pt-3 text-[10px] font-bold uppercase tracking-wide text-white/85">
                                            <span class="inline-flex items-center gap-1"><x-lucide-shield-check class="h-3.5 w-3.5" /> Pago seguro</span>
                                            <span class="inline-flex items-center gap-1"><x-lucide-award class="h-3.5 w-3.5" /> Satisfacción garantizada</span>
                                            <span class="inline-flex items-center gap-1"><x-lucide-lock class="h-3.5 w-3.5" /> Privacidad protegida</span>
                                        </div>
                                    </div>
                                    <div class="space-y-2.5 bg-gray-50 border border-t-1 p-5 text-xs leading-5 text-slate-700">
                                        <div class="flex justify-center py-1">
                                            <x-lucide-triangle-alert class="h-20 w-20 text-gray-300" />
                                        </div>
                                        <p class="text-sm font-bold text-shop-dark">Detalles Importantes:</p>
                                        <p class="pt-1.5">Envíanos una captura del comprobante de compra a nuestro número <span class="font-bold text-black">{{ config('shop_payments.phone') }}</span>.</p>
                                        <p class="pt-1.5">Cuando envíes la captura escribenos tambien el <strong>número de pedido</strong> con el que está registrado. Lo necesitamos para poder confirmar el pago.</p>
                                        <p>Una vez <strong>confirmado</strong> el pago , tu pedido será procesado y enviado.</p>
                                        <p class="font-bold uppercase text-red-500">El pago no es contraentrega.</p>
                                        <p class="font-semibold text-shop-dark italic">*Reservamos tu pedido por 24 horas mientras esperamos el envío del comprobante de pago.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ═══════════════════════════════════════════════════════════
                             TRANSFERENCIA BANCARIA — OCULTA TEMPORALMENTE
                             Visible nuevamente después de la sustentación:
                             quitar este comentario Blade y listo.
                             ═══════════════════════════════════════════════════════════ --}}
                        {{--
                        <div class="overflow-hidden rounded-xl border transition" :class="payment === 'transfer' ? 'border-purple-500 ring-4 ring-purple-500/20' : 'border-slate-200 hover:border-purple-500'">
                            <label class="flex cursor-pointer items-center gap-3 p-4">
                                <input type="radio" name="payment" value="transfer" x-model="payment" class="text-black focus:ring-white">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-shop-bg text-shop-dark"><x-lucide-landmark class="h-4 w-4" /></span>
                                <span><span class="block text-sm font-bold text-shop-dark">Transferencia</span><span class="block text-[11px] text-slate-500">BCP · Interbank</span></span>
                            </label>
                            <div x-show="payment === 'transfer'" x-cloak x-transition.opacity class="border-t border-gray-200 bg-gray-50">
                                <div class="grid grid-cols-1 divide-y divide-gray-200 md:grid-cols-2 md:divide-x md:divide-y-0">
                                    <div class="space-y-2.5 p-5">
                                        @foreach (config('shop_payments.banks') as $bank => $data)
                                            <div class="rounded-lg bg-white p-3.5 ring-1 ring-slate-200">
                                                <div class="flex items-center justify-between gap-3">
                                                    <img src="{{ asset($data['logo']) }}" alt="{{ $bank }}" class="h-5 w-auto object-contain" onerror="this.style.display='none'">
                                                    <span class="rounded-full bg-teal-500/10 px-2 py-0.5 text-[10px] font-bold uppercase text-teal-600">Soles</span>
                                                </div>
                                                <div class="mt-2.5 grid grid-cols-2 gap-x-3 gap-y-1.5 text-[11px]">
                                                    <div>
                                                        <span class="block text-[9px] font-bold uppercase tracking-wide text-shop-dark">Titular</span>
                                                        <span class="block font-semibold text-gray-500">Style Geek Wear</span>
                                                    </div>
                                                    <div>
                                                        <span class="block text-[9px] font-bold uppercase tracking-wide text-shop-dark">Cuenta</span>
                                                        <span class="block font-semibold text-gray-500">{{ $data['account'] }}</span>
                                                    </div>
                                                    <div class="col-span-2">
                                                        <span class="block text-[9px] font-bold uppercase tracking-wide text-shop-dark">CCI</span>
                                                        <span class="block font-semibold text-gray-500">{{ $data['cci'] }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="space-y-2.5 p-5 text-xs leading-5 text-slate-700">
                                        <div class="flex justify-center py-1">
                                            <x-lucide-triangle-alert class="h-20 w-20 text-gray-300" />
                                        </div>
                                        <p class="text-sm font-bold text-shop-dark">Detalles Importantes:</p>
                                        <p class="pt-1.5">Envíanos una captura del comprobante de compra a nuestro número <span class="font-bold text-black">{{ config('shop_payments.phone') }}</span>.</p>
                                        <p class="pt-1.5">Cuando envíes la captura escribenos tambien el <strong>número de pedido</strong> con el que está registrado. Lo necesitamos para poder confirmar el pago.</p>
                                        <p>Una vez <strong>confirmado</strong> el pago , tu pedido será procesado y enviado.</p>
                                        <p class="font-bold uppercase text-red-500">El pago no es contraentrega.</p>
                                        <p class="font-semibold text-shop-dark italic">*Reservamos tu pedido por 24 horas mientras esperamos el envío del comprobante de pago.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        --}}
                        {{-- ═══════════════ FIN TRANSFERENCIA OCULTA ═══════════════ --}}

                        {{-- Tarjeta: la misma card se expande al seleccionarse --}}
                        <div class="overflow-hidden rounded-xl border transition" :class="payment === 'card' ? 'border-purple-500 ring-4 ring-purple-500/20' : 'border-slate-200 hover:border-purple-500'">
                            <label class="flex cursor-pointer items-center gap-3 p-4">
                                <input type="radio" name="payment" value="card" x-model="payment" class="text-black focus:ring-white">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-shop-bg text-shop-dark"><x-lucide-credit-card class="h-4 w-4" /></span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-bold text-shop-dark">Tarjeta</span>
                                    <span class="block text-[11px] text-slate-500">Pago seguro con Mercado Pago</span>
                                </span>
                                <span class="ml-auto hidden shrink-0 items-center gap-1.5 sm:flex" aria-hidden="true">
                                    <span class="flex h-6 w-10 items-center justify-center rounded border border-slate-200 bg-white p-1"><img src="{{ asset('images/payments/visa.png') }}?v={{ filemtime(public_path('images/payments/visa.png')) }}" alt="" class="h-full w-full object-contain"></span>
                                    <span class="flex h-6 w-10 items-center justify-center rounded border border-slate-200 bg-white p-1"><img src="{{ asset('images/payments/mastercard.png') }}?v={{ filemtime(public_path('images/payments/mastercard.png')) }}" alt="" class="h-full w-full object-contain"></span>
                                    <span class="flex h-6 w-10 items-center justify-center rounded border border-slate-200 bg-white p-1"><img src="{{ asset('images/payments/americanexpress.png') }}?v={{ filemtime(public_path('images/payments/americanexpress.png')) }}" alt="" class="h-full w-full object-contain"></span>
                                </span>
                            </label>
                            <div x-show="payment === 'card'" x-cloak x-transition.opacity class="border-t border-slate-200 bg-gradient-to-b from-slate-50 to-white">
                                <div class="grid grid-cols-1 divide-y divide-slate-200 md:grid-cols-2 md:divide-x md:divide-y-0">
                                    <div class="flex flex-col gap-4 p-5">
                                        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Total a pagar</p>
                                            <p class="mt-1 font-neue text-2xl font-black text-shop-dark" x-text="'S/ ' + (payable + (shipping && payable >= freeFrom ? 0 : Number(shippingPrice))).toFixed(2)"></p>
                                        </div>

                                        <div>
                                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Tarjetas aceptadas</p>
                                            <div class="mt-2 grid grid-cols-3 gap-2">
                                                <span class="flex h-12 flex-col items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white p-1.5">
                                                    <img src="{{ asset('images/payments/visa.png') }}?v={{ filemtime(public_path('images/payments/visa.png')) }}" alt="Visa" class="max-h-5 w-full object-contain">
                                                    <span class="text-[8px] font-bold uppercase tracking-wide text-slate-500">Visa</span>
                                                </span>
                                                <span class="flex h-12 flex-col items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white p-1.5">
                                                    <img src="{{ asset('images/payments/mastercard.png') }}?v={{ filemtime(public_path('images/payments/mastercard.png')) }}" alt="Mastercard" class="max-h-5 w-full object-contain">
                                                    <span class="text-[8px] font-bold uppercase tracking-wide text-slate-500">Mastercard</span>
                                                </span>
                                                <span class="flex h-12 flex-col items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white p-1.5">
                                                    <img src="{{ asset('images/payments/americanexpress.png') }}?v={{ filemtime(public_path('images/payments/americanexpress.png')) }}" alt="American Express" class="max-h-5 w-full object-contain">
                                                    <span class="text-[8px] font-bold uppercase tracking-wide text-slate-500">American Express</span>
                                                </span>
                                            </div>
                                            <p class="mt-2 text-[10px] leading-4 text-slate-500">Cuotas disponibles según tu banco.</p>
                                        </div>
                                    </div>

                                    <div class="p-5">
                                        <div class="flex items-start gap-3">
                                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#009EE3]/10 text-[#009EE3]">
                                                <x-lucide-shield-check class="h-5 w-5" />
                                            </span>
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold text-shop-dark">Pago protegido por Mercado Pago</p>
                                                <p class="mt-1 text-xs leading-5 text-slate-600">Serás dirigido al checkout seguro de Mercado Pago para completar el pago.</p>
                                            </div>
                                        </div>

                                        <ul class="mt-4 space-y-2 text-xs leading-5 text-slate-600">
                                            <li class="flex items-start gap-2">
                                                <x-lucide-check class="mt-0.5 h-3.5 w-3.5 shrink-0 text-teal-600" />
                                                <span>No almacenamos los datos de tu tarjeta.</span>
                                            </li>
                                            <li class="flex items-start gap-2">
                                                <x-lucide-check class="mt-0.5 h-3.5 w-3.5 shrink-0 text-teal-600" />
                                                <span>La confirmación del pago es automática.</span>
                                            </li>
                                            <li class="flex items-start gap-2">
                                                <x-lucide-check class="mt-0.5 h-3.5 w-3.5 shrink-0 text-teal-600" />
                                                <span>El comprobante quedará disponible en tu cuenta.</span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </div>
                    </section>
                </div>

                {{-- Resumen --}}
                <aside class="lg:sticky lg:top-24">
                    <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                        <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Resumen del pedido</h2>
                        <ul class="mt-4 max-h-64 space-y-3 overflow-y-auto pr-1">
                            @foreach($items as $row)
                                <li class="flex items-center gap-3">
                                    <span class="relative h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-white ring-1 ring-slate-100">
                                        @if($row['image'])
                                            <img src="{{ $row['image'] }}" alt="{{ $row['name'] }}" class="h-full w-full object-contain p-1">
                                        @else
                                            <span class="flex h-full w-full items-center justify-center text-[10px] text-gray-400">Sin imagen</span>
                                        @endif
                                        <span class="absolute -right-0 -top-0 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-shop-dark px-1 text-[10px] font-bold text-white">{{ $row['quantity'] }}</span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-xs font-bold text-shop-dark">{{ $row['name'] }}</span>
                                        <span class="block text-[11px] text-slate-500">Talla: {{ $row['size_name'] ?? '—' }}</span>
                                    </span>
                                    <span class="text-xs font-bold text-shop-dark">S/ {{ number_format($row['line_total'], 2) }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <dl class="mt-4 space-y-2.5 border-t border-slate-100 pt-4 text-sm">
                            <div class="flex items-center justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-semibold text-shop-dark">S/ {{ number_format($subtotal, 2) }}</dd></div>
                            <div class="flex items-center justify-between"><dt class="text-slate-500">Descuento @if($discount > 0)<span class="text-teal-600">({{ $couponCode }})</span>@endif</dt><dd class="font-semibold text-purple-600">− S/ {{ number_format($discount, 2) }}</dd></div>
                            <div class="flex items-center justify-between"><dt class="text-slate-500">Envío</dt><dd class="text-xs font-semibold" :class="shipping && payable >= freeFrom ? 'text-teal-600' : 'text-shop-dark'" x-text="!shipping ? 'Selecciona el envío' : (payable >= freeFrom ? 'Gratis' : 'S/ ' + Number(shippingPrice).toFixed(2))"></dd></div>
                            <div class="flex items-center justify-between border-t border-slate-100 pt-3"><dt class="font-neue font-black uppercase text-shop-dark">Total</dt><dd class="font-neue text-xl font-black text-shop-dark" x-text="'S/ ' + (payable + (shipping && payable >= freeFrom ? 0 : Number(shippingPrice))).toFixed(2)"></dd></div>
                        </dl>
                        <p x-show="payable < freeFrom" x-cloak class="mt-2 text-[11px] text-slate-400">Te faltan S/ <span class="font-semibold text-shop-dark" x-text="(freeFrom - payable).toFixed(2)"></span> para obtener el envío gratis.</p>
                        <p x-show="payable >= freeFrom" x-cloak class="mt-2 text-[11px] font-semibold text-teal-600">¡Tienes envío gratis en tu pedido!</p>
                        @if($couponCode)
                            <p class="mt-2 text-xs font-medium text-teal-600">Cupón {{ $couponCode }} aplicado en el carrito (−10%).</p>
                        @else
                            <p class="mt-2 text-[11px] text-slate-400">¿Tienes cupón? Aplícalo en el <a href="{{ route('cart.index') }}" class="font-bold text-shop-dark underline">carrito</a>.</p>
                        @endif

                        <button type="submit" :disabled="guest || !shipping || !payment || submitting" class="relative mt-5 inline-flex w-full items-center justify-center overflow-hidden rounded-3xl border border-black bg-black px-8 py-3 text-sm font-semibold text-white transition-colors duration-300 hover:text-white disabled:cursor-not-allowed disabled:opacity-50">
                            <span class="relative z-10 inline-flex items-center gap-2"><x-lucide-lock class="h-4 w-4" /> <span x-show="!submitting"><span x-show="payment !== 'card'">Confirmar pedido</span><span x-show="payment === 'card'" x-cloak>Pagar con Mercado Pago</span></span><span x-show="submitting">Procesando…</span></span>
                        </button>
                        <p class="mt-2 text-center text-[11px] leading-5 text-slate-400">Al confirmar reservamos tu pedido por 24 horas</p>
                        <p x-show="payment === 'card'" x-cloak class="mt-1 text-center text-[11px] leading-5 text-slate-500">Si Mercado Pago falla o cierras esa pestaña, podrás retomar el pago desde <a href="{{ route('shop.account.orders') }}" class="font-bold underline">Mis pedidos</a>.</p>
                        <div id="checkout-card-waiting" class="mt-3 hidden rounded-xl border border-purple-200 bg-purple-50 px-4 py-3 text-left">
                            <p class="flex items-center gap-2 text-xs font-bold text-purple-800"><span class="h-2 w-2 animate-pulse rounded-full bg-purple-600"></span> Esperando confirmación de Mercado Pago</p>
                            <p class="mt-1 text-[11px] leading-5 text-purple-700">Termina el pago en la otra pestaña. Esta página pasará al paso 3 automáticamente.</p>
                            <a href="{{ route('shop.account.orders') }}" class="mt-1 inline-block text-[11px] font-bold underline">Ver mis pedidos</a>
                        </div>
                        <div id="checkout-card-error" class="mt-3 hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[11px] font-medium leading-5 text-red-700"></div>
                        @guest('customer')
                            <p class="mt-2 text-center text-[11px] font-semibold leading-5 text-amber-600">Necesitas una cuenta para confirmar el pedido. <a href="{{ route('shop.account.login') }}" class="underline">Inicia sesión</a>.</p>
                        @endguest
                        <div class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-xs leading-5 text-slate-500">
                            <p class="flex items-center gap-2"><x-lucide-truck class="h-4 w-4 shrink-0 text-shop-dark" /> Envíos a todo el Perú. Gratis desde S/ 120.</p>
                            <p class="flex items-center gap-2"><x-lucide-shield-check class="h-4 w-4 shrink-0 text-shop-dark" /> Pago 100% seguro y verificado.</p>
                        </div>
                    </div>
                </aside>
                </div>
            </form>
        @endif
    </div>

    {{-- Beneficios --}}
    <section class="rounded-t-3xl bg-teal-500 text-shop-dark">
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-stretch md:grid-cols-3">
            <div class="relative flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-24 w-24 shrink-0" fill="currentColor" aria-hidden="true"><path d="M89.334 47.69 79.145 36.229a2.963 2.963 0 0 0-1.97-.885h-9.356v-6.467c0-3.053-2.1-5.537-4.681-5.537H31.866c-2.581 0-4.681 2.484-4.681 5.537v30.23c0 1.758 1.245 3.188 2.774 3.188h7.277c.563 2.495 2.794 4.365 5.457 4.365s4.893-1.87 5.457-4.365h17.669v-1h2v1h7.542c.563 2.495 2.794 4.365 5.457 4.365s4.894-1.87 5.457-4.365h1.089c1.453 0 2.636-1.183 2.636-2.636V49.441c0-.644-.236-1.266-.666-1.751ZM86.773 47.819H74.619a.463.463 0 0 1-.463-.462v-5.44c0-.255.208-.463.463-.463h6.495l5.659 6.365ZM42.693 64.66a3.598 3.598 0 1 1 0-7.197 3.598 3.598 0 0 1 0 7.197ZM48.232 60.295c-.376-2.724-2.713-4.831-5.539-4.831s-5.163 2.107-5.539 4.831h-7.195c-.366 0-.774-.487-.774-1.188v-30.23c0-1.95 1.203-3.537 2.681-3.537h31.272c1.479 0 2.681 1.587 2.681 3.537v22.065H38.095a1 1 0 1 0 0 2h27.724v7.353H48.232ZM80.817 64.66a3.598 3.598 0 1 1 0-7.197 3.598 3.598 0 0 1 0 7.197ZM87.364 60.295h-1.007c-.376-2.724-2.714-4.831-5.54-4.831s-5.163 2.107-5.539 4.831h-7.46V37.344h9.356c.182 0 .354.078.476.214l1.686 1.896h-4.717a2.463 2.463 0 0 0-2.463 2.463v5.44a2.462 2.462 0 0 0 2.463 2.462H88v9.84c0 .351-.285.636-.636.636Z"/><path d="M21.207 52.942H8.615a1 1 0 1 1 0-2h12.592a1 1 0 1 1 0 2ZM21.207 46.031H4.617a1 1 0 1 1 0-2h16.59a1 1 0 1 1 0 2ZM21.207 39.121H1a1 1 0 1 1 0-2h20.207a1 1 0 1 1 0 2Z"/></svg><div><h3 class="font-semibold uppercase font-neue">Envíos a todo el Perú</h3><p class="mt-1 text-sm font-semibold text-shop-dark/75">Recibe tu pedido en tu ciudad.</p></div>
                <span class="absolute bottom-0 left-1/2 h-px w-10 -translate-x-1/2 bg-shop-dark/15 md:bottom-auto md:left-auto md:right-0 md:top-1/2 md:h-8 md:w-px md:-translate-y-1/2 md:translate-x-0"></span>
            </div>
            <div class="relative flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-12 w-12 shrink-0" fill="currentColor" aria-hidden="true"><path d="M45 89.998c-.867 0-1.734-.137-2.559-.41C22.855 83.082 10.2 67.552 10.2 50.022V18.234c0-2.718 1.936-5.043 4.603-5.529 10.332-1.879 19.341-5.76 26.775-11.534 2.014-1.564 4.828-1.564 6.843 0 7.435 5.774 16.442 9.655 26.775 11.534 2.666.485 4.602 2.811 4.602 5.529v31.788c0 17.53-12.654 33.061-32.238 39.566-.826.273-1.693.41-2.56.41ZM15.519 16.641c-.764.139-1.318.809-1.318 1.593v31.788c0 15.776 11.58 29.817 29.5 35.77.837.279 1.76.277 2.6 0 17.919-5.952 29.498-19.993 29.498-35.77V18.234c0-.784-.555-1.455-1.318-1.593-10.972-1.996-20.564-6.138-28.512-12.31-.57-.441-1.366-.442-1.937 0-7.948 6.172-17.541 10.314-28.513 12.31Z"/><path d="M40.439 58.572c-.613 0-1.191-.281-1.571-.762l-9.121-11.572a2 2 0 1 1 3.142-2.476l7.55 9.58 16.672-21.152a2 2 0 1 1 3.141 2.476L42.01 57.811c-.379.48-.958.761-1.571.761Z"/></svg><div><h3 class="font-semibold uppercase font-neue">Pagos 100% seguros</h3><p class="mt-1 text-sm font-semibold text-shop-dark/75">Compra con confianza y protección.</p></div>
                <span class="absolute bottom-0 left-1/2 h-px w-10 -translate-x-1/2 bg-shop-dark/15 md:bottom-auto md:left-auto md:right-0 md:top-1/2 md:h-8 md:w-px md:-translate-y-1/2 md:translate-x-0"></span>
            </div>
            <div class="flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-12 w-12 shrink-0" fill="currentColor" stroke="currentColor" stroke-width="0.7" stroke-linejoin="round" aria-hidden="true">
                    <path d="M45 89.761c-2.41 0-4.82-.716-6.923-2.147-2.042-1.391-4.517-2.002-6.973-1.719-5.054.589-9.867-1.946-12.261-6.435-1.163-2.181-3.072-3.872-5.376-4.762-4.745-1.835-7.833-6.309-7.866-11.395-.016-2.471-.921-4.856-2.547-6.716-3.348-3.831-4.003-9.227-1.669-13.746 1.134-2.195 1.441-4.727.866-7.13-1.185-4.947.742-10.029 4.91-12.946 2.024-1.417 3.473-3.516 4.08-5.911 1.249-4.931 5.317-8.535 10.364-9.182 2.45-.314 4.709-1.499 6.359-3.337 3.398-3.786 8.675-5.087 13.444-3.314 2.315.861 4.866.861 7.181 0 4.769-1.772 10.046-.472 13.444 3.313 1.65 1.839 3.909 3.024 6.359 3.338 5.046.646 9.115 4.251 10.365 9.182.606 2.395 2.055 4.494 4.079 5.911 4.169 2.918 6.096 8 4.911 12.946-.576 2.403-.268 4.935.865 7.13 2.335 4.519 1.68 9.915-1.668 13.746-1.626 1.86-2.531 4.245-2.547 6.716-.033 5.086-3.12 9.56-7.866 11.394-2.303.891-4.213 2.583-5.376 4.763-2.392 4.489-7.211 7.019-12.26 6.435-2.45-.281-4.93.329-6.974 1.718-2.103 1.431-4.513 2.147-6.923 2.147ZM32.279 83.828c2.458 0 4.874.738 6.923 2.133 3.522 2.397 8.075 2.398 11.596 0 2.439-1.661 5.399-2.389 8.327-2.052 4.233.487 8.264-1.628 10.267-5.39 1.389-2.604 3.669-4.623 6.42-5.686 3.973-1.538 6.56-5.284 6.587-9.544.02-2.95 1.099-5.798 3.041-8.018 2.805-3.208 3.353-7.727 1.397-11.512-1.353-2.621-1.72-5.644-1.033-8.513.993-4.143-.621-8.399-4.112-10.843-2.417-1.692-4.147-4.198-4.872-7.058-1.047-4.13-4.454-7.148-8.68-7.69-2.926-.374-5.623-1.79-7.593-3.985-2.845-3.169-7.264-4.261-11.259-2.775-2.765 1.027-5.81 1.027-8.576 0-3.995-1.486-8.417-.394-11.263 2.777-1.97 2.196-4.667 3.611-7.593 3.985-4.226.542-7.634 3.56-8.68 7.69-.724 2.86-2.454 5.366-4.872 7.058-3.491 2.443-5.104 6.699-4.112 10.843.687 2.869.32 5.892-1.034 8.513-1.955 3.785-1.407 8.304 1.398 11.512 1.942 2.22 3.022 5.068 3.041 8.018.028 4.26 2.613 8.006 6.587 9.543 2.751 1.064 5.031 3.084 6.419 5.687 2.004 3.76 6.031 5.873 10.268 5.39.467-.056.936-.084 1.403-.084Z" />
                    <polygon points="26.39,25.22 29.46,26.81 28.86,23.4 31.32,20.97 27.89,20.5 26.34,17.41 24.83,20.52 21.41,21.04 23.9,23.43 23.34,26.85" />
                    <polygon points="63.66,24.98 66.74,26.56 66.13,23.16 68.59,20.73 65.17,20.25 63.61,17.16 62.1,20.27 58.68,20.79 61.18,23.19 60.61,26.6" />
                    <polygon points="26.39,71.2 29.46,72.8 28.86,69.39 31.32,66.96 27.89,66.48 26.34,63.39 24.83,66.5 21.41,67.02 23.9,69.42 23.34,72.83" />
                    <polygon points="63.66,70.96 66.74,72.55 66.13,69.14 68.59,66.72 65.17,66.24 63.61,63.15 62.1,66.26 58.68,66.78 61.18,69.18 60.61,72.59" />
                    <polygon points="45,19.49 49.43,21.82 48.58,16.89 52.17,13.4 47.22,12.68 45,8.19 42.78,12.68 37.83,13.4 41.42,16.89 40.57,21.82" />
                    <polygon points="45,79.48 49.43,81.81 48.58,76.87 52.17,73.38 47.22,72.66 45,68.17 42.78,72.66 37.83,73.38 41.42,76.87 40.57,81.81" />
                    <path d="M65.985 60.201H24.014c-8.384 0-15.204-6.82-15.204-15.204s6.82-15.204 15.204-15.204h41.971c8.384 0 15.205 6.82 15.205 15.204s-6.82 15.204-15.205 15.204ZM24.014 31.793c-7.281 0-13.205 5.924-13.205 13.205s5.924 13.204 13.205 13.204h41.971c7.281 0 13.205-5.923 13.205-13.204s-5.924-13.205-13.205-13.205H24.014Z" />
                    <path d="M22.019 54.591c-1.265 0-2.329-.423-3.192-1.269-.863-.846-1.295-1.921-1.295-3.224 0-1.303.433-2.377 1.301-3.224.867-.846 1.931-1.269 3.192-1.269 1.261 0 2.323.423 3.186 1.269.863.846 1.295 1.918 1.295 3.217 0 .771-.162 1.475-.484 2.112-.323.637-.769 1.156-1.338 1.558l1.948 2.263h-2.187l-1.295-1.571c-.384.092-.761.138-1.131.138Zm0-7.365c-.796 0-1.443.262-1.942.786-.499.523-.748 1.218-.748 2.086 0 .867.249 1.563.748 2.086.498.523 1.146.785 1.942.785.796 0 1.441-.262 1.935-.785.494-.523.741-1.221.741-2.093 0-.871-.247-1.566-.741-2.086-.494-.519-1.139-.779-1.935-.779Z" />
                    <path d="M28.429 51.135V45.73h1.772v5.405c0 .603.153 1.06.459 1.37.306.31.743.465 1.313.465.57 0 1.01-.154 1.32-.465.31-.309.465-.766.465-1.37V45.73h1.76v5.405c0 1.106-.348 1.958-1.043 2.558-.696.598-1.542.898-2.539.898s-1.831-.297-2.501-.892c-.67-.595-1.006-1.45-1.006-2.564Z" />
                    <path d="m43.624 54.503-.565-1.646H39.64l-.565 1.646h-1.873l3.105-8.798h2.099l3.092 8.798h-1.874Zm-3.519-3.004h2.501l-1.257-3.657-1.244 3.657Z" />
                    <path d="M47.231 45.73h1.772v7.428h2.815v1.344h-4.587V45.73Z" />
                    <path d="M53.515 54.503V45.73h1.772v8.773h-1.772Z" />
                    <path d="M57.16 47.088V45.73h6.497v1.358h-2.375v7.415h-1.759v-7.415H57.16Z" />
                    <path d="M69.501 54.503h-1.772v-3.017l-2.966-5.756h1.986l1.872 4.136 1.861-4.136h1.986l-2.967 5.756v3.017Z" />
                    <path d="M29.941 34.102h3.557c.896 0 1.602.218 2.118.654.515.436.773.989.773 1.659 0 .98-.57 1.638-1.709 1.973.578.084 1.041.333 1.389.748.348.415.521.895.521 1.439 0 .687-.26 1.242-.779 1.666-.519.423-1.223.635-2.111.635h-3.758v-8.774Zm1.772 1.357v2.275h1.596c.394 0 .706-.098.937-.295.23-.197.346-.475.346-.836 0-.36-.116-.641-.346-.842-.231-.201-.543-.302-.937-.302h-1.596Zm0 6.058h1.785c.393 0 .71-.107.948-.32.238-.214.358-.509.358-.886 0-.377-.122-.675-.364-.893-.243-.218-.562-.327-.955-.327h-1.772v2.426Z" />
                    <path d="M43.678 34.077v1.358h-3.293v2.3h2.916v1.358h-2.916v2.426h3.293v1.358h-5.065v-8.798h5.065Z" />
                    <path d="M48.831 35.396c-.351 0-.639.09-.861.27-.222.18-.333.43-.333.748 0 .318.082.568.245.748.163.18.379.318.647.414.268.097.561.183.88.258.318.076.637.168.956.277.318.109.611.243.88.402.267.159.483.391.647.698.163.306.245.677.245 1.112 0 .721-.287 1.341-.861 1.86-.574.519-1.337.779-2.287.779s-1.72-.224-2.306-.672c-.587-.448-.88-1.079-.88-1.892h1.885c.067.771.508 1.156 1.32 1.156.402 0 .72-.105.956-.314.234-.209.351-.488.351-.836 0-.348-.155-.622-.465-.823-.31-.201-.685-.352-1.125-.453-.44-.101-.883-.222-1.327-.364-.444-.143-.821-.392-1.131-.748-.31-.356-.465-.827-.465-1.414 0-.796.289-1.433.867-1.911.578-.477 1.321-.716 2.231-.716.909 0 1.64.207 2.193.622.554.415.855 1.046.905 1.892h-1.935c-.034-.335-.16-.601-.378-.798-.218-.197-.503-.296-.855-.296Z" />
                    <path d="M53.821 35.459v-1.358h6.497v1.358h-2.375v7.415h-1.759v-7.415h-2.363Z" />
                </svg>
                <div><h3 class="font-semibold uppercase font-neue">Diseños de Moda</h3><p class="mt-1 text-sm font-semibold text-shop-dark/75">Diseños únicos y de alta calidad.</p></div>
            </div>
        </div>
    </section>
@endsection
