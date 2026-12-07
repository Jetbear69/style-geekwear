@extends('shop.account.layout')

@section('account_title', 'Mi cuenta')

@section('account_content')
    <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Información de la cuenta</h2>
            <a href="{{ route('shop.account.settings') }}#profile-form" class="inline-flex items-center gap-1.5 rounded-3xl border border-black bg-white px-5 py-2 text-xs font-bold text-shop-dark transition hover:bg-slate-50"><x-lucide-pencil class="h-3.5 w-3.5" /> Editar información</a>
        </div>
        <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-[11px] font-bold tracking-wide text-slate-400">Nombre completo</dt>
                <dd class="mt-0.5 text-sm font-semibold text-shop-dark">{{ $customer->full_name ?: 'Sin registrar' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-bold tracking-wide text-slate-400">Correo electrónico</dt>
                <dd class="mt-0.5 text-sm font-semibold text-shop-dark">{{ $customer->email }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-bold tracking-wide text-slate-400">DNI</dt>
                <dd class="mt-0.5 text-sm font-semibold text-shop-dark">{{ $customer->dni ?? 'Sin registrar' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-bold tracking-wide text-slate-400">Teléfono</dt>
                <dd class="mt-0.5 text-sm font-semibold text-shop-dark">{{ $customer->phone ?? 'Sin registrar' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-bold tracking-wide text-slate-400">Miembro desde</dt>
                <dd class="mt-0.5 text-sm font-semibold text-shop-dark">{{ $customer->created_at?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-bold tracking-wide text-slate-400">Pedidos realizados</dt>
                <dd class="mt-0.5 text-sm font-semibold text-shop-dark">{{ $customer->orders_count ?? $recentOrders->count() }}</dd>
            </div>
        </dl>
    </section>

    <section class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Mis pedidos</h2>
            <a href="{{ route('shop.account.orders') }}" class="group inline-flex items-center gap-1 text-xs font-bold text-shop-dark transition ">Ver todos los pedidos <x-lucide-arrow-right class="h-4 w-4 text-teal-500 transition-transform duration-500 ease-out group-hover:-rotate-45" /></a>
        </div>
        @if($recentOrders->isEmpty())
            <div class="mt-4 rounded-xl bg-shop-bg p-6 text-center">
                <p class="text-sm font-semibold text-shop-dark">Todavía no tienes pedidos.</p>
                <a href="{{ route('shop.products.index') }}" class="mt-3 inline-flex items-center justify-center rounded-3xl border border-black bg-black px-6 py-2.5 text-xs font-bold text-white transition hover:text-white">Explorar tienda</a>
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-100" tabindex="0" role="region" aria-label="Pedidos recientes">
                <table class="w-full min-w-[640px] text-left text-xs">
                    <thead>
                        <tr class="bg-shop-bg text-[11px] uppercase tracking-wide text-slate-500">
                            <th class="px-4 py-3 font-bold">Pedido</th>
                            <th class="px-4 py-3 font-bold">Fecha</th>
                            <th class="px-4 py-3 text-right font-bold">Total</th>
                            <th class="px-4 py-3 font-bold">Estado</th>
                            <th class="px-4 py-3 font-bold">Pago</th>
                            <th class="px-4 py-3 text-right font-bold">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentOrders as $order)
                            @php
                                $pay = $order->payments->first();
                                $canRetry = $pay
                                    && $pay->provider === 'MERCADOPAGO'
                                    && in_array($pay->payment_status, ['PENDING', 'REJECTED'], true)
                                    && ! in_array($order->status, ['CANCEL', 'CANCELLED'], true);
                            @endphp
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-4 py-3 font-bold text-shop-dark">{{ $order->order_number }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $order->created_at?->format('d/m/Y h:i A') }}</td>
                                <td class="px-4 py-3 text-right font-bold text-shop-dark">S/ {{ number_format($order->total, 2) }}</td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $order->status_color }}">{{ $order->status_label }}</span></td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $pay?->payment_status_color ?? 'bg-gray-100 text-gray-700' }}">{{ $pay?->payment_status_label ?? '—' }}</span></td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button" data-order-detail="{{ $order->id }}" class="inline-flex items-center gap-1 rounded-full border border-slate-200 px-3 py-1.5 text-[11px] font-bold text-shop-dark transition hover:border-purple-700 hover:text-purple-700">Ver detalles</button>
                                        @if($canRetry)
                                            <form method="POST" action="{{ route('cart.mp.retry', $order) }}" target="_blank" class="inline-flex">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-full border border-purple-200 px-3 py-1.5 text-[11px] font-bold text-purple-700 transition hover:bg-purple-50" title="Abrir Mercado Pago en otra pestaña">
                                                    <x-lucide-credit-card class="h-3.5 w-3.5" /> Pagar ahora
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @include('shop.account.partials.order-modal')
@endsection
