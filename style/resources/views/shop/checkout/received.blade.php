@extends('layouts.shop')

@section('content')
    @php
        $method = strtoupper((string) $order->payment_method);
        $total = number_format((float) $order->total, 2, '.', '');
        $isYape = $method === 'YAPE';
        $isPlin = $method === 'PLIN';
        $isWallet = $isYape || $isPlin;
        $isTransfer = in_array($method, ['TRANSFERENCIA', 'TRANSFER'], true);
        $shippingType = strtoupper((string) $order->shipping_type);
        $isExpress = $shippingType === 'EXPRESS';
        $deliveryPoint = (string) ($order->address?->reference ?? '');
        $expressRange = match (true) {
            str_contains($deliveryPoint, 'Alfonso Ugarte'),
            str_contains($deliveryPoint, 'Centro Cívico') => '15:00 a 18:00',
            default => '10:00 a 13:00',
        };
        $etaMain = $isExpress
            ? "La entrega se realizará en el rango horario de {$expressRange} previa coordinación hecha por WhatsApp."
            : 'Tu pedido llegará a la agencia Shalom que elegiste para tu envío en un plazo de 2 a 3 días hábiles (Lima) o entre 3 a 7 días hábiles (Provincias).';
        $etaSub = $isExpress
            ? 'Te estaremos informando cuando el pedido esté en el lugar de entrega para que puedas acercarte a recogerlo.'
            : 'Te avisaremos por WhatsApp cuando esté disponible para recogerlo; presentando tu DNI.';
        $etaShort = $isExpress
            ? "Recibirás aviso por WhatsApp cuando esté listo en {$deliveryPoint} para que puedas recogerlo."
            : 'Te avisaremos por WhatsApp cuando esté disponible para recogerlo.';
        $waText = rawurlencode("Hola, envío el comprobante de mi pedido {$order->order_number} por S/ {$total}. Gracias.");
        $waLink = "https://wa.me/51999999999?text={$waText}";
    @endphp

    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6 md:py-16 lg:px-8" x-data="{ copied: false }">
        {{-- Stepper --}}
        <ol class="mx-auto mb-11 flex max-w-4xl items-center gap-2 sm:gap-3" aria-label="Progreso de compra">
            <li class="flex items-center gap-2">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-teal-500 text-xs font-bold text-white"><x-lucide-check class="h-4 w-4" /></span>
                <span class="text-xs font-bold uppercase tracking-wide text-shop-dark">Carrito</span>
            </li>
            <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
            <li class="flex items-center gap-2">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-teal-500 text-xs font-bold text-white"><x-lucide-check class="h-4 w-4" /></span>
                <span class="text-xs font-bold uppercase tracking-wide text-shop-dark">Checkout</span>
            </li>
            <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
            <li class="flex items-center gap-2">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-shop-dark text-xs font-bold text-white" aria-current="step">3</span>
                <span class="text-xs font-bold uppercase tracking-wide text-shop-dark">Confirmación</span>
            </li>
        </ol>

        {{-- Encabezado de éxito --}}
        <div class="text-center">
            <span class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-full bg-teal-100 text-teal-600">
                <x-lucide-check class="h-8 w-8" />
            </span>
            <h1 class="mt-5 font-neue text-3xl font-black uppercase leading-tight text-shop-dark sm:text-4xl">¡Gracias por tu compra!</h1>
            <p class="mx-auto mt-2 max-w-md text-md leading-6 text-slate-500">
                Tu pedido ya fue recibido y está siendo procesado.
            </p>

            {{-- Número de pedido con copiar --}}
            <div class="mx-auto mt-6 inline-flex items-center gap-4 rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                <div class="text-left">
                    <p class="text-xs font-bold tracking-wide text-gray-500">Número de pedido</p>
                    <p class="text-lg font-semibold tracking-wide text-shop-dark">{{ $order->order_number }}</p>
                </div>
                <button type="button"
                        @click="navigator.clipboard.writeText('{{ $order->order_number }}'); copied = true; setTimeout(() => copied = false, 1500)"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-teal-500 hover:text-teal-600"
                        :title="copied ? 'Copiado' : 'Copiar número de pedido'">
                    <x-lucide-check x-show="copied" x-cloak class="h-4 w-4 text-teal-600" />
                    <x-lucide-copy x-show="!copied" class="h-4 w-4" />
                </button>
            </div>

        </div>

        <div class="mt-10 space-y-6">
            {{-- Resumen del pedido --}}
            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Resumen del pedido</h2>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">
                        <x-lucide-clock-3 class="h-3.5 w-3.5" /> {{ $order->payment_status_label }}
                    </span>
                </div>

                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach($items as $row)
                        <li class="flex items-center gap-3 py-3 first:pt-0">
                            <span class="relative h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-white ring-1 ring-slate-100">
                                @if($row->image_url)
                                    <img src="{{ $row->image_url }}" alt="{{ $row->product_name }}" class="h-full w-full object-contain p-1">
                                @else
                                    <span class="flex h-full w-full items-center justify-center text-[10px] text-gray-400">Sin imagen</span>
                                @endif
                                <span class="absolute right-0 top-0 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-shop-dark px-1 text-[10px] font-bold text-white">{{ $row->quantity }}</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-xs font-bold text-shop-dark">{{ $row->product_name }}</span>
                                <span class="block text-[11px] text-slate-500">Talla: {{ $row->size_name ?? '—' }}</span>
                            </span>
                            <span class="text-xs font-bold text-shop-dark">S/ {{ number_format((float) $row->subtotal, 2) }}</span>
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-2 space-y-2.5 border-t border-slate-100 pt-4 text-sm">
                    <div class="flex items-center justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-semibold text-shop-dark">S/ {{ number_format((float) $order->subtotal, 2) }}</dd></div>
                    @if((float) $order->discount > 0)
                        <div class="flex items-center justify-between"><dt class="text-slate-500">Descuento</dt><dd class="font-semibold text-purple-600">− S/ {{ number_format((float) $order->discount, 2) }}</dd></div>
                    @endif
                    <div class="flex items-center justify-between"><dt class="text-slate-500">Envío ({{ $order->shipping_type_label }})</dt><dd class="font-semibold {{ (float) $order->shipping_cost <= 0 ? 'text-teal-600' : 'text-shop-dark' }}">{{ (float) $order->shipping_cost <= 0 ? 'Gratis' : 'S/ ' . number_format((float) $order->shipping_cost, 2) }}</dd></div>
                    <div class="flex items-center justify-between border-t border-slate-100 pt-3"><dt class="font-neue font-black uppercase text-shop-dark">Total</dt><dd class="font-neue text-xl font-black text-shop-dark">S/ {{ number_format((float) $order->total, 2) }}</dd></div>
                </dl>
            </div>

            {{-- Aviso de pago pendiente --}}
            @if($isWallet || $isTransfer)
                <div class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm" x-data="{ openPayment: false }">
                    <button type="button"
                            @click="openPayment = !openPayment"
                            :aria-expanded="openPayment.toString()"
                            class="flex w-full items-start gap-3 bg-amber-50/70 p-5 text-left transition hover:bg-amber-50">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center text-amber-800">
                            <x-lucide-triangle-alert class="h-9 w-9" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-neue text-sm font-black uppercase tracking-wide text-amber-800">Este pedido está pendiente de pago</span>
                            <span class="mt-0.5 block text-xs leading-5 text-amber-800/90">
                                Por favor, realiza el pago mediante tu aplicación de {{ $isYape ? 'Yape' : ($isPlin ? 'Plin' : 'transferencia bancaria') }}.
                                Haz clic para ver los detalles del pago.
                            </span>
                        </span>
                        <span class="mt-1 inline-flex shrink-0 text-amber-700 transition" :class="openPayment ? 'rotate-180' : ''">
                            <x-lucide-chevron-down class="h-4 w-4" />
                        </span>
                    </button>

                    <div x-show="openPayment" x-cloak x-transition class="border-t border-amber-100">
                        @if($isWallet)
                            <div class="bg-gradient-to-br {{ $isYape ? 'from-[#8E2D9B] to-[#5B1D6E]' : 'from-[#0FD6C0] to-[#0BA5E8]' }}">
                                <div class="grid grid-cols-1 md:grid-cols-2">
                                    <div class="p-5 text-white">
                                        <p class="mx-auto max-w-sm text-center text-[13px] font-semibold leading-5">Escanee nuestro QR con su aplicación {{ $isYape ? 'Yape' : 'Plin' }}, o agregue nuestro número celular a sus contactos y realice su pago.</p>
                                        <div class="mt-4 flex justify-center">
                                            <div class="w-full max-w-[200px]">
                                                <div class="overflow-hidden rounded-xl bg-white p-3">
                                                    <img src="{{ asset($isYape ? config('shop_payments.wallets.yape.qr') : config('shop_payments.wallets.plin.qr')) }}" alt="QR de {{ $isYape ? 'Yape' : 'Plin' }}" class="mx-auto block h-auto max-h-[200px] w-full object-contain" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                                                    <div style="display:none" class="flex h-[200px] w-full flex-col items-center justify-center gap-1.5 text-center">
                                                        <x-lucide-qr-code class="h-14 w-14 text-slate-300" />
                                                        <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">QR de {{ $isYape ? 'Yape' : 'Plin' }}</span>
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
                                    <div class="space-y-2.5 border border-t-1 bg-gray-50 p-5 text-xs leading-5 text-slate-700">
                                        <div class="flex justify-center py-1">
                                            <x-lucide-triangle-alert class="h-20 w-20 text-gray-300" />
                                        </div>
                                        <p class="text-sm font-bold text-shop-dark">Detalles Importantes:</p>
                                        <p class="pt-1.5">Envíanos una captura del comprobante de compra a nuestro número <span class="font-bold text-black">{{ config('shop_payments.phone') }}</span>.</p>
                                        <p class="pt-1.5">Cuando envíes la captura escríbenos también el <strong>número de pedido {{ $order->order_number }}</strong>. Lo necesitamos para poder confirmar el pago.</p>
                                        <p>Una vez <strong>confirmado</strong> el pago, tu pedido será procesado y enviado.</p>
                                        <p class="font-bold uppercase text-red-500">El pago no es contraentrega.</p>
                                        <p class="font-semibold italic text-shop-dark">*Reservamos tu pedido por 24 horas mientras esperamos el envío del comprobante de pago.</p>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="border-t border-gray-200 bg-gray-50">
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
                                        <p class="pt-1.5">Cuando envíes la captura escríbenos también el <strong>número de pedido {{ $order->order_number }}</strong>. Lo necesitamos para poder confirmar el pago.</p>
                                        <p>Una vez <strong>confirmado</strong> el pago, tu pedido será procesado y enviado.</p>
                                        <p class="font-bold uppercase text-red-500">El pago no es contraentrega.</p>
                                        <p class="font-semibold italic text-shop-dark">*Reservamos tu pedido por 24 horas mientras esperamos el envío del comprobante de pago.</p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="flex flex-col gap-2 border-t border-amber-100 bg-amber-50/40 p-5 sm:flex-row sm:justify-center">
                            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="fill-animated-btn relative inline-flex w-full items-center justify-center overflow-hidden rounded-full border border-black bg-teal-500 px-6 py-2.5 text-xs font-bold text-white transition-colors duration-300 sm:w-auto">
                                <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                                    <span class="fill aspect-square w-full rounded-full bg-shop-purple transition-transform duration-300 ease-out translate-y-full"></span>
                                </span>
                                <span class="relative z-10 inline-flex items-center gap-2">
                                    <x-lucide-send class="h-4 w-4" /> Enviar comprobante por WhatsApp
                                </span>
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Detalles de entrega --}}
            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Detalles de entrega</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div class="flex gap-3">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-shop-bg text-shop-dark"><x-lucide-map-pin class="h-6 w-6" /></span>
                        <div class="text-xs leading-5">
                            <p class="text-xs font-bold tracking-wide text-black">Envío a</p>
                            <p class="font-bold text-gray-500">{{ $order->customer?->full_name ?? '—' }}</p>
                            @if($order->customer?->phone)<p class="text-slate-500">{{ $order->customer?->phone ?? '' }}</p>@endif
                            @if($order->address?->address_line)<p class="text-slate-600">{{ $order->address->address_line }}</p>@endif
                            @if($order->address?->district)<p class="text-slate-600">{{ $order->address->district }}</p>@endif
                            @if($order->address?->reference)<p class="text-slate-500">Ref: {{ $order->address->reference }}</p>@endif
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-shop-bg text-shop-dark"><x-lucide-truck class="h-6 w-6" /></span>
                        <div class="text-xs leading-5">
                            <p class="text-xs font-bold tracking-wide text-black">Método de envío</p>
                            <p class="font-bold text-gray-500">{{ $order->shipping_type_label }} — {{ (float) $order->shipping_cost <= 0 ? 'Gratis' : 'S/ ' . number_format((float) $order->shipping_cost, 2) }}</p>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex items-start gap-3 rounded-xl bg-purple-50 p-4 ring-1 ring-purple-500/20">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center text-purple-700"><x-lucide-package class="h-6 w-6" /></span>
                    <div class="text-xs leading-5">
                        <p class="font-bold uppercase tracking-wide text-purple-700">Entrega estimada</p>
                        <p class="text-purple-800/90">{{ $etaMain }}</p>
                        <p class="mt-1 text-gray-500">{{ $etaSub }}</p>
                    </div>
                </div>
            </div>

            {{-- Qué sigue --}}
            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                <h2 class="font-neue text-lg font-black uppercase text-shop-dark">¿Qué sigue?</h2>
                <div class="mt-5">
                    <div class="relative flex gap-4 pb-6">
                        <span class="absolute left-[15px] top-8 h-[calc(100%-1.5rem)] w-px bg-slate-200"></span>
                        <span class="relative z-10 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white"><x-lucide-check class="h-4 w-4" /></span>
                        <div class="pt-1">
                            <p class="text-sm font-bold text-shop-dark">Pedido recibido</p>
                            <p class="text-xs text-slate-500">{{ $order->created_at?->format('d/m/Y h:i A') }}</p>
                        </div>
                    </div>
                    <div class="relative flex gap-4 pb-6">
                        <span class="absolute left-[15px] top-8 h-[calc(100%-1.5rem)] w-px bg-slate-200"></span>
                        <span class="relative z-10 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-shop-dark text-white"><x-lucide-package class="h-4 w-4" /></span>
                        <div class="pt-1">
                            <p class="text-sm font-bold text-shop-dark">En preparación</p>
                            <p class="text-xs text-slate-500">Confirmamos tu pago y preparamos tus productos.</p>
                        </div>
                    </div>
                    <div class="relative flex gap-4 pb-6">
                        <span class="absolute left-[15px] top-8 h-[calc(100%-1.5rem)] w-px bg-slate-200"></span>
                        <span class="relative z-10 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-lucide-truck class="h-4 w-4" /></span>
                        <div class="pt-1">
                            <p class="text-sm font-bold text-shop-dark">Enviado</p>
                            <p class="text-xs text-slate-500">Te avisaremos cuando tu pedido salga a entrega.</p>
                        </div>
                    </div>
                    @if(strtoupper((string) $order->shipping_type) === 'COURIER')
                    <div class="relative flex gap-4 pb-6">
                        <span class="absolute left-[15px] top-8 h-[calc(100%-1.5rem)] w-px bg-slate-200"></span>
                        <span class="relative z-10 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-lucide-message-square-text class="h-4 w-4" /></span>
                        <div class="pt-1">
                            <p class="text-sm font-bold text-shop-dark">Listo para recojo</p>
                            <p class="text-xs text-slate-500">Te avisaremos por WhatsApp cuando llegue a la agencia Shalom.</p>
                        </div>
                    </div>
                    @endif
                    <div class="relative flex gap-4">
                        <span class="relative z-10 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-lucide-map-pin class="h-4 w-4" /></span>
                        <div class="pt-1">
                            <p class="text-sm font-bold text-shop-dark">Entregado</p>
                            <p class="text-xs text-slate-500">{{ $etaShort }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ayuda --}}
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm p-6">
                    <h2 class="font-neue text-lg font-black uppercase text-shop-dark">¿Necesitas ayuda con tu pedido?</h2>
                <div class="p-6">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <a href="{{ route('shop.account.orders') }}" class="group flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3.5 transition hover:border-shop-dark hover:shadow-sm">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-shop-dark">
                                <x-lucide-package class="h-4 w-4" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-shop-dark">Seguir mi pedido</span>
                                <span class="block text-xs text-slate-500">Ver el estado de mi compra</span>
                            </span>
                            <x-lucide-external-link class="h-4 w-4 shrink-0 text-slate-400 transition group-hover:text-shop-dark" />
                        </a>

                        <a href="{{ route('shop.contact') }}" class="group flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3.5 transition hover:border-shop-dark hover:shadow-sm">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-shop-dark">
                                <x-lucide-message-circle class="h-4 w-4" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-shop-dark">Contactar soporte</span>
                                <span class="block text-xs text-slate-500">Respondemos en menos de 24 h</span>
                            </span>
                            <x-lucide-external-link class="h-4 w-4 shrink-0 text-slate-400 transition group-hover:text-shop-dark" />
                        </a>
                    </div>

                    <div class="mt-3 rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-xs font-bold text-shop-dark">Cambios y devoluciones:</p>
                        <p class="mt-0.5 text-xs leading-5 text-slate-500">Tienes 7 días para cambiar o devolver cualquier artículo en perfecto estado. Escríbenos y coordinamos la devolución.</p>
                    </div>
                </div>
            </div>

            {{-- Cierre --}}
            <div class="rounded-2xl border border-gray-100 bg-white p-6 text-center shadow-sm">
                <p class="font-neue text-base font-black text-shop-dark">Agradecemos tu compra y esperamos que disfrutes tus nuevas prendas.</p>
                <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">Cada compra nos ayuda a seguir creando prendas de calidad para ti.</p>
                <a href="{{ route('shop.products.index') }}" class="fill-animated-btn relative mt-5 inline-flex items-center justify-center overflow-hidden rounded-3xl border border-black bg-teal-500 px-8 py-3 text-sm font-semibold text-white transition-colors duration-300">
                    <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                        <span class="fill aspect-square w-full rounded-full bg-shop-purple transition-transform duration-300 ease-out translate-y-full"></span>
                    </span>
                    <span class="relative z-10">Seguir comprando</span>
                </a>
            </div>
        </div>
    </div>

    @include('shop.partials.benefits-strip')
@endsection
