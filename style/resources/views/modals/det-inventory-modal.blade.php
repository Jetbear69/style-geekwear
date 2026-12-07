<div x-data="{
    open: false,
    loading: false,
    product: null,
    genderLabels: {
        WOMAN: 'Mujer',
        MAN: 'Hombre',
        KIDS: 'Niños',
        UNISEX: 'Unisex',
    },
    openModal(product) {
        if (!product || !product.id) {
            this.closeModal();
            return;
        }

        this.product = null;
        this.loading = true;
        document.body.style.overflow = 'hidden';

        fetch(`/admin/inventory/${product.id}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        })
        .then(async response => {
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();

            if (!response.ok || !contentType.includes('application/json')) {
                let message = 'No se pudo cargar el detalle del producto.';
                try {
                    const data = JSON.parse(text);
                    message = data.message || message;
                } catch {
                    message = text || message;
                }
                throw new Error(message);
            }

            return JSON.parse(text);
        })
        .then(data => {
            const product = {
                id: data.id,
                name: data.product_name,
                sku: data.sku,
                status: data.status,
                category: data.category_id ? { id: data.category_id, name: data.category_name } : null,
                collection: data.collection_name ? { id: data.collection_id, name: data.collection_name } : null,
                color: data.color_id ? { id: data.color_id, name: data.color_name } : null,
                gender: data.gender,
                short_description: data.short_description,
                price: data.price,
                cost: data.cost,
                current_stock: data.current_stock,
                minimum_stock: data.minimum_stock,
                availability: data.availability,
                updated_at: data.updated_at,
                primary_image: data.primary_image ? '/storage/' + data.primary_image : null,
                variants: (data.sizes || []).map(size => ({
                    id: size.id,
                    name: size.name,
                    stock: size.pivot?.stock ?? 0,
                    minimum_stock: size.pivot?.minimum_stock ?? 0,
                    availability: size.pivot?.stock <= 0 ? 'Agotado' : (size.pivot?.stock <= (size.pivot?.minimum_stock ?? 0) ? 'Stock bajo' : 'En stock'),
                    status: size.pivot?.status ?? 'ACTIVE',
                    created_at: size.pivot?.created_at ?? null,
                })),
            };
            this.product = product;
            this.open = true;
        })
        .catch(error => {
            console.error(error);
            showToast(error.message || 'Error al cargar el producto.', 'error');
            this.closeModal();
        })
        .finally(() => {
            this.loading = false;
        });
    },
    closeModal() {
        this.open = false;
        document.body.style.overflow = '';
    },
}" @open-det-inventory-modal.window="openModal($event.detail)" x-effect="document.body.style.overflow = open ? 'hidden' : ''">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()"
        @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0">
                <h2 class="text-sm font-semibold text-gray-900">Detalle del producto</h2>
                <button @click="closeModal()"
                    class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-6 modal-scroll" style="scrollbar-width: thin; scrollbar-color: #A78BFA #F3F4F6;">
                <style>
                    .modal-scroll::-webkit-scrollbar { width: 6px; }
                    .modal-scroll::-webkit-scrollbar-track { background: #F3F4F6; }
                    .modal-scroll::-webkit-scrollbar-thumb { background: #A78BFA; border-radius: 3px; }
                </style>
                <template x-if="product">
                    <div class="space-y-6">
                        <div class="flex items-center gap-6">
                            <div class="w-[260px] h-[260px] border border-dashed border-[#DDD6FE] rounded-xl bg-[#F5F3FF] flex items-center justify-center overflow-hidden shrink-0">
                                <template x-if="product.primary_image">
                                    <img :src="product.primary_image" class="w-full h-full object-cover rounded-xl">
                                </template>
                                <template x-if="!product.primary_image">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-400 mb-2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        <p class="text-[11px] text-gray-500 font-medium">Sin imagen</p>
                                    </div>
                                </template>
                            </div>
                            <div class="flex-1 space-y-3">
                                <div class="flex items-center justify-start gap-6">
                                    <h3 class="text-base font-semibold text-[#090C17]" x-text="product.name"></h3>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                                        :class="product.status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'"
                                        x-text="product.status === 'ACTIVE' ? 'Activo' : 'Inactivo'">
                                    </span>
                                </div>
                                <div class="flex items-center gap-6">
                                    <div class="text-xs text-[#374151]">
                                        <span class="text-xs font-medium text-gray-700">SKU:</span> <span x-text="product.sku"></span>
                                    </div>
                                    <div class="inline-flex items-center gap-1.5">
                                        <span class="text-xs font-medium text-gray-700">Disponibilidad:</span>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                            :class="{
                                                'bg-emerald-50 text-emerald-700': product.availability === 'En stock',
                                                'bg-amber-50 text-amber-700': product.availability === 'Stock bajo',
                                                'bg-red-50 text-red-700': product.availability === 'Agotado'
                                            }"
                                            x-text="product.availability">
                                        </span>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Categoría</label>
                                        <p class="text-xs text-[#374151]" x-text="product.category?.name || 'Sin categoría'"></p>
                                    </div>
                                    <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Colección</label>
                                        <p class="text-xs text-[#374151]" x-text="product.collection?.name || 'Sin Colección'"></p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Color</label>
                                        <p class="text-xs text-[#374151]" x-text="product.color?.name || 'Sin color'"></p>
                                    </div>
                                    <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] py-2.5 px-4">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Género</label>
                                        <p class="text-xs text-[#374151]" x-text="genderLabels[product.gender] || product.gender || 'Sin género'"></p>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Descripción breve</label>
                                    <p class="text-xs text-[#374151] leading-relaxed" x-text="product.short_description || 'Sin descripción'"></p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-gray-700">Precios y stock</label>
                            <div class="grid grid-cols-4 gap-3">
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] p-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Precio de venta (S/)</label>
                                    <p class="text-sm font-semibold text-[#090C17]" x-text="product.price ? parseFloat(product.price).toFixed(2) : '0.00'"></p>
                                </div>
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] p-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Costo (S/)</label>
                                    <p class="text-sm font-semibold text-[#090C17]" x-text="product.cost ? parseFloat(product.cost).toFixed(2) : '0.00'"></p>
                                </div>
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] p-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Stock total</label>
                                    <p class="text-sm font-semibold text-[#090C17]" x-text="product.current_stock || 0"></p>
                                </div>
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] p-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Stock mínimo</label>
                                    <p class="text-sm font-semibold text-[#090C17]" x-text="product.minimum_stock || 0"></p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-gray-700">Variantes (Tallas)</label>
                            <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Talla</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Stock Actual</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Disponibilidad</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Estado</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Fecha Creación</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs whitespace-nowrap">Última Actualización</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="variant in product.variants" :key="variant.id">
                                            <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="variant.name"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="variant.stock"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                                        :class="{
                                                            'bg-emerald-50 text-emerald-700': variant.availability === 'En stock',
                                                            'bg-amber-50 text-amber-700': variant.availability === 'Stock bajo',
                                                            'bg-red-50 text-red-700': variant.availability === 'Agotado'
                                                        }"
                                                        x-text="variant.availability">
                                                    </span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                                        :class="variant.status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'"
                                                        x-text="variant.status === 'ACTIVE' ? 'Activo' : 'Inactivo'">
                                                    </span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="variant.created_at ? new Date(variant.created_at).toLocaleString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }) : '-'"></td>
                                                <td class="py-3 px-3 text-xs text-[#374151]" x-text="product.updated_at ? new Date(product.updated_at).toLocaleString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }) : '-'"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="!product.variants || product.variants.length === 0">
                                            <td colspan="6" class="px-4 py-6 text-center text-[11px] text-gray-400">Sin variantes registradas</td>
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
