<div x-data="{
    open: false,
    loading: false,
    product: null,
    openModal(detail) {
        if (!detail || !detail.id) { this.closeModal(); return; }
        this.product = null;
        this.loading = true;
        this.open = true;
        document.body.style.overflow = 'hidden';
        fetch(`/admin/products/${detail.id}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
        .then(async response => {
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();
            if (!response.ok || !contentType.includes('application/json')) {
                let message = 'No se pudo cargar el producto.';
                try { const data = JSON.parse(text); message = data.message || message; } catch { message = text || message; }
                throw new Error(message);
            }
            return JSON.parse(text);
        })
        .then(data => {
            const genderLabels = { WOMAN: 'Mujer', MAN: 'Hombre', KIDS: 'Niños', UNISEX: 'Unisex' };
            this.product = {
                id: data.id,
                name: data.product_name,
                sku: data.sku,
                color: data.color_name,
                category: data.category_name,
                collection: data.collection_name,
                gender: genderLabels[data.gender] || data.gender || 'Sin género',
                short_description: data.short_description,
                price: data.price,
                current_stock: data.current_stock,
                minimum_stock: data.minimum_stock,
                availability: data.availability,
                updated_at: data.updated_at,
                primary_image: data.primary_image ? '/storage/' + data.primary_image : null,
                variants: (data.sizes || []).map(s => {
                    const stock = s.pivot?.stock ?? 0;
                    const min = s.pivot?.minimum_stock ?? 0;
                    return {
                        id: s.id,
                        name: s.name || s.size_name,
                        stock: stock,
                        availability: stock <= 0 ? 'Agotado' : (min > 0 && stock <= min ? 'Stock bajo' : 'En stock'),
                        updated_at: s.updated_at || s.pivot?.updated_at || null,
                    };
                }),
            };
        })
        .catch(error => { console.error(error); showToast(error.message || 'Error al cargar el producto.', 'error'); this.closeModal(); })
        .finally(() => { this.loading = false; });
    },
    closeModal() { this.open = false; document.body.style.overflow = ''; },
}" @open-det-product-modal.window="openModal($event.detail)" x-effect="document.body.style.overflow = open ? 'hidden' : ''">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()"
        @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0">
                <h2 class="text-sm font-semibold text-gray-900">Información del producto</h2>
                <button @click="closeModal()" class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            <div class="flex-1 min-h-0 overflow-y-auto p-6 modal-scroll" style="scrollbar-width: thin; scrollbar-color: #A78BFA #F3F4F6;">
                <style>
                    .modal-scroll::-webkit-scrollbar { width: 6px; }
                    .modal-scroll::-webkit-scrollbar-track { background: #F3F4F6; }
                    .modal-scroll::-webkit-scrollbar-thumb { background: #A78BFA; border-radius: 3px; }
                </style>
                <template x-if="loading">
                    <div class="flex items-center justify-center py-16">
                        <div class="w-6 h-6 border-2 border-[#7C3AED] border-t-transparent rounded-full animate-spin"></div>
                    </div>
                </template>
                <template x-if="product">
                    <div class="space-y-6">
                        <div class="flex items-center gap-3">
                            <h3 class="text-base font-semibold text-[#090C17]" x-text="product.name"></h3>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                                :class="{
                                    'bg-emerald-50 text-emerald-700': product.availability === 'En stock',
                                    'bg-amber-50 text-amber-700': product.availability === 'Stock bajo',
                                    'bg-red-50 text-red-700': product.availability === 'Agotado'
                                }"
                                x-text="product.availability"></span>
                        </div>

                        <div class="flex justify-center">
                            <div class="w-1/2 aspect-square border border-dashed border-[#DDD6FE] rounded-xl bg-[#F5F3FF] flex items-center justify-center overflow-hidden">
                                <template x-if="product.primary_image">
                                    <img :src="product.primary_image" class="w-full h-full object-cover rounded-xl" alt="">
                                </template>
                                <template x-if="!product.primary_image">
                                    <div class="flex flex-col items-center justify-center">
                                        <x-lucide-package class="w-8 h-8 text-gray-400 mb-2" />
                                        <p class="text-[11px] text-gray-500 font-medium">Sin imagen</p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-4">
                            <div class="space-y-4">
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">SKU</label>
                                    <p class="text-xs text-[#374151]" x-text="product.sku"></p>
                                </div>
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Categoría</label>
                                    <p class="text-xs text-[#374151]" x-text="product.category || 'Sin categoría'"></p>
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Color</label>
                                    <p class="text-xs text-[#374151]" x-text="product.color || 'Sin color'"></p>
                                </div>
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Colección</label>
                                    <p class="text-xs text-[#374151]" x-text="product.collection || 'Sin Colección'"></p>
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Género</label>
                                    <p class="text-xs text-[#374151]" x-text="product.gender"></p>
                                </div>
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Precio (S/)</label>
                                    <p class="text-sm font-semibold text-[#090C17]" x-text="product.price ? parseFloat(product.price).toFixed(2) : '0.00'"></p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Descripción</label>
                            <p class="text-xs text-[#374151] leading-relaxed" x-text="product.short_description || 'Sin descripción'"></p>
                        </div>

                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-gray-700">Stock por talla</label>
                            <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-center">Talla</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-center">Stock Actual</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-center">Disponibilidad</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs whitespace-nowrap text-center">Última actualización</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="variant in product.variants" :key="variant.id">
                                            <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] text-center font-semibold" x-text="variant.name"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] text-center" x-text="variant.stock"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-center">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                                        :class="{
                                                            'bg-emerald-50 text-emerald-700': variant.availability === 'En stock',
                                                            'bg-amber-50 text-amber-700': variant.availability === 'Stock bajo',
                                                            'bg-red-50 text-red-700': variant.availability === 'Agotado'
                                                        }"
                                                        x-text="variant.availability"></span>
                                                </td>
                                                <td class="py-3 px-3 text-xs text-[#374151] text-center" x-text="variant.updated_at ? new Date(variant.updated_at).toLocaleString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }) : '-'"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="!product.variants || product.variants.length === 0">
                                            <td colspan="4" class="px-4 py-6 text-center text-[11px] text-gray-400">Sin tallas registradas</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="shrink-0 px-6 py-4 flex items-center justify-end bg-white border-t border-gray-100">
                <button type="button" @click="closeModal()"
                    class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-2 font-semibold hover:bg-[#374151] transition">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
