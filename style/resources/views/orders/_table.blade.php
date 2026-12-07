{{-- Orders table partial (for AJAX) --}}
<div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden flex-1 flex flex-col -mb-4 lg:-mb-5">
    <div class="overflow-x-auto" data-orders-grid>
        <table class="w-full text-xs">
            <thead>
                <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">N° Pedido</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Cliente</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">DNI</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Teléfono</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Origen</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Tipo</th>
                    <th class="py-2 px-4 font-semibold text-xs text-right border-r border-[#F3F4F6]">Total</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Estado</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Fecha del pedido</th>
                    <th class="py-2 px-4 font-semibold text-xs text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @if($ordersPaginator->isEmpty())
                <tr class="border-b border-[#F9FAFB]">
                    <td colspan="10" class="px-4 py-6">
                        <div class="flex flex-col items-center justify-center">
                            @if($hasActiveFilters)
                                <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mb-2">
                                    <x-lucide-search class="w-6 h-6 text-gray-400" />
                                </div>
                                <p class="text-xs font-semibold text-[#090C17] mb-0.5">No se encontraron coincidencias</p>
                                <p class="text-[11px] text-gray-400">Intenta con otro filtro</p>
                            @else
                                <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                    <x-lucide-shopping-bag class="w-6 h-6 text-[#7C3AED]" />
                                </div>
                                <p class="text-xs font-semibold text-[#090C17] mb-0.5">No hay pedidos registrados</p>
                                <p class="text-[11px] text-gray-400">Comienza creando un nuevo pedido</p>
                            @endif
                        </div>
                    </td>
                </tr>
                @endif
                @foreach($ordersPaginator as $order)
                    <tr class="border-b border-[#F9FAFB] hover:bg-[#FAFBFC] transition">
                        <td class="py-2.5 px-4 font-semibold text-[#090C17] border-r border-[#F9FAFB]">{{ $order->order_number }}</td>
                        <td class="py-2.5 px-4 text-gray-700 border-r border-[#F9FAFB]">{{ $order->customer->full_name ?? '-' }}</td>
                        <td class="py-2.5 px-4 text-gray-600 border-r border-[#F9FAFB]">{{ $order->customer->dni ?? '-' }}</td>
                        <td class="py-2.5 px-4 text-gray-600 border-r border-[#F9FAFB]">{{ $order->customer->phone ?? '-' }}</td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            @if($order->origin === 'WEB')
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-medium">
                                    <x-lucide-globe class="w-3.5 h-3.5 shrink-0" />
                                    Web
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-medium">
                                    <x-lucide-clipboard-pen class="w-3.5 h-3.5 shrink-0" />
                                    Manual
                                </span>
                            @endif
                        </td>
                        <td class="py-2.5 px-4 text-gray-600 border-r border-[#F9FAFB]">{{ $order->type ?? '-' }}</td>
                        <td class="py-2.5 px-4 text-right font-semibold text-[#090C17] border-r border-[#F9FAFB]">S/. {{ number_format((float) $order->total, 2) }}</td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $order->status_color }}">{{ $order->status_label }}</span>
                        </td>
                        <td class="py-2.5 px-4 text-gray-600 border-r border-[#F9FAFB]">{{ $order->created_at ? $order->created_at->format('d/m/Y h:i A') : '-' }}</td>
                        <td class="py-2.5 px-4 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <button type="button" title="Ver detalle del pedido" @click="$dispatch('open-det-order-modal', { id: {{ $order->id }} })" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition">
                                    <x-lucide-eye class="w-4 h-4" />
                                </button>
                                <button type="button" title="Crear envío" @click="$dispatch('open-reg-shipment-modal', { id: {{ $order->id }}, status: '{{ $order->status }}' })" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition">
                                    <x-lucide-send class="w-4 h-4" />
                                </button>
                                @if (strtoupper((string) $order->shipping_type) === 'COURIER' && in_array($order->status, ['SHIPPING', 'READY_FOR_PICKUP'], true))
                                    <button type="button"
                                        title="{{ $order->status === 'READY_FOR_PICKUP' ? 'Reenviar aviso de recojo por WhatsApp' : 'Marcar listo para recojo y avisar por WhatsApp' }}"
                                        @click="notifyPickup({{ $order->id }}, @js($order->pickup_whatsapp_url), {{ $order->status === 'READY_FOR_PICKUP' ? 'true' : 'false' }})"
                                        class="p-1.5 rounded-lg text-gray-500 hover:text-emerald-600 hover:bg-emerald-50 transition">
                                        <x-lucide-message-square-text class="w-4 h-4" />
                                    </button>
                                @endif
                                <button type="button" title="Ver detalle del envío" @click="$dispatch('open-det-shipment-modal', { order_id: {{ $order->id }} })" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition">
                                    <x-lucide-truck class="w-4 h-4" />
                                </button>
                                @if (($order->status === 'PREPARING' || $order->status === 'PACKED') || ($order->status === 'SHIPPING' && $order->shipping_type === 'EXPRESS'))
                                    <button type="button" title="Cancelar pedido" @click="cancelOrder({{ $order->id }})" class="p-1.5 rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50 transition">
                                        <x-lucide-x-circle class="w-4 h-4" />
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="flex items-center justify-between px-4 py-2.5 border-t border-gray-100 mt-auto bg-white rounded-b-2xl">
        <p class="text-[11px] text-gray-400">Mostrando {{ $ordersPaginator->firstItem() }}–{{ $ordersPaginator->lastItem() }} de {{ $ordersPaginator->total() }} pedidos</p>
        <div class="flex items-center gap-1">
            {{ $ordersPaginator->links('vendor.pagination.style') }}
        </div>
    </div>
</div>
