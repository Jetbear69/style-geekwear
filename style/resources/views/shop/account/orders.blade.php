@extends('shop.account.layout')

@section('account_title', 'Mis pedidos')

@section('account_content')
    <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Últimos pedidos</h2>

            {{-- Filtro por estado --}}
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" @click="open = !open" class="inline-flex items-center gap-2 rounded-2xl border border-black bg-white px-4 py-2 text-xs font-semibold text-shop-dark transition hover:bg-slate-50" aria-haspopup="menu" x-bind:aria-expanded="open ? 'true' : 'false'">
                    <x-lucide-filter class="h-3.5 w-3.5" />
                    @php $statusLabels = ['PREPARING' => 'En preparación', 'PACKED' => 'Empaquetado', 'SHIPPING' => 'Enviado', 'READY_FOR_PICKUP' => 'Listo para recojo', 'DELIVERED' => 'Entregado', 'CANCEL' => 'Cancelado']; @endphp
                    {{ $statusLabels[request('status')] ?? 'Todos los estados' }}
                    <x-lucide-chevron-down class="h-4 w-4 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                </button>
                <div x-show="open" x-cloak x-transition class="absolute right-0 top-full z-50 mt-2 w-52 overflow-hidden rounded-xl border border-gray-100 bg-white py-1 shadow-lg" role="menu">
                    <a href="{{ route('shop.account.orders') }}" class="flex items-center justify-between gap-2 px-4 py-2 text-xs font-medium text-slate-600 transition hover:bg-shop-bg hover:text-shop-dark" role="menuitem">Todos los estados @if(!request('status'))<x-lucide-check class="h-3.5 w-3.5 text-teal-500" />@endif</a>
                    @foreach($statusLabels as $value => $label)
                        <a href="{{ route('shop.account.orders', ['status' => $value]) }}" class="flex items-center justify-between gap-2 px-4 py-2 text-xs font-medium text-slate-600 transition hover:bg-shop-bg hover:text-shop-dark" role="menuitem">{{ $label }} @if(request('status') === $value)<x-lucide-check class="h-3.5 w-3.5 text-teal-500" />@endif</a>
                    @endforeach
                </div>
            </div>
        </div>

        @if($orders->isEmpty())
            @if($hasFilters)
                <div class="mt-5 rounded-xl bg-shop-bg p-8 text-center">
                    <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-white text-shop-dark"><x-lucide-search-x class="h-5 w-5" /></span>
                    <p class="mt-3 text-sm font-bold text-shop-dark">Sin resultados para este filtro.</p>
                    <p class="mt-1 text-xs text-slate-500">Prueba con otro estado o quita la búsqueda.</p>
                    <a href="{{ route('shop.account.orders') }}" class="mt-4 inline-flex items-center justify-center gap-1.5 rounded-3xl border border-black bg-black px-6 py-2.5 text-xs font-bold text-white transition hover:text-white"><x-lucide-x class="h-3.5 w-3.5" /> Limpiar filtros</a>
                </div>
            @else
                <div class="mt-5 rounded-xl bg-shop-bg p-8 text-center">
                    <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-white text-shop-dark"><x-lucide-package class="h-5 w-5" /></span>
                    <p class="mt-3 text-sm font-bold text-shop-dark">Todavía no tienes pedidos.</p>
                    <p class="mt-1 text-xs text-slate-500">Explora el catálogo y encuentra tu próximo diseño.</p>
                    <a href="{{ route('shop.products.index') }}" class="mt-4 inline-flex items-center justify-center rounded-3xl border border-black bg-black px-6 py-2.5 text-xs font-bold text-white transition hover:text-white">Explorar tienda</a>
                </div>
            @endif
        @else
            <div class="mt-5 overflow-x-auto rounded-xl border border-slate-100" tabindex="0" role="region" aria-label="Historial de pedidos">
                <table class="w-full min-w-[800px] whitespace-nowrap text-left text-xs">
                    <thead>
                        <tr class="bg-shop-bg text-[11px] uppercase tracking-wide text-slate-500">
                            <th class="px-4 py-3 font-bold">Pedido</th>
                            <th class="px-4 py-3 font-bold">Fecha</th>
                            <th class="px-4 py-3 text-right font-bold">Total</th>
                            <th class="px-4 py-3 font-bold">Estado</th>
                            <th class="px-4 py-3 font-bold">Pago</th>
                            <th class="px-4 py-3 font-bold">Comprobante</th>
                            <th class="px-4 py-3 text-right font-bold">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($orders as $order)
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
                                <td class="px-4 py-3">
                                    @if($pay && $pay->payment_status === 'APPROVED')
                                        <a href="{{ route('shop.account.orders.receipt', $pay->id) }}" class="inline-flex items-center gap-1 rounded-full border border-slate-200 px-3 py-1.5 text-[11px] font-bold text-shop-dark transition hover:border-purple-700 hover:text-purple-700" title="Descargar comprobante">
                                            <x-lucide-download class="h-3.5 w-3.5" /> Descargar
                                        </a>
                                    @else
                                        <span class="text-[11px] text-slate-400">—</span>
                                    @endif
                                </td>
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
                                        @if($order->canBeCancelledByCustomer())
                                            <button type="button" data-order-cancel="{{ $order->id }}" data-order-number="{{ $order->order_number }}" class="inline-flex items-center gap-1 rounded-full border border-red-200 px-3 py-1.5 text-[11px] font-bold text-red-600 transition hover:bg-red-50" title="Cancelar pedido">Cancelar</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-5 flex justify-center">{{ $orders->onEachSide(1)->links('vendor.pagination.style') }}</div>
        @endif
    </section>

    @include('shop.account.partials.order-modal')
@endsection
