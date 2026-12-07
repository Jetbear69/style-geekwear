@extends('layouts.shop')

@section('content')
    @php
        $total = number_format((float) $order->total, 2);
        $method = $payment?->payment_method_label ?? 'Tarjeta';
        $paidAt = $payment?->paid_at;
        $waText = rawurlencode("Hola, consulto por el pago de mi pedido {$order->order_number}.");
        $waLink = "https://wa.me/51999999999?text={$waText}";
    @endphp

    <div class="mx-auto max-w-3xl px-4 py-14 sm:px-6 md:py-20 lg:px-8">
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

        <div class="text-center">
            @if($approved)
                <span class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-full bg-teal-100 text-teal-600">
                    <x-lucide-check class="h-8 w-8" />
                </span>
                <h1 class="mt-5 font-neue text-3xl font-black uppercase leading-tight text-shop-dark sm:text-4xl">¡Pago confirmado!</h1>
                <p class="mx-auto mt-2 max-w-md text-base leading-6 text-slate-500">
                    Recibimos tu pago correctamente. Ya estamos preparando tu pedido.
                </p>
            @elseif($rejected)
                <span class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <x-lucide-x class="h-8 w-8" />
                </span>
                <h1 class="mt-5 font-neue text-3xl font-black uppercase leading-tight text-shop-dark sm:text-4xl">No pudimos completar el pago</h1>
                <p class="mx-auto mt-2 max-w-md text-base leading-6 text-slate-500">
                    Mercado Pago rechazó la operación y no se realizó ningún cobro. Puedes intentarlo nuevamente con otra tarjeta o método.
                </p>
            @else
                <span class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                    <x-lucide-clock class="h-8 w-8" />
                </span>
                <h1 class="mt-5 font-neue text-3xl font-black uppercase leading-tight text-shop-dark sm:text-4xl">Estamos confirmando tu pago</h1>
                <p class="mx-auto mt-2 max-w-md text-base leading-6 text-slate-500">
                    Mercado Pago está procesando la operación. Esto puede tardar unos minutos; te avisaremos en cuanto se confirme.
                </p>
            @endif
        </div>

        @if($errors->any())
            <div class="mx-auto mt-6 max-w-md rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first('payment') }}
            </div>
        @endif

        <div class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Número de pedido</p>
                        <p class="mt-0.5 text-lg font-semibold tracking-wide text-shop-dark">{{ $order->order_number }}</p>
                    </div>
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold
                        {{ $approved ? 'bg-emerald-50 text-emerald-700' : ($rejected ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">
                        {{ $approved ? 'Pagado' : ($rejected ? 'Pago rechazado' : 'Pago pendiente') }}
                    </span>
                </div>
            </div>

            <dl class="divide-y divide-slate-100 px-6 py-2 text-sm">
                <div class="flex items-center justify-between py-3">
                    <dt class="text-slate-500">Total del pedido</dt>
                    <dd class="font-neue text-lg font-black text-shop-dark">S/ {{ $total }}</dd>
                </div>
                <div class="flex items-center justify-between py-3">
                    <dt class="text-slate-500">Método de pago</dt>
                    <dd class="font-semibold text-shop-dark">{{ $method }}</dd>
                </div>
                @if($payment?->provider_payment_id)
                    <div class="flex items-center justify-between py-3">
                        <dt class="text-slate-500">Operación Mercado Pago</dt>
                        <dd class="font-semibold text-shop-dark">{{ $payment->provider_payment_id }}</dd>
                    </div>
                @endif
                @if($paidAt)
                    <div class="flex items-center justify-between py-3">
                        <dt class="text-slate-500">Fecha de pago</dt>
                        <dd class="font-semibold text-shop-dark">{{ $paidAt->format('d/m/Y h:i A') }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="mt-7 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('shop.account.orders') }}"
               class="inline-flex w-full items-center justify-center gap-2 rounded-3xl bg-shop-dark px-7 py-3 text-sm font-semibold text-white transition hover:bg-black sm:w-auto">
                <x-lucide-package class="h-4 w-4" />
                Ver mis pedidos
            </a>

            @if($approved && $payment)
                <a href="{{ route('shop.account.orders.receipt', $payment->id) }}"
                   class="inline-flex w-full items-center justify-center gap-2 rounded-3xl border border-slate-300 bg-white px-7 py-3 text-sm font-semibold text-shop-dark transition hover:border-purple-500 hover:text-purple-600 sm:w-auto">
                    <x-lucide-download class="h-4 w-4" />
                    Descargar comprobante
                </a>
            @endif

            @if($retryable)
                <form method="POST" action="{{ route('cart.mp.retry', $order) }}" class="w-full sm:w-auto">
                    @csrf
                    <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-3xl border border-slate-300 bg-white px-7 py-3 text-sm font-semibold text-shop-dark transition hover:border-purple-500 hover:text-purple-600">
                        <x-lucide-rotate-ccw class="h-4 w-4" />
                        Reintentar pago
                    </button>
                </form>
            @endif

            <a href="{{ route('shop.home') }}"
               class="inline-flex w-full items-center justify-center gap-2 rounded-3xl border border-slate-300 bg-white px-7 py-3 text-sm font-semibold text-shop-dark transition hover:border-purple-500 hover:text-purple-600 sm:w-auto">
                Seguir comprando
            </a>
        </div>

        <p class="mt-8 text-center text-xs leading-5 text-slate-400">
            ¿Tienes alguna duda con tu pago?
            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="font-semibold text-shop-dark underline">Escríbenos por WhatsApp</a>
            indicando tu número de pedido.
        </p>
    </div>
@endsection
