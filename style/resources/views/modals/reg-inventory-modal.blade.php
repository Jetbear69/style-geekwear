<div x-data="storeRef($store.regInventory)" @open-reg-inventory-modal.window="openModal()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()" :style="open ? '' : 'display:none'"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()"
        @keydown.escape.window="closeModal()" :style="open ? '' : 'display:none'">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0">
                <h2 class="text-sm font-semibold text-gray-900">Nuevo Registro</h2>
                <button @click="closeModal()"
                    class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            <div class="px-6 py-4 border-b border-gray-100 shrink-0">
                <p class="text-[11px] text-gray-500 mb-3">Elige una de las opciones a registrar.</p>
                <div class="flex items-center gap-3">
                    <template x-for="tabItem in tabs" :key="tabItem.key">
                        <button type="button" @click="$store.regInventory.tab = tabItem.key"
                            class="rounded-lg border px-4 py-1.5 text-[11px] font-medium transition"
                            :class="$store.regInventory.tab === tabItem.key ? 'bg-gradient-to-r from-[#581C87] via-[#6B21A8] to-[#7C3AED] text-white border-[#581C87]' :
                                'bg-[#1F2937] text-white border-[#1F2937] hover:bg-[#374151]'"
                            x-text="tabItem.label"></button>
                    </template>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-6 modal-scroll" style="scrollbar-width: thin; scrollbar-color: #A78BFA #F3F4F6;">
                <style>
                    .modal-scroll::-webkit-scrollbar { width: 6px; }
                    .modal-scroll::-webkit-scrollbar-track { background: #F3F4F6; }
                    .modal-scroll::-webkit-scrollbar-thumb { background: #A78BFA; border-radius: 3px; }
                </style>
                <form @submit.prevent="submit()" class="space-y-6">
                    <div x-show="$store.regInventory.tab === 'producto'">
                        <div class="grid grid-cols-2 gap-6">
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
                                        <div x-data="{ open: false }" class="relative">
                                            <button type="button" @click="open = !open"
                                                class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                <span x-text="categories.find(c => c.id == $store.regInventory.form.category_id)?.name || 'Seleccionar'"></span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6" /></svg>
                                            </button>
                                            <div x-show="open" @click.away="open = false"
                                                class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-30"
                                                style="display:none;">
                                                <template x-for="category in categories" :key="category.id">
                                                    <button type="button"
                                                        @click="$store.regInventory.form.category_id = category.id; $store.regInventory.generateSku(); open = false"
                                                        class="w-full text-left px-3 py-2 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                        x-text="category.name"
                                                        :class="$store.regInventory.form.category_id == category.id ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="min-h-[1rem]"><template x-if="errors.category_id"><p class="text-[10px] text-red-500" x-text="errors.category_id[0]"></p></template></div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Colección</label>
                                        <div x-data="{ open: false }" class="relative">
                                            <button type="button" @click="open = !open"
                                                class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                <span x-text="collections.find(c => c.id == $store.regInventory.form.collection_id)?.name || 'Seleccionar'"></span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6" /></svg>
                                            </button>
                                            <div x-show="open" @click.away="open = false"
                                                class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-30"
                                                style="display:none;">
                                                <template x-for="collection in collections" :key="collection.id">
                                                    <button type="button"
                                                        @click="$store.regInventory.form.collection_id = collection.id; open = false"
                                                        class="w-full text-left px-3 py-2 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                        x-text="collection.name"
                                                        :class="$store.regInventory.form.collection_id == collection.id ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="min-h-[1rem]"><template x-if="errors.collection_id"><p class="text-[10px] text-red-500" x-text="errors.collection_id[0]"></p></template></div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Color</label>
                                        <div x-data="{ open: false }" class="relative">
                                            <button type="button" @click="open = !open"
                                                class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                <span x-text="colors.find(c => c.id == $store.regInventory.form.color_id)?.name || 'Seleccionar'"></span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6" /></svg>
                                            </button>
                                            <div x-show="open" @click.away="open = false"
                                                class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-30"
                                                style="display:none;">
                                                <template x-for="color in colors" :key="color.id">
                                                    <button type="button"
                                                        @click="$store.regInventory.form.color_id = color.id; open = false"
                                                        class="w-full text-left px-3 py-2 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                        x-text="color.name"
                                                        :class="$store.regInventory.form.color_id == color.id ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="min-h-[1rem]"><template x-if="errors.color_id"><p class="text-[10px] text-red-500" x-text="errors.color_id[0]"></p></template></div>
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
                                                <span x-text="options.find(o => o.value === $store.regInventory.form.gender)?.label || 'Seleccionar'"></span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                            <div x-show="open" @click.away="open = false"
                                                class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-30"
                                                style="display:none;">
                                                <template x-for="opt in options" :key="opt.value">
                                                    <button type="button"
                                                        @click="$store.regInventory.form.gender = opt.value; open = false"
                                                        class="w-full text-left px-3 py-2 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                        x-text="opt.label"
                                                        :class="$store.regInventory.form.gender === opt.value ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="min-h-[1rem]"><template x-if="errors.gender"><p class="text-[10px] text-red-500" x-text="errors.gender[0]"></p></template></div>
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
                                        <input type="text" :value="form.cost"
                                        @input="let v=$event.target.value.replace(/[^0-9.]/g,'');let p=v.split('.');v=p[0]+(p.length>1?'.'+p[1].slice(0,2):'');$event.target.value=v;form.cost=v"
                                        class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15" inputmode="decimal">
                                        <div class="min-h-[1rem]">
                                            <template x-if="errors.cost"><p class="text-[10px] text-red-500" x-text="errors.cost[0]"></p></template>
                                            <p x-show="!errors.cost && form.cost !== '' && !/^\d*\.?\d{0,2}$/.test(form.cost)" class="text-[10px] text-red-500">Solo se permiten números positivos, máximo 2 decimales</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Descripción breve</label>
                                    <textarea x-model="form.short_description" maxlength="255" rows="3" class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"></textarea>
                                    <div class="text-right">
                                        <span class="text-[10px]" :class="(form.short_description || '').length >= 255 ? 'text-red-400' : 'text-gray-400'" x-text="(form.short_description || '').length + '/255'"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="space-y-2">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Imagen principal</label>
                                        <label class="flex flex-col items-center justify-center w-[340px] h-[340px] border border-dashed border-[#DDD6FE] rounded-xl cursor-pointer hover:border-[#7C3AED]/50 transition bg-[#F5F3FF] relative">
                                            <template x-if="!form.main_image_preview">
                                                <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                                    <x-lucide-image-plus class="w-6 h-6 text-gray-400 mb-2" />
                                                    <p class="text-[11px] text-gray-500 font-medium">Subir imagen</p>
                                                    <p class="text-[10px] text-gray-400 mt-1">JPG, PNG o WEBP<br>Tamaño máximo 2MB</p>
                                                </div>
                                            </template>
                                            <template x-if="form.main_image_preview">
                                                <div class="relative w-full h-full">
                                                    <img :src="form.main_image_preview" class="w-full h-full object-cover rounded-xl">
                                                    <button type="button" @click="form.main_image_preview = ''; mainImageFile = null; $el.closest('label').querySelector('input[type=file]').value = ''"
                                                        class="absolute top-2 right-2 p-1 rounded-full bg-black/50 hover:bg-black/70 text-white transition">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18" /><path d="M6 6l12 12" /></svg>
                                                    </button>
                                                </div>
                                            </template>
                                            <input type="file" accept="image/*" class="hidden" @change="onMainImageChange($event)">
                                        </label>
                                        <div class="min-h-[1rem]"><template x-if="errors.main_image"><p class="text-[10px] text-red-500" x-text="errors.main_image[0]"></p></template></div>
                                    </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Imágenes adicionales (opcional)</label>
                                    <div class="grid grid-cols-3 gap-3">
                                        <template x-for="(preview, index) in form.additional_previews" :key="index">
                                            <label class="flex flex-col items-center justify-center w-[110px] h-[110px] border border-dashed border-[#DDD6FE] rounded-lg cursor-pointer hover:border-[#7C3AED]/50 transition bg-[#F5F3FF] relative">
                                                <template x-if="!preview">
                                                    <div class="flex flex-col items-center justify-center pt-3 pb-3">
                                                        <x-lucide-image-plus class="w-4 h-4 text-gray-400 mb-1" />
                                                        <p class="text-[10px] text-gray-500">Subir Imagen</p>
                                                    </div>
                                                </template>
                                                <template x-if="preview">
                                                    <div class="relative w-full h-full">
                                                        <img :src="preview" class="w-full h-full object-cover rounded-lg">
                                                        <button type="button" @click="form.additional_previews[index] = ''; additionalImageFiles[index] = null; $el.closest('label').querySelector('input[type=file]').value = ''"
                                                            class="absolute top-1 right-1 p-0.5 rounded-full bg-black/50 hover:bg-black/70 text-white transition">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18" /><path d="M6 6l12 12" /></svg>
                                                        </button>
                                                    </div>
                                                </template>
                                                <input type="file" accept="image/*" class="hidden" @change="onAdditionalImageChange(index, $event)">
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-3 mt-4">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Variantes (Tallas)</label>
                            <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs">
                                        <thead>
                                            <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap first:rounded-tl-2xl min-w-[120px]">Talla</th>
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap min-w-[110px]">Stock inicial</th>
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap min-w-[110px]">Stock mínimo</th>
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap min-w-[120px]">Disponibilidad</th>
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap min-w-[100px]">Estado</th>
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs text-center whitespace-nowrap last:rounded-tr-2xl min-w-[60px]">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="(variant, index) in variants" :key="index">
                                                <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                    <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                        <div x-data="{ open: false, selected: '' }" class="relative" x-init="$watch('open', val => { if(val) $nextTick(() => { const btn = $el.querySelector('button'); const dd = $el.querySelector('[data-dropdown]'); if(btn && dd) { const r = btn.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.minWidth = r.width + 'px'; } }) })">
                                                            <button type="button" @click="open = !open"
                                                                class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                                <span
                                                                    x-text="variant.size_id ? sizeDisplayName(variant.size_id) : '#'"></span>
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="14"
                                                                    height="14" viewBox="0 0 24 24" fill="none"
                                                                    stroke="currentColor" stroke-width="2"
                                                                    stroke-linecap="round" stroke-linejoin="round"
                                                                    class="shrink-0 text-gray-400">
                                                                    <path d="m6 9 6 6 6-6" />
                                                                </svg>
                                                            </button>
                                                            <div data-dropdown x-show="open" @click.away="open = false"
                                                                class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999]"
                                                                style="display:none;">
                                                                <template x-for="size in sizes"
                                                                    :key="size.id">
                                                                    <button type="button"
                                                                        @click="variant.size_id = size.id; open = false"
                                                                        class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                                        x-text="sizeDisplayName(size.id)"
                                                                        :class="variant.size_id == size.id ?
                                                                            'bg-[#F5F3FF] text-[#7C3AED] font-semibold' :
                                                                            ''"></button>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                        <input type="text" :value="variant.stock"
                                                            @input="let v=$event.target.value.replace(/[^0-9]/g,'');$event.target.value=v;variant.stock=v"
                                                            class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-xs text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                                            inputmode="numeric">
                                                    </td>
                                                    <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                        <input type="text" :value="variant.minimum_stock"
                                                            @input="let v=$event.target.value.replace(/[^0-9]/g,'');$event.target.value=v;variant.minimum_stock=v"
                                                            class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-xs text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                                            inputmode="numeric">
                                                    </td>
                                                    <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                        <div class="relative">
                                                            <button type="button" disabled
                                                                class="w-full flex items-center justify-between text-xs rounded-lg border bg-gray-200 border-gray-300 px-2 py-1 text-gray-500 cursor-not-allowed">
                                                                <span x-text="calculateAvailability(variant.stock, variant.minimum_stock)"></span>
                                                            </button>
                                                        </div>
                                                    </td>
                                                    <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                        <div x-data="{ open: false, selected: 'ACTIVE' }" class="relative" x-init="$watch('open', val => { if(val) $nextTick(() => { const btn = $el.querySelector('button'); const dd = $el.querySelector('[data-dropdown]'); if(btn && dd) { const r = btn.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.minWidth = r.width + 'px'; } }) })">
                                                            <button type="button" @click="open = !open"
                                                                class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                                <span
                                                                    x-text="variant.status === 'ACTIVE' ? 'Activo' : 'Inactivo'"></span>
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="14"
                                                                    height="14" viewBox="0 0 24 24" fill="none"
                                                                    stroke="currentColor" stroke-width="2"
                                                                    stroke-linecap="round" stroke-linejoin="round"
                                                                    class="shrink-0 text-gray-400">
                                                                    <path d="m6 9 6 6 6-6" />
                                                                </svg>
                                                            </button>
                                                            <div data-dropdown x-show="open" @click.away="open = false"
                                                                class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999]"
                                                                style="display:none;">
                                                                <template x-for="opt in ['ACTIVE','INACTIVE']"
                                                                    :key="opt">
                                                                    <button type="button"
                                                                        @click="variant.status = opt; open = false"
                                                                        class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                                        x-text="opt === 'ACTIVE' ? 'Activo' : 'Inactivo'"
                                                                        :class="variant.status == opt ?
                                                                            'bg-[#F5F3FF] text-[#7C3AED] font-semibold' :
                                                                            ''"></button>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="py-3 px-3 text-center">
                                                        <button type="button" @click="removeVariant(index)"
                                                            class="p-1.5 rounded-lg text-gray-500 hover:text-red-500 hover:bg-red-50 transition"
                                                            title="Eliminar">
                                                            <x-lucide-trash-2 class="w-4 h-4" />
                                                        </button>
                                                    </td>
                                                </tr>
                                            </template>
                                            <tr x-show="variants.length === 0">
                                                <td colspan="6" class="py-6 px-4">
                                                    <div class="flex flex-col items-center justify-center">
                                                        <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                                            <x-lucide-ruler class="w-6 h-6 text-[#7C3AED]" />
                                                        </div>
                                                        <p class="text-xs font-semibold text-[#090C17] mb-0.5">Sin variantes registradas</p>
                                                        <p class="text-[11px] text-gray-400">Comienza agregando una talla</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                </div>
                                <button type="button" @click="addVariant()"
                                    class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition inline-flex items-center gap-1.5">
                                    <x-lucide-circle-plus class="w-4 h-4"/>
                                    Agregar talla
                                </button>
                            </div>
                        </div>

                        <div x-show="tab === 'categoria'" class="space-y-4">
                            <div class="space-y-1">
                                <div class="flex items-start gap-2">
                                    <div class="w-1/2 max-w-[260px]">
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Nombre</label>
                                    </div>
                                    <div class="w-[130px]">
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Estado</label>
                                    </div>
                                    <div class="w-[130px]"></div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <div class="w-1/2 max-w-[260px]">
                                        <input type="text" x-model="$store.regInventory.categoryForm.name"
                                            class="w-full h-8 rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15">
                                        <div class="min-h-[1rem]"><template x-if="errors.name">
                                            <p class="text-[10px] text-red-500" x-text="errors.name[0]"></p>
                                            </template></div>
                                    </div>
                                    <div class="w-[130px]">
                                        <div x-data="{ open: false, selected: $store.regInventory.categoryForm.status === 'ACTIVE' ? 'Activo' : 'Inactivo' }" class="relative">
                                            <button type="button" @click="open = !open"
                                                class="w-full h-8 flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 text-gray-600 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                <span x-text="selected"></span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14"
                                                    viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                    class="shrink-0 text-gray-400">
                                                    <path d="m6 9 6 6 6-6" />
                                                </svg>
                                            </button>
                                            <div x-show="open" @click.away="open = false"
                                                class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1.5 z-[60]"
                                                style="display:none;">
                                                <template x-for="status in ['ACTIVE','INACTIVE']"
                                                    :key="status">
                                                    <button type="button"
                                                        @click="$store.regInventory.categoryForm.status = status; selected = status === 'ACTIVE' ? 'Activo' : 'Inactivo'; open = false"
                                                        class="w-full text-left px-3 py-1.5 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                        x-text="status === 'ACTIVE' ? 'Activo' : 'Inactivo'"
                                                        :class="$store.regInventory.categoryForm.status == status ?
                                                            'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" @click="addCategory()"
                                        class="text-xs h-8 bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 font-semibold hover:bg-[#374151] transition inline-flex items-center gap-1.5 whitespace-nowrap">
                                        <x-lucide-circle-plus class="w-4 h-4"/>
                                        Agregar categoría
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Categorías registradas</label>
                                <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-xs">
                                            <thead>
                                                <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">ID</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">Nombre</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">Estado</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">Fecha de registro</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs text-center">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="category in categories" :key="category.id">
                                                    <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB] font-mono text-gray-600" x-text="category.id"></td>
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB]">
                                                            <input type="text" x-model="category.name"
                                                                :disabled="!category.editing"
                                                                class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                                                :class="category.editing ? '' : 'bg-gray-50 text-gray-600 cursor-not-allowed'">
                                                        </td>
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB]">
                                                            <div x-data="{ open: false, label: category.status === 'ACTIVE' ? 'Activo' : 'Inactivo' }" class="relative">
                                                                <button type="button" @click="open = !open"
                                                                    :disabled="!category.editing"
                                                                    class="w-full flex items-center justify-between text-xs rounded-lg border px-2 py-1.5 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition"
                                                                    :class="category.editing ? 'bg-[#F9FAFB] border-[#E5E7EB] text-gray-600' : 'bg-gray-50 border-gray-100 text-gray-500 cursor-not-allowed'">
                                                                    <span x-text="label"></span>
                                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6" /></svg>
                                                                </button>
                                                                <div x-show="open" @click.away="open = false" class="absolute left-0 right-0 top-full mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[60]" style="display:none;">
                                                                    <template x-for="status in ['ACTIVE','INACTIVE']" :key="status">
                                                                        <button type="button"
                                                                            @click="category.status = status; label = status === 'ACTIVE' ? 'Activo' : 'Inactivo'; open = false"
                                                                            class="w-full text-left px-3 py-1.5 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                                            x-text="status === 'ACTIVE' ? 'Activo' : 'Inactivo'"
                                                                            :class="category.status == status ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB] text-gray-600" x-text="category.created_at ? new Date(category.created_at).toLocaleString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }) : ''"></td>
                                                        <td class="py-3 px-5">
                                                            <div class="flex items-center justify-center gap-1">
                                                                <button type="button" x-show="category.editing" @click="saveCategory(category)" class="p-1.5 rounded-lg text-gray-500 hover:text-emerald-600 hover:bg-gray-100 transition" title="Guardar">
                                                                    <x-lucide-check class="w-4 h-4" />
                                                                </button>
                                                                <button type="button" @click="category.editing = !category.editing" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition" title="Editar">
                                                                    <x-lucide-square-pen class="w-4 h-4" />
                                                                </button>
                                                                <button type="button" x-show="!category.editing" @click="removeCategory(category)" class="p-1.5 rounded-lg text-gray-500 hover:text-red-500 hover:bg-red-50 transition" title="Eliminar">
                                                                    <x-lucide-trash-2 class="w-4 h-4" />
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </template>
                                                <tr x-show="categories.length === 0">
                                                    <td colspan="5" class="py-6 px-4">
                                                        <div class="flex flex-col items-center justify-center">
                                                            <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                                                <x-lucide-tag class="w-6 h-6 text-[#7C3AED]" />
                                                            </div>
                                                            <p class="text-xs font-semibold text-[#090C17] mb-0.5">Sin categorías registradas</p>
                                                            <p class="text-[11px] text-gray-400">Comienza agregando una categoría</p>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div x-show="tab === 'coleccion'" class="space-y-4">
                            <div class="space-y-1">
                                <div class="flex items-start gap-2">
                                    <div class="w-1/2 max-w-[260px]">
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Nombre</label>
                                    </div>
                                    <div class="w-[130px]">
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Estado</label>
                                    </div>
                                    <div class="w-[130px]"></div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <div class="w-1/2 max-w-[260px]">
                                        <input type="text" x-model="$store.regInventory.collectionForm.name"
                                            class="w-full h-8 rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15">
                                        <div class="min-h-[1rem]"><template x-if="errors.name">
                                            <p class="text-[10px] text-red-500" x-text="errors.name[0]"></p>
                                            </template></div>
                                    </div>
                                    <div class="w-[130px]">
                                        <div x-data="{ open: false, selected: $store.regInventory.collectionForm.status === 'ACTIVE' ? 'Activo' : 'Inactivo' }" class="relative">
                                            <button type="button" @click="open = !open"
                                                class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-gray-600 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                <span x-text="selected"></span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14"
                                                    viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                    class="shrink-0 text-gray-400">
                                                    <path d="m6 9 6 6 6-6" />
                                                </svg>
                                            </button>
                                            <div x-show="open" @click.away="open = false"
                                                class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[60]"
                                                style="display:none;">
                                                <template x-for="status in ['ACTIVE','INACTIVE']"
                                                    :key="status">
                                                    <button type="button"
                                                        @click="$store.regInventory.collectionForm.status = status; selected = status === 'ACTIVE' ? 'Activo' : 'Inactivo'; open = false"
                                                        class="w-full text-left px-3 py-1.5 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                        x-text="status === 'ACTIVE' ? 'Activo' : 'Inactivo'"
                                                        :class="$store.regInventory.collectionForm.status == status ?
                                                            'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" @click="addCollection()"
                                        class="text-xs h-8 bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 font-semibold hover:bg-[#374151] transition inline-flex items-center gap-1.5 whitespace-nowrap">
                                        <x-lucide-circle-plus class="w-4 h-4"/>
                                        Agregar colección
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Colecciones registradas</label>
                                <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-xs">
                                            <thead>
                                                <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">ID</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">Nombre</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">Estado</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">Fecha de registro</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs text-center">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="collection in collections" :key="collection.id">
                                                    <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB] font-mono text-gray-600" x-text="collection.id"></td>
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB]">
                                                            <input type="text" x-model="collection.name"
                                                                :disabled="!collection.editing"
                                                                class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                                                :class="collection.editing ? '' : 'bg-gray-50 text-gray-600 cursor-not-allowed'">
                                                        </td>
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB]">
                                                            <div x-data="{ open: false, label: collection.status === 'ACTIVE' ? 'Activo' : 'Inactivo' }" class="relative">
                                                                <button type="button" @click="open = !open"
                                                                    :disabled="!collection.editing"
                                                                    class="w-full flex items-center justify-between text-xs rounded-lg border px-2 py-1.5 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition"
                                                                    :class="collection.editing ? 'bg-[#F9FAFB] border-[#E5E7EB] text-gray-600' : 'bg-gray-50 border-gray-100 text-gray-500 cursor-not-allowed'">
                                                                    <span x-text="label"></span>
                                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6" /></svg>
                                                                </button>
                                                                <div x-show="open" @click.away="open = false" class="absolute left-0 right-0 top-full mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[60]" style="display:none;">
                                                                    <template x-for="status in ['ACTIVE','INACTIVE']" :key="status">
                                                                        <button type="button"
                                                                            @click="collection.status = status; label = status === 'ACTIVE' ? 'Activo' : 'Inactivo'; open = false"
                                                                            class="w-full text-left px-3 py-1.5 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                                            x-text="status === 'ACTIVE' ? 'Activo' : 'Inactivo'"
                                                                            :class="collection.status == status ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB] text-gray-600" x-text="collection.created_at ? new Date(collection.created_at).toLocaleString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }) : ''"></td>
                                                        <td class="py-3 px-5">
                                                            <div class="flex items-center justify-center gap-1">
                                                                <button type="button" x-show="collection.editing" @click="saveCollection(collection)" class="p-1.5 rounded-lg text-gray-500 hover:text-emerald-600 hover:bg-gray-100 transition" title="Guardar">
                                                                    <x-lucide-check class="w-4 h-4" />
                                                                </button>
                                                                <button type="button" @click="collection.editing = !collection.editing" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition" title="Editar">
                                                                    <x-lucide-square-pen class="w-4 h-4" />
                                                                </button>
                                                                <button type="button" x-show="!collection.editing" @click="removeCollection(collection)" class="p-1.5 rounded-lg text-gray-500 hover:text-red-500 hover:bg-red-50 transition" title="Eliminar">
                                                                    <x-lucide-trash-2 class="w-4 h-4" />
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </template>
                                                <tr x-show="collections.length === 0">
                                                    <td colspan="5" class="py-6 px-4">
                                                        <div class="flex flex-col items-center justify-center">
                                                            <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                                                <x-lucide-layers class="w-6 h-6 text-[#7C3AED]" />
                                                            </div>
                                                            <p class="text-xs font-semibold text-[#090C17] mb-0.5">Sin colecciones registradas</p>
                                                            <p class="text-[11px] text-gray-400">Comienza agregando una colección</p>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div x-show="tab === 'color'" class="space-y-4">
                            <div class="space-y-1">
                                <div class="flex items-start gap-2">
                                    <div class="flex-1 max-w-[260px]">
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Nombre</label>
                                    </div>
                                    <div class="w-[130px]">
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Estado</label>
                                    </div>
                                    <div class="w-[130px]"></div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <div class="flex-1 max-w-[260px]">
                                        <input type="text" x-model="$store.regInventory.colorForm.name"
                                            class="w-full h-8 rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15">
                                        <div class="min-h-[1rem]"><template x-if="errors.name">
                                            <p class="text-[10px] text-red-500" x-text="errors.name[0]"></p>
                                            </template></div>
                                    </div>
                                    <div class="w-[130px]">
                                        <div x-data="{ open: false, selected: $store.regInventory.colorForm.status === 'ACTIVE' ? 'Activo' : 'Inactivo' }" class="relative">
                                            <button type="button" @click="open = !open"
                                                class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-1.5 text-gray-600 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                <span x-text="selected"></span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14"
                                                    viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                    class="shrink-0 text-gray-400">
                                                    <path d="m6 9 6 6 6-6" />
                                                </svg>
                                            </button>
                                            <div x-show="open" @click.away="open = false"
                                                class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[60]"
                                                style="display:none;">
                                                <template x-for="status in ['ACTIVE','INACTIVE']"
                                                    :key="status">
                                                    <button type="button"
                                                        @click="$store.regInventory.colorForm.status = status; selected = status === 'ACTIVE' ? 'Activo' : 'Inactivo'; open = false"
                                                        class="w-full text-left px-3 py-1.5 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                        x-text="status === 'ACTIVE' ? 'Activo' : 'Inactivo'"
                                                        :class="$store.regInventory.colorForm.status == status ?
                                                            'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" @click="addColor()"
                                        class="text-xs h-8 bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 font-semibold hover:bg-[#374151] transition inline-flex items-center gap-1.5 whitespace-nowrap">
                                        <x-lucide-circle-plus class="w-4 h-4"/>
                                        Agregar color
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Colores registrados</label>
                                <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-xs">
                                            <thead>
                                                <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">ID</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">Nombre</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">Estado</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-[#F3F4F6]">Fecha de registro</th>
                                                    <th class="pb-3 pt-4 px-5 font-semibold text-xs text-center">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="color in colors" :key="color.id">
                                                    <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB] font-mono text-gray-600" x-text="color.id"></td>
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB]">
                                                            <input type="text" x-model="color.name"
                                                                :disabled="!color.editing"
                                                                class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                                                :class="color.editing ? '' : 'bg-gray-50 text-gray-600 cursor-not-allowed'">
                                                        </td>
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB]">
                                                            <div x-data="{ open: false, label: color.status === 'ACTIVE' ? 'Activo' : 'Inactivo' }" class="relative">
                                                                <button type="button" @click="open = !open"
                                                                    :disabled="!color.editing"
                                                                    class="w-full flex items-center justify-between text-xs rounded-lg border px-2 py-1.5 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition"
                                                                    :class="color.editing ? 'bg-[#F9FAFB] border-[#E5E7EB] text-gray-600' : 'bg-gray-50 border-gray-100 text-gray-500 cursor-not-allowed'">
                                                                    <span x-text="label"></span>
                                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-400"><path d="m6 9 6 6 6-6" /></svg>
                                                                </button>
                                                                <div x-show="open" @click.away="open = false" class="absolute left-0 right-0 top-full mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[60]" style="display:none;">
                                                                    <template x-for="status in ['ACTIVE','INACTIVE']" :key="status">
                                                                        <button type="button"
                                                                            @click="color.status = status; label = status === 'ACTIVE' ? 'Activo' : 'Inactivo'; open = false"
                                                                            class="w-full text-left px-3 py-1.5 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                                            x-text="status === 'ACTIVE' ? 'Activo' : 'Inactivo'"
                                                                            :class="color.status == status ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="py-3 px-5 border-r border-[#F9FAFB] text-gray-600" x-text="color.created_at ? new Date(color.created_at).toLocaleString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }) : ''"></td>
                                                        <td class="py-3 px-5">
                                                            <div class="flex items-center justify-center gap-1">
                                                                <button type="button" x-show="color.editing" @click="saveColor(color)" class="p-1.5 rounded-lg text-gray-500 hover:text-emerald-600 hover:bg-gray-100 transition" title="Guardar">
                                                                    <x-lucide-check class="w-4 h-4" />
                                                                </button>
                                                            <button type="button"
                                                                @click="color.editing = !color.editing"
                                                                class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition"
                                                                title="Editar">
                                                                <x-lucide-square-pen class="w-4 h-4" />
                                                            </button>
                                                            <button type="button" x-show="!color.editing"
                                                                @click="removeColor(color)"
                                                                class="p-1.5 rounded-lg text-gray-500 hover:text-red-500 hover:bg-red-50 transition"
                                                                title="Eliminar">
                                                                <x-lucide-trash-2 class="w-4 h-4" />
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </template>
                                            <tr x-show="colors.length === 0">
                                                <td colspan="5" class="py-6 px-4">
                                                    <div class="flex flex-col items-center justify-center">
                                                        <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                                            <x-lucide-palette class="w-6 h-6 text-[#7C3AED]" />
                                                        </div>
                                                        <p class="text-xs font-semibold text-[#090C17] mb-0.5">Sin colores registrados</p>
                                                        <p class="text-[11px] text-gray-400">Comienza agregando un color</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </form>
                </div>
            </div>

            <!-- Footer fijo al borde inferior del modal — siempre visible para todas las pestañas -->
            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-2 bg-white border-t border-gray-100">
                <button type="button"
                    @click="closeModal()"
                    class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-2 font-medium hover:bg-[#E5E7EB] transition">Cancelar</button>
                <button type="button"
                    @click="submit()"
                    :disabled="submitting"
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
