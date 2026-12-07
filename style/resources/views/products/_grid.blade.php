{{-- Products grid partial (for AJAX) --}}
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3" data-products-grid>
    @forelse ($products as $product)
        @php
            $availability = $product->availability ?? 'AGOTADO';
            $badge = match ($availability) {
                'EN STOCK' => ['En stock', 'bg-emerald-100 text-emerald-700'],
                'STOCK BAJO' => ['Stock bajo', 'bg-amber-100 text-amber-700'],
                default => ['Agotado', 'bg-red-100 text-red-700'],
            };
            $units = (int) ($product->current_stock ?? 0);
            $sizeLabels = $product->sizes->pluck('name')->implode(', ');
            $topSelling = in_array($product->id, $topSellingIds ?? []);
            $featured = in_array($product->id, $featuredIds ?? []);
            $showBadge = $topSelling || $featured;
            $badgeLabel = $topSelling ? 'Más vendido' : 'Destacado';
            $badgeColor = $topSelling ? 'bg-purple-100 text-purple-700' : 'bg-amber-100 text-amber-700';
        @endphp
        <div @click="$dispatch('open-det-product-modal', { id: {{ $product->id }} })" class="rounded-2xl border border-[#E5E7EB] bg-white shadow-sm hover:border-[#7C3AED]/40 hover:shadow-md transition-all duration-200 overflow-hidden flex flex-col cursor-pointer">
            <div class="relative w-full h-[179px] bg-gray-100 flex items-center justify-center shrink-0">
                @if ($product->primary_image)
                    <img src="{{ asset('storage/' . $product->primary_image) }}" alt="{{ $product->product_name }}" class="w-full h-full object-cover">
                @else
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                @endif
                <span class="absolute right-2 top-2 text-[9px] font-semibold px-2 py-0.5 rounded-full {{ $badge[1] }}">{{ $badge[0] }}</span>
                @if ($showBadge)
                    <span class="absolute left-2 top-2 text-[9px] font-semibold px-2 py-0.5 rounded-full {{ $badgeColor }}">{{ $badgeLabel }}</span>
                @endif
            </div>
            <div class="px-2.5 py-2 flex flex-col flex-1">
                <p class="text-[11px] font-semibold leading-4 text-[#111827] truncate">{{ $product->product_name }}</p>
                <p class="text-[10px] leading-4 text-gray-400 truncate">{{ $product->sku }}</p>
                @if ($product->color_name)
                    <p class="text-[10px] leading-4 text-gray-500 truncate">Color: {{ $product->color_name }}</p>
                @endif
                @if ($sizeLabels)
                    <p class="text-[10px] leading-4 text-gray-500 truncate">Tallas: {{ $sizeLabels }}</p>
                @endif
                <div class="mt-auto pt-1">
                    <p class="text-sm font-semibold leading-5 text-[#111827]">S/. {{ number_format($product->price, 2) }}</p>
                    <p class="text-[10px] leading-4 text-gray-500">{{ $units }} {{ $units === 1 ? 'unidad' : 'unidades' }}</p>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-full flex flex-col items-center py-16" data-no-results>
            @if($hasActiveFilters)
                <div class="w-12 h-12 rounded-full bg-gray-50 flex items-center justify-center mb-3">
                    <x-lucide-search class="w-6 h-6 text-gray-400"/>
                </div>
                <p class="text-xs font-semibold text-[#111827] mb-0.5">No se encontraron coincidencias</p>
                <p class="text-[11px] text-gray-400">Intenta buscando con otro filtro</p>
            @else
                <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-3">
                    <x-lucide-package class="w-6 h-6 text-[#7C3AED]"/>
                </div>
                <p class="text-xs font-semibold text-[#111827] mb-0.5">No hay productos registrados</p>
                <p class="text-[11px] text-gray-400">Comienza creando un nuevo producto</p>
            @endif
        </div>
    @endforelse
</div>
<div class="mt-auto -mb-4 lg:-mb-5 bg-white rounded-xl border border-[#E5E7EB] shadow-sm">
    <div class="flex items-center justify-between px-4 py-2.5">
        <p class="text-[11px] text-gray-400">Mostrando {{ $products->count() }} productos</p>
        <div class="flex items-center gap-1">
            {{ $products->links('vendor.pagination.style') }}
        </div>
    </div>
</div>
