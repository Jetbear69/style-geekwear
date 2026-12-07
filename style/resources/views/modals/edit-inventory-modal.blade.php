<div x-data="storeRef($store.editInventory)" @open-edit-inventory-modal.window="openModal($event.detail)">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()"
        @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            {{-- Header --}}
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0">
                <h2 class="text-sm font-semibold text-gray-900">Editar Producto</h2>
                <button @click="closeModal()"
                    class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            {{-- Contenido scrollable --}}
            <div class="flex-1 overflow-y-auto p-6 modal-scroll" style="scrollbar-width: thin; scrollbar-color: #A78BFA #F3F4F6;">
                <style>
                    .modal-scroll::-webkit-scrollbar { width: 6px; }
                    .modal-scroll::-webkit-scrollbar-track { background: #F3F4F6; }
                    .modal-scroll::-webkit-scrollbar-thumb { background: #A78BFA; border-radius: 3px; }
                </style>
                <form @submit.prevent="submit()" class="space-y-6">
                    {{-- Fila superior: formulario + imágenes --}}
                    <div class="grid grid-cols-2 gap-6">
                        {{-- Columna izquierda: campos del formulario --}}
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Nombre del producto</label>
                                <input type="text" x-model="form.name"
                                    class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                <div class="min-h-[1rem]"><template x-if="errors.name"><p class="text-[10px] text-red-500" x-text="errors.name[0]"></p></template></div>
                            </div>
                            <hr class="w-full border-gray-100">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">SKU</label>
                                <input type="text" x-model="form.sku" readonly
                                    class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                                <div class="min-h-[1rem]"><template x-if="errors.sku"><p class="text-[10px] text-red-500" x-text="errors.sku[0]"></p></template></div>
                            </div>
                            <hr class="w-full border-gray-100">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Categoría</label>
                                    <div class="relative">
                                        <button type="button" @click="openCategory = !openCategory"
                                            class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                            <span x-text="form.category_name || 'Seleccionar'"></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                        <div x-show="openCategory" @click.away="openCategory = false"
                                            class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-30"
                                            style="display:none;">
                                            <template x-for="category in window.categoriesData" :key="category.id">
                                                <button type="button"
                                                    @click="form.category_id = category.id; form.category_name = category.name; openCategory = false"
                                                    class="w-full text-left px-3 py-2 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                    x-text="category.name"
                                                    :class="form.category_id == category.id ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Colección</label>
                                    <div class="relative">
                                        <button type="button" @click="openCollection = !openCollection"
                                            class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                            <span x-text="form.collection_name || 'Seleccionar'"></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                        <div x-show="openCollection" @click.away="openCollection = false"
                                            class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-30"
                                            style="display:none;">
                                            <template x-for="collection in window.collectionsData" :key="collection.id">
                                                <button type="button"
                                                    @click="form.collection_id = collection.id; form.collection_name = collection.name; openCollection = false"
                                                    class="w-full text-left px-3 py-2 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                    x-text="collection.name"
                                                    :class="form.collection_id == collection.id ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Color</label>
                                    <div class="relative">
                                        <button type="button" @click="openColor = !openColor"
                                            class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                            <span x-text="form.color_name || 'Seleccionar'"></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                        <div x-show="openColor" @click.away="openColor = false"
                                            class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-30"
                                            style="display:none;">
                                            <template x-for="color in window.colorsData" :key="color.id">
                                                <button type="button"
                                                    @click="form.color_id = color.id; form.color_name = color.name; openColor = false"
                                                    class="w-full text-left px-3 py-2 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                    x-text="color.name"
                                                    :class="form.color_id == color.id ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Género</label>
                                    <div x-data="{ open: false, options: [
                                        { label: 'Seleccionar', value: '' },
                                        { label: 'Mujer', value: 'WOMAN' },
                                        { label: 'Hombre', value: 'MAN' },
                                        { label: 'Kids', value: 'KIDS' },
                                    ] }" class="relative">
                                        <button type="button" @click="open = !open"
                                            class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                            <span x-text="options.find(o => o.value === $store.editInventory.form.gender)?.label || 'Seleccionar'"></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6"/></svg>
                                        </button>
                                        <div x-show="open" @click.away="open = false"
                                            class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-30"
                                            style="display:none;">
                                            <template x-for="opt in options" :key="opt.value">
                                                <button type="button"
                                                    @click="$store.editInventory.form.gender = opt.value; open = false"
                                                    class="w-full text-left px-3 py-2 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                    x-text="opt.label"
                                                    :class="$store.editInventory.form.gender === opt.value ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4 mt-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Precio de venta (S/)</label>
                                    <input type="text" :value="form.price"
                                        @input="let v=$event.target.value.replace(/[^0-9.]/g,'');let p=v.split('.');v=p[0]+(p.length>1?'.'+p[1].slice(0,2):'');$event.target.value=v;form.price=v"
                                        class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15" inputmode="decimal">
                                    <div class="min-h-[1rem]">
                                        <template x-if="errors.price"><p class="text-[10px] text-red-500" x-text="errors.price[0]"></p></template>
                                        <p x-show="!errors.price && form.price !== '' && !/^\d*\.?\d{0,2}$/.test(form.price)" class="text-[10px] text-red-500">Solo se permiten números positivos, máximo 2 decimales</p>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Costo (S/)</label>
                                    <input type="text" x-model="form.cost" readonly
                                        class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-1.5 text-xs text-gray-500 cursor-not-allowed">
                                    <div class="min-h-[1rem]"><template x-if="errors.cost"><p class="text-[10px] text-red-500" x-text="errors.cost[0]"></p></template></div>
                                </div>
                            </div>
                            <div class="mt-4">
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Descripción breve</label>
                                <textarea x-model="form.short_description" maxlength="255" rows="3" class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"></textarea>
                                <div class="text-right mt-1">
                                    <span class="text-[10px]" :class="(form.short_description || '').length >= 255 ? 'text-red-400' : 'text-gray-400'" x-text="(form.short_description || '').length + '/255'"></span>
                                </div>
                            </div>
                        </div>
                        {{-- Columna derecha: imágenes --}}
                        <div class="space-y-2">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Imagen principal</label>
                                <label class="flex flex-col items-center justify-center w-[340px] h-[340px] border border-dashed border-[#DDD6FE] rounded-xl cursor-pointer hover:border-[#7C3AED]/50 transition bg-[#F5F3FF] relative">
                                    <template x-if="!$store.editInventory.form.main_image_preview && !$store.editInventory.form.main_image_existing">
                                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                            <x-lucide-image-plus class="w-6 h-6 text-gray-400 mb-2" />
                                            <p class="text-[11px] text-gray-500 font-medium">Subir imagen</p>
                                            <p class="text-[10px] text-gray-400 mt-1">JPG, PNG o WEBP<br>Tamaño máximo 2MB</p>
                                        </div>
                                    </template>
                                    <template x-if="$store.editInventory.form.main_image_preview || $store.editInventory.form.main_image_existing">
                                        <div class="relative w-full h-full">
                                            <img :src="$store.editInventory.form.main_image_preview || $store.editInventory.form.main_image_existing" class="w-full h-full object-cover rounded-xl">
                                            <button type="button" @click="$store.editInventory.removeMainImage()"
                                                class="absolute top-2 right-2 p-1 rounded-full bg-black/50 hover:bg-black/70 text-white transition">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    </template>
                                    <input type="file" accept="image/*" class="hidden" @change="$store.editInventory.onMainImageChange($event)">
                                </label>
                                <div class="min-h-[1rem]"><template x-if="$store.editInventory.errors.main_image"><p class="text-[10px] text-red-500" x-text="$store.editInventory.errors.main_image[0]"></p></template></div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Imágenes adicionales (opcional)</label>
                                <div class="grid grid-cols-3 gap-3">
                                    <template x-for="(preview, index) in form.additional_previews" :key="index">
                                        <label class="flex flex-col items-center justify-center w-[110px] h-[110px] border border-dashed border-[#DDD6FE] rounded-lg cursor-pointer hover:border-[#7C3AED]/50 transition bg-[#F5F3FF] relative">
                                            <template x-if="!preview && !form.additional_existing[index]">
                                                <div class="flex flex-col items-center justify-center pt-3 pb-3">
                                                    <x-lucide-image-plus class="w-4 h-4 text-gray-400 mb-1" />
                                                    <p class="text-[10px] text-gray-500">Subir Imagen</p>
                                                </div>
                                            </template>
                                            <template x-if="preview || $store.editInventory.form.additional_existing[index]">
                                                <div class="relative w-full h-full">
                                                    <img :src="preview || $store.editInventory.form.additional_existing[index]" class="w-full h-full object-cover rounded-lg">
                                                    <button type="button" @click="$store.editInventory.removeAdditionalImage(index)"
                                                        class="absolute top-1 right-1 p-0.5 rounded-full bg-black/50 hover:bg-black/70 text-white transition">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg>
                                                    </button>
                                                </div>
                                            </template>
                                            <input type="file" accept="image/*" class="hidden" @change="$store.editInventory.onAdditionalImageChange(index, $event)">
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tabla de variantes --}}
                    <div class="space-y-3">
                        <label class="block text-xs font-medium text-gray-700">Variantes (Tallas)</label>

                        {{-- ========== TABLA DE AJUSTE (vista por defecto) ========== --}}
                        <div x-show="!addingVariants" class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Talla</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Stock Actual</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Quitar/Agregar</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Motivo</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Nuevo Stock</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Disponibilidad</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs whitespace-nowrap">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(variant, index) in variants" :key="index">
                                            <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <span class="text-xs text-[#374151] font-medium" x-text="variant.size_name || '#'"></span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <span class="text-xs text-[#374151]" x-text="variant.stock"></span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <div class="flex items-center gap-1">
                                                        <button type="button" @click="adjustVariant(index, -1)"
                                                            class="p-1 rounded-lg border border-gray-200 text-gray-500 hover:text-[#7C3AED] hover:border-[#7C3AED] transition">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg>
                                                        </button>
                                                        <input type="text" x-model="variant.adjustment" @input="updateAdjustment(index, $event.target.value)"
                                                            class="w-12 rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-xs text-center text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                                            maxlength="2">
                                                        <button type="button" @click="adjustVariant(index, 1)"
                                                            class="p-1 rounded-lg border border-gray-200 text-gray-500 hover:text-[#7C3AED] hover:border-[#7C3AED] transition">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                                        </button>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <div x-data="{ open: false, selected: variant.motivo || 'Reposición' }" class="relative" x-init="$watch('open', val => { if(val) $nextTick(() => { const btn = $el.querySelector('button'); const dd = $el.querySelector('[data-dropdown]'); if(btn && dd) { const r = btn.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.minWidth = r.width + 'px'; } }) })">
                                                        <button type="button" @click="open = !open"
                                                            class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                            <span x-text="selected"></span>
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6"/></svg>
                                                        </button>
                                                        <div data-dropdown x-show="open" @click.away="open = false"
                                                            class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999]"
                                                            style="display:none;">
                                                            <template x-for="opt in ['Reposición','Defectuoso','Devolución']" :key="opt">
                                                                <button type="button"
                                                                    @click="variant.motivo = opt; selected = opt; open = false"
                                                                    class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                                    x-text="opt"
                                                                    :class="variant.motivo == opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <span class="text-xs text-[#374151]" x-text="variant.new_stock"></span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                                        :class="{
                                                            'bg-emerald-50 text-emerald-700': calculateAvailability(variant.new_stock, variant.minimum_stock) === 'En stock',
                                                            'bg-amber-50 text-amber-700': calculateAvailability(variant.new_stock, variant.minimum_stock) === 'Stock bajo',
                                                            'bg-red-50 text-red-700': calculateAvailability(variant.new_stock, variant.minimum_stock) === 'Agotado'
                                                        }"
                                                        x-text="calculateAvailability(variant.new_stock, variant.minimum_stock)">
                                                    </span>
                                                </td>
                                                <td class="py-3 px-3">
                                                    <div x-data="{ open: false, selected: variant.status === 'ACTIVE' ? 'Activo' : 'Inactivo' }" class="relative" x-init="$watch('open', val => { if(val) $nextTick(() => { const btn = $el.querySelector('button'); const dd = $el.querySelector('[data-dropdown]'); if(btn && dd) { const r = btn.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.minWidth = r.width + 'px'; } }) })">
                                                        <button type="button" @click="open = !open"
                                                            class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                            <span x-text="selected"></span>
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6"/></svg>
                                                        </button>
                                                        <div data-dropdown x-show="open" @click.away="open = false"
                                                            class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999]"
                                                            style="display:none;">
                                                            <template x-for="opt in ['ACTIVE','INACTIVE']" :key="opt">
                                                                <button type="button"
                                                                    @click="variant.status = opt; selected = opt === 'ACTIVE' ? 'Activo' : 'Inactivo'; open = false"
                                                                    class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                                    x-text="opt === 'ACTIVE' ? 'Activo' : 'Inactivo'"
                                                                    :class="variant.status == opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div x-show="!addingVariants">
                            <button type="button" @click="addingVariants = true"
                                class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition inline-flex items-center gap-1.5">
                                <x-lucide-circle-plus class="w-4 h-4"/>
                                Agregar talla
                            </button>
                        </div>

                        {{-- ========== TABLA NUEVAS TALLAS (al presionar Agregar talla) ========== --}}
                        <div x-show="addingVariants" class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap min-w-[120px]">Talla</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap min-w-[110px]">Stock inicial</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap min-w-[110px]">Stock mínimo</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap min-w-[120px]">Disponibilidad</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap min-w-[100px]">Estado</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs text-center whitespace-nowrap min-w-[60px]">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(nv, index) in newVariants" :key="'new-'+index">
                                            <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <div x-data="{ open: false }" class="relative" x-init="$watch('open', val => { if(val) $nextTick(() => { const btn = $el.querySelector('button'); const dd = $el.querySelector('[data-dropdown]'); if(btn && dd) { const r = btn.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.minWidth = r.width + 'px'; } }) })">
                                                        <button type="button" @click="open = !open"
                                                            class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                            <span x-text="nv.size_name || '#'"></span>
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6"/></svg>
                                                        </button>
                                                        <div data-dropdown x-show="open" @click.away="open = false"
                                                            class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999]"
                                                            style="display:none;">
                                                            <template x-for="size in (window.sizesData || []).filter(s => !variants.some(v => v.size_id === s.id) && !newVariants.some(v => v.size_id === s.id))" :key="size.id">
                                                                <button type="button"
                                                                    @click="nv.size_id = size.id; nv.size_name = size.name; open = false"
                                                                    class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                                    x-text="size.name"
                                                                    :class="nv.size_id === size.id ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <input type="text" :value="nv.stock"
                                                        @input="let v=$event.target.value.replace(/[^0-9]/g,'');$event.target.value=v;nv.stock=v"
                                                        class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-xs text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                                        inputmode="numeric">
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <input type="text" :value="nv.minimum_stock"
                                                        @input="let v=$event.target.value.replace(/[^0-9]/g,'');$event.target.value=v;nv.minimum_stock=v"
                                                        class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-xs text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                                        inputmode="numeric">
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                                        :class="{
                                                            'bg-emerald-50 text-emerald-700': calculateAvailability(nv.stock, nv.minimum_stock) === 'En stock',
                                                            'bg-amber-50 text-amber-700': calculateAvailability(nv.stock, nv.minimum_stock) === 'Stock bajo',
                                                            'bg-red-50 text-red-700': calculateAvailability(nv.stock, nv.minimum_stock) === 'Agotado'
                                                        }"
                                                        x-text="calculateAvailability(nv.stock, nv.minimum_stock)">
                                                    </span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <div x-data="{ open: false, selected: nv.status === 'ACTIVE' ? 'Activo' : 'Inactivo' }" class="relative" x-init="$watch('open', val => { if(val) $nextTick(() => { const btn = $el.querySelector('button'); const dd = $el.querySelector('[data-dropdown]'); if(btn && dd) { const r = btn.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.minWidth = r.width + 'px'; } }) })">
                                                        <button type="button" @click="open = !open"
                                                            class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                            <span x-text="selected"></span>
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6"/></svg>
                                                        </button>
                                                        <div data-dropdown x-show="open" @click.away="open = false"
                                                            class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999]"
                                                            style="display:none;">
                                                            <template x-for="opt in ['ACTIVE','INACTIVE']" :key="opt">
                                                                <button type="button"
                                                                    @click="nv.status = opt; selected = opt === 'ACTIVE' ? 'Activo' : 'Inactivo'; open = false"
                                                                    class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                                    x-text="opt === 'ACTIVE' ? 'Activo' : 'Inactivo'"
                                                                    :class="nv.status === opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-3 text-center">
                                                    <button type="button" @click="removeNewVariant(index)"
                                                        class="p-1.5 rounded-lg text-gray-500 hover:text-red-500 hover:bg-red-50 transition"
                                                        title="Eliminar">
                                                        <x-lucide-trash-2 class="w-4 h-4" />
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="newVariants.length === 0">
                                            <td colspan="6" class="py-6 px-4">
                                                <div class="flex flex-col items-center justify-center">
                                                    <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                                        <x-lucide-ruler class="w-6 h-6 text-[#7C3AED]" />
                                                    </div>
                                                    <p class="text-xs font-semibold text-[#090C17] mb-0.5">Sin variantes nuevas</p>
                                                    <p class="text-[11px] text-gray-400">Comienza agregando una talla</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div x-show="addingVariants" class="flex items-center gap-2">
                            <button type="button" @click="addNewVariant()"
                                class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition inline-flex items-center gap-1.5">
                                <x-lucide-circle-plus class="w-4 h-4"/>
                                Agregar talla
                            </button>
                            <button type="button" @click="cancelNewVariants()"
                                class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] transition">
                                Volver a ajuste
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Footer fijo --}}
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-2 bg-white border-t border-gray-100">
                <button type="button" @click="closeModal()"
                    class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-2 font-medium hover:bg-[#E5E7EB] transition">Cancelar</button>
                <button type="button" @click="submit()" :disabled="submitting"
                    class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition inline-flex items-center gap-2"
                    :class="submitting ?
                        'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed' :
                        'bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]'">
                    <span>Guardar</span>
                </button>
            </div>
        </div>
    </div>
</div>
