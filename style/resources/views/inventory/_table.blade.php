{{-- Inventory table partial (for AJAX) --}}
<div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden flex-1 flex flex-col -mb-4 lg:-mb-5">
    <div class="overflow-x-auto" data-products-grid>
        <table class="w-full text-xs">
            <thead>
                <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">SKU</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Foto</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Producto</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Categoría</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Colección</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Color</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Tallas</th>
                    <th class="py-2 px-4 font-semibold text-xs text-right border-r border-[#F3F4F6]">Precio</th>
                    <th class="py-2 px-4 font-semibold text-xs text-right border-r border-[#F3F4F6]">Stock Total</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Disponibilidad</th>
                    <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Estado</th>
                    <th class="py-2 px-4 font-semibold text-xs text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @if($productsPaginator->isEmpty())
                <tr class="border-b border-[#F9FAFB]">
                    <td colspan="12" class="px-4 py-6">
                        <div class="flex flex-col items-center justify-center">
                            @if($hasActiveFilters)
                                <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mb-2">
                                    <x-lucide-search class="w-6 h-6 text-gray-400" />
                                </div>
                                <p class="text-xs font-semibold text-[#090C17] mb-0.5">No se encontraron coincidencias</p>
                                <p class="text-[11px] text-gray-400">Intenta con otro filtro</p>
                            @else
                                <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                    <x-lucide-package class="w-6 h-6 text-[#7C3AED]" />
                                </div>
                                <p class="text-xs font-semibold text-[#090C17] mb-0.5">No hay productos registrados</p>
                                <p class="text-[11px] text-gray-400">Comienza creando un nuevo registro</p>
                            @endif
                        </div>
                    </td>
                </tr>
                @endif
                @foreach($productsPaginator as $product)
                    @php
                        $sizesForProduct = $productSizes[$product->id] ?? collect();
                        $stockTotal = (int) ($product->current_stock ?? 0);
                        $minimumStock = (int) ($product->minimum_stock ?? 0);
                        $availability = match (true) {
                            $stockTotal <= 0 => 'Agotado',
                            $stockTotal <= $minimumStock && $minimumStock > 0 => 'Stock bajo',
                            default => 'En stock',
                        };
                        $statusLabel = $product->status === 'ACTIVE' ? 'Activo' : 'Inactivo';
                        $statusClasses = $product->status === 'ACTIVE'
                            ? 'bg-emerald-50 text-emerald-700'
                            : 'bg-red-50 text-red-700';
                        $availabilityClasses = match($availability) {
                            'En stock' => 'bg-emerald-50 text-emerald-700',
                            'Stock bajo' => 'bg-amber-50 text-amber-700',
                            'Agotado' => 'bg-red-50 text-red-700',
                            default => 'bg-gray-100 text-gray-600',
                        };
                    @endphp
                    <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="text-xs font-semibold text-[#111827]">{{ $product->sku }}</span>
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            @if($product->primary_image)
                                <img src="{{ asset('storage/' . $product->primary_image) }}" alt="{{ $product->product_name }}" class="w-[43px] h-[43px] rounded-lg object-cover border border-[#E5E7EB]">
                            @else
                                <div class="w-[43px] h-[43px] rounded-lg bg-gray-100 border border-[#E5E7EB] flex items-center justify-center text-gray-400 text-[10px]">IMG</div>
                            @endif
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="text-xs text-[#374151]">{{ $product->product_name }}</span>
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="text-xs text-[#374151]">{{ $product->category_name ?: '-' }}</span>
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="text-xs text-[#374151]">{{ $product->collection_name ?: 'Sin Colección' }}</span>
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="text-xs text-[#374151]">{{ $product->color_name ?: '-' }}</span>
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="text-xs text-[#374151]">{{ $sizesForProduct->pluck('size_name')->join(', ') ?: '-' }}</span>
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB] whitespace-nowrap text-right">
                            <span class="text-xs font-semibold text-[#111827]">S/. {{ number_format((float) $product->price, 2) }}</span>
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB] whitespace-nowrap text-center">
                            <span class="text-xs font-semibold text-[#111827]">{{ $stockTotal }}</span>
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $availabilityClasses }}">{{ $availability }}</span>
                        </td>
                        <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $statusClasses }}">{{ $statusLabel }}</span>
                        </td>
                        <td class="py-2.5 px-4">
                            <div class="flex items-center justify-center gap-1">
                                <button type="button" title="Editar" @click="$dispatch('open-edit-inventory-modal', { id: {{ $product->id }} })" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition">
                                    <x-lucide-square-pen class="w-4 h-4" />
                                </button>
                                <button type="button" title="Detalles" @click="$dispatch('open-det-inventory-modal', { id: {{ $product->id }}, product_name: '{{ addslashes($product->product_name) }}' })" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition">
                                    <x-lucide-eye class="w-4 h-4" />
                                </button>
                                <button type="button" title="Movimientos" @click="$dispatch('open-mov-inventory-modal', { id: {{ $product->id }} })" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div id="inventory-pagination" class="flex items-center justify-between px-4 py-2.5 border-t border-gray-100 mt-auto bg-white rounded-b-2xl">
        <p class="text-[11px] text-gray-400">Mostrando {{ $productsPaginator->firstItem() }}-{{ $productsPaginator->lastItem() }} de {{ $productsPaginator->total() }} productos</p>
        <div class="flex items-center gap-1">
            {{ $productsPaginator->links('vendor.pagination.style') }}
        </div>
    </div>
</div>
