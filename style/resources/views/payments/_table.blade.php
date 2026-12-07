<div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden flex-1 flex flex-col -mb-4 lg:-mb-5">
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead>
                <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">N° Transacción</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Cliente</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Pedido</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Origen</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Tipo</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Método de pago</th>
                    <th class="py-2 px-4 font-semibold text-xs text-right border-r border-[#F3F4F6]">Monto</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Estado</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Fecha del pago</th>
                    <th class="py-2 px-4 font-semibold text-xs text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @if($payments->isEmpty())
                    <tr class="border-b border-[#F9FAFB]">
                        <td colspan="10" class="px-4 py-6">
                            <div class="flex flex-col items-center justify-center">
                                @if($hasActiveFilters)
                                    <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mb-2">
                                        <x-lucide-search class="w-6 h-6 text-gray-400" />
                                    </div>
                                    <p class="text-xs font-semibold text-[#111827] mb-0.5">No se encontraron coincidencias</p>
                                    <p class="text-[11px] text-gray-400">Intenta con otro filtro</p>
                                @else
                                    <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                        <x-lucide-credit-card class="w-6 h-6 text-[#7C3AED]" />
                                    </div>
                                    <p class="text-xs font-semibold text-[#111827] mb-0.5">No hay pagos registrados</p>
                                    <p class="text-[11px] text-gray-400">Los pagos aparecerán aquí cuando un pedido tenga una transacción asociada</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endif

                @foreach($payments as $payment)
                    @php
                        $customer = $payment->order?->customer;
                        $orderNumber = $payment->order?->order_number ?? '-';
                        $orderType = $payment->order?->type ?? 'Venta';
                        $origin = $payment->origin_label ?? '—';
                        $originClasses = $payment->order?->origin === 'WEB'
                            ? 'bg-emerald-50 text-emerald-700'
                            : 'bg-sky-50 text-sky-700';
                        $isWeb = $payment->order?->origin === 'WEB';
                        $statusClasses = $payment->payment_status_color ?? 'bg-gray-100 text-gray-700';
                        $statusLabel = $payment->payment_status_label ?? 'Pagado';
                    @endphp
                    <tr class="border-b border-[#F9FAFB] hover:bg-[#FAFBFC] transition">
                        <td class="py-2.5 px-4 font-semibold text-[#111827] border-r border-[#F9FAFB]">{{ $payment->transaction_code ?? 'PAG-00001' }}</td>
                        <td class="py-2.5 px-4 text-gray-700 border-r border-[#F9FAFB]">{{ $customer?->full_name ?? '—' }}</td>
                        <td class="py-2.5 px-4 font-mono text-gray-500 border-r border-[#F9FAFB]">{{ $orderNumber }}</td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium {{ $originClasses }}">
                                @if($isWeb)
                                    <x-lucide-globe class="w-3.5 h-3.5 shrink-0" />
                                @else
                                    <x-lucide-clipboard-pen class="w-3.5 h-3.5 shrink-0" />
                                @endif
                                {{ $origin }}
                            </span>
                        </td>
                        <td class="py-2.5 px-4 text-gray-600 border-r border-[#F9FAFB]">{{ $orderType }}</td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="inline-flex items-center gap-1.5 text-gray-500">
                                @if($payment->payment_method_icon_url)
                                    <img src="{{ $payment->payment_method_icon_url }}" alt="{{ $payment->payment_method_label }}" class="w-4 h-4 shrink-0 object-contain" loading="lazy" />
                                @else
                                    <x-dynamic-component :component="'lucide-' . $payment->payment_method_fallback_icon" class="w-4 h-4" />
                                @endif
                                {{ $payment->payment_method_label ?? 'Transferencia' }}
                            </span>
                        </td>
                        <td class="py-2.5 px-4 text-right font-semibold text-[#111827] border-r border-[#F9FAFB]">S/. {{ number_format((float) $payment->amount, 2) }}</td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $statusClasses }}">{{ $statusLabel }}</span>
                        </td>
                        <td class="py-2.5 px-4 text-gray-500 whitespace-nowrap border-r border-[#F9FAFB]">{{ $payment->paid_at ? $payment->paid_at->format('d/m/Y h:i A') : '-' }}</td>
                        <td class="py-2.5 px-4 text-center">
                            <div class="flex items-center justify-center gap-1">
                                @if($payment->payment_status === 'PENDING' && $payment->provider !== 'MERCADOPAGO')
                                    <button type="button" @click="confirmPayment({{ $payment->id }})" class="p-1.5 rounded-lg text-emerald-600 hover:text-emerald-700 hover:bg-emerald-50 transition" title="Confirmar pago" aria-label="Confirmar pago">
                                        <x-lucide-circle-check class="w-4 h-4" />
                                    </button>
                                @endif
                                @if($payment->payment_status === 'PENDING' && $payment->provider === 'MERCADOPAGO')
                                    <button type="button" @click="syncMercadoPago({{ $payment->id }})" class="p-1.5 rounded-lg text-sky-600 hover:text-sky-700 hover:bg-sky-50 transition" title="Sincronizar con Mercado Pago" aria-label="Sincronizar con Mercado Pago">
                                        <x-lucide-refresh-cw class="w-4 h-4" />
                                    </button>
                                @endif
                                <button type="button" @click="$dispatch('open-det-payment-modal', { id: {{ $payment->id }} })" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition" title="Ver detalles">
                                    <x-lucide-eye class="w-4 h-4" />
                                </button>
                                <button type="button" @click="printReceipt({{ $payment->id }})" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition" title="Imprimir comprobante">
                                    <x-lucide-printer class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex items-center justify-between px-4 py-2.5 border-t border-gray-100 mt-auto bg-white rounded-b-2xl">
        <p class="text-[11px] text-gray-400">Mostrando {{ $payments->firstItem() }}–{{ $payments->lastItem() }} de {{ $payments->total() }} pagos</p>
        <div class="flex items-center gap-1">
            {{ $payments->links('vendor.pagination.style') }}
        </div>
    </div>
</div>
