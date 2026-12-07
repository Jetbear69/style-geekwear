{{-- Customer table + pagination (reused for AJAX partial and initial load) --}}
<div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden flex-1 flex flex-col -mb-4 lg:-mb-5">
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead>
                <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">
                        Cliente
                    </th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">
                        DNI
                    </th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">
                        Correo
                    </th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">
                        Teléfono
                    </th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">
                        Total de pedidos
                    </th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">
                        Cantidad total gastada
                    </th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">
                        Estado
                    </th>
                    <th class="py-2 px-4 font-semibold text-xs text-center">
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                        <td class="py-[12.5px] px-4 border-r border-[#F9FAFB]">
                            <span class="text-xs font-semibold text-[#111827]">{{ $customer->full_name }}</span>
                        </td>
                        <td class="py-[12.5px] px-4 border-r border-[#F9FAFB] whitespace-nowrap">
                            <span class="text-xs text-[#374151]">{{ $customer->dni ?? '—' }}</span>
                        </td>
                        <td class="py-[12.5px] px-4 border-r border-[#F9FAFB]">
                            <span class="text-xs text-[#374151]">{{ $customer->email }}</span>
                        </td>
                        <td class="py-[12.5px] px-4 border-r border-[#F9FAFB] whitespace-nowrap">
                            <span class="text-xs text-[#374151]">{{ $customer->phone ?? '—' }}</span>
                        </td>
                        <td class="py-[12.5px] px-4 border-r border-[#F9FAFB] whitespace-nowrap text-center">
                            <span class="text-xs font-semibold text-[#111827]">{{ $customer->orders_count ?? 0 }}</span>
                        </td>
                        <td class="py-[12.5px] px-4 border-r border-[#F9FAFB] whitespace-nowrap text-right">
                            <span class="text-xs font-semibold text-[#111827]">S/ {{ number_format($customer->total_spent ?? 0, 2) }}</span>
                        </td>
                        <td class="py-[12.5px] px-4 border-r border-[#F9FAFB]">
                            @if($customer->status === 'ACTIVE')
                                <span class="inline-flex items-center gap-1 text-[10px] font-medium px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Activo
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-[10px] font-medium px-2.5 py-1 rounded-full bg-red-50 text-red-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                    Inactivo
                                </span>
                            @endif
                        </td>
                        <td class="py-[12.5px] px-4">
                            <div class="flex items-center justify-center gap-1">
                                <button
                                    type="button"
                                    class="p-2 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition"
                                    title="Editar"
                                    @click="$dispatch('open-edit-customer-modal', @js([
                                        'id' => $customer->id,
                                        'first_name' => $customer->first_name,
                                        'last_name' => $customer->last_name,
                                        'dni' => $customer->dni ?? '',
                                        'email' => $customer->email,
                                        'phone' => $customer->phone ?? '',
                                        'status' => $customer->status,
                                    ]))"
                                >
                                    <x-lucide-square-pen class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-6">
                            <div class="flex flex-col items-center justify-center">
                                @if($hasActiveFilters)
                                    <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mb-2">
                                        <x-lucide-search class="w-6 h-6 text-gray-400" />
                                    </div>
                                    <p class="text-xs font-semibold text-[#090C17] mb-0.5">No se encontraron coincidencias</p>
                                    <p class="text-[11px] text-gray-400">Intenta con otro filtro</p>
                                @else
                                    <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                        <x-lucide-users class="w-6 h-6 text-[#7C3AED]" />
                                    </div>
                                    <p class="text-xs font-semibold text-[#090C17] mb-0.5">No hay clientes registrados</p>
                                    <p class="text-[11px] text-gray-400">Comienza creando un nuevo cliente</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- PAGINACIÓN --}}
    <div class="flex items-center justify-between px-4 py-2 border-t border-gray-100 mt-auto bg-white rounded-b-2xl">
        <p class="text-[11px] text-gray-400">Mostrando {{ $customers->firstItem() }}–{{ $customers->lastItem() }} de {{ $customers->total() }} clientes</p>
        <div class="flex items-center gap-1">
            {{ $customers->links('vendor.pagination.style') }}
        </div>
    </div>
</div>
