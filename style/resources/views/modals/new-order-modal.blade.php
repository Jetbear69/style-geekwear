<div x-data="newOrderModal({ searchUrl: '{{ route('admin.products.search') }}' })" @open-new-order-modal.window="openModal()">

    {{-- Backdrop --}}
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>

    {{-- Modal --}}
    <div x-show="open" x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4"
        @click.self="closeModal()"
        @keydown.escape.window="closeModal()">

        <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden">

            {{-- Header --}}
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0 rounded-t-2xl">
                <div>
                    <h2 class="text-sm font-semibold text-[#111827]">Nuevo Pedido</h2>
                </div>
                <button @click="closeModal()" class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            {{-- Body --}}
            <div class="flex-1 min-h-0 overflow-y-auto p-6 modal-scroll" style="scrollbar-width: thin; scrollbar-color: #A78BFA #F3F4F6;">
                <style>
                    .modal-scroll::-webkit-scrollbar { width: 6px; }
                    .modal-scroll::-webkit-scrollbar-track { background: #F3F4F6; }
                    .modal-scroll::-webkit-scrollbar-thumb { background: #A78BFA; border-radius: 3px; }
                </style>

                {{-- Datos Generales --}}
                <div class="space-y-4 mb-6">

                    {{-- Fila 1: Cliente (2 cols) + DNI (1 col) + Correo (2 col) + Teléfono (1 col) --}}
                    <div class="grid grid-cols-6 gap-4">
                        <div class="col-span-2">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Cliente</label>
                            <div class="relative" @click.outside="customerSearchOpen = false" x-data x-init="$watch('customerSearchOpen', val => { if(val) $nextTick(() => { const input = $el.querySelector('input'); const dd = $el.querySelector('[data-dropdown]'); if(input && dd) { const r = input.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.width = r.width + 'px'; } }) })">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <x-lucide-search class="w-4 h-4 text-gray-400"/>
                                </div>
                                <input type="text"
                                    :value="customerSearchQuery"
                                    @input="onCustomerInput($event.target.value)"
                                    @blur="onCustomerBlur()"
                                    @keydown="onCustomerKeydown($event)"
                                    @focus="customerSearchOpen = customerSearchResults.length > 0"
                                    placeholder="Buscar por nombre o DNI"
                                    class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] pl-9 pr-3 py-2 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                {{-- Dropdown de resultados --}}
                                <div data-dropdown x-show="customerSearchOpen" x-cloak
                                    class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999] max-h-60 overflow-y-auto"
                                    style="display:none;">
                                    <template x-for="customer in customerSearchResults" :key="customer.id">
                                        <button type="button" @click="selectCustomer(customer)"
                                            class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition flex items-center gap-2">
                                            <span class="flex-1 min-w-0">
                                                <span class="font-medium truncate block" x-text="customer.full_name"></span>
                                                <span class="text-[10px] text-gray-400 truncate block" x-text="customer.dni ? 'DNI: ' + customer.dni : ''"></span>
                                                <span class="text-[10px] text-gray-400 truncate block" x-text="customer.email"></span>
                                            </span>
                                            <x-lucide-check class="w-4 h-4 shrink-0 text-gray-300"/>
                                        </button>
                                    </template>
                                    <div x-show="customerSearchResults.length === 0 && customerSearchQuery.length >= 2" class="px-3 py-2 text-xs text-gray-400 text-center">
                                        No se encontraron clientes
                                    </div>
                                </div>
                            </div>
                            <div class="min-h-[1rem]"><template x-if="errors.customer_name"><p class="text-[10px] text-red-500" x-text="errors.customer_name[0]"></p></template></div>
                        </div>
                        <div class="col-span-1">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">DNI</label>
                            <input type="text" x-model="form.dni" readonly
                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Correo</label>
                            <input type="email" x-model="form.email" readonly
                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                        </div>
                        <div class="col-span-1">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Teléfono</label>
                            <input type="text" x-model="form.phone" readonly
                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                        </div>
                    </div>

                    {{-- Fila 2: Nº Pedido (1 col) + Dirección (3 cols) + Distrito (2 cols) --}}
                    <div class="grid grid-cols-6 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Nº Pedido</label>
                            <input type="text" x-model="form.order_number" readonly
                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                        </div>
                        <div class="col-span-3">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Dirección De Entrega</label>
                            <input type="text" x-model="form.address" placeholder="Dirección de entrega"
                                class="w-full rounded-lg border bg-[#F9FAFB] border-gray-200 px-3 py-2 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/10 transition">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Distrito</label>
                            <input type="text" x-model="form.district" placeholder="Distrito..."
                                class="w-full rounded-lg border bg-[#F9FAFB] border-gray-200 px-3 py-2 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/10 transition">
                        </div>
                    </div>

                    {{-- Fila 3: Espacio vacío + Atención (2 cols) + Tipo (1 col) + Origen (1 col) --}}
                    <div class="grid grid-cols-6 gap-4">
                        <div class="col-span-2">
                            <div class="grid grid-cols-6 gap-4">
                        <div class="col-span-6">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Referencia o Nota</label>
                            <input type="text" x-model="form.note" placeholder="Referencia o nota adicional..."
                                class="w-full rounded-lg border bg-[#F9FAFB] border-gray-200 px-3 py-2 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/10 transition">
                        </div>
                    </div>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Atendido por</label>
                            <input type="text" x-model="form.attention" readonly
                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Tipo</label>
                            <input type="text" value="Venta" readonly
                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Origen</label>
                            <input type="text" x-model="form.origin" readonly
                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                        </div>
                    </div>

                    {{-- Fila 4: Estado Pago (1 col) + Método Pago (1 col) + Fecha (2 cols) --}}
                    <div class="grid grid-cols-6 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Estado del Pago</label>
                            <input type="text" x-model="form.payment_status" readonly
                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                        </div>
                        <div class="col-span-1">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Método de Pago</label>
                            <div x-data="{ open: false }" class="relative" x-init="$watch('open', val => { if(val) $nextTick(() => { const btn = $el.querySelector('button'); const dd = $el.querySelector('[data-dropdown]'); if(btn && dd) { const r = btn.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.minWidth = r.width + 'px'; } }) })">
                                <button type="button" @click="open = !open"
                                    class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition"
                                    :class="form.payment_method ? 'text-gray-700' : 'text-gray-400'">
                                    <span x-text="form.payment_method || 'Seleccionar'"></span>
                                    <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                </button>
                                <div data-dropdown x-show="open" @click.away="open = false"
                                    class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999]"
                                    style="display:none;">
                                    <template x-for="opt in ['Yape', 'Plin', 'Transferencia', 'Efectivo']" :key="opt">
                                        <button type="button" @click="form.payment_method = opt; open = false"
                                            class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                            :class="form.payment_method === opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"
                                            x-text="opt"></button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Fecha</label>
                            <input type="text" x-model="form.date" readonly
                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                        </div>
                        <div class="col-span-1">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Tipo de Envío</label>
                            <div x-data="{ open: false }" class="relative" x-init="$watch('open', val => { if(val) $nextTick(() => { const btn = $el.querySelector('button'); const dd = $el.querySelector('[data-dropdown]'); if(btn && dd) { const r = btn.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.minWidth = r.width + 'px'; } }) })">
                                <button type="button" @click="open = !open"
                                    class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition"
                                    :class="form.shipping_type ? 'text-gray-700' : 'text-gray-400'">
                                    <span x-text="form.shipping_type || 'Seleccionar'"></span>
                                    <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                </button>
                                <div data-dropdown x-show="open" @click.away="open = false"
                                    class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999]"
                                    style="display:none;">
                                    <template x-for="opt in ['Courier', 'Express']" :key="opt">
                                        <button type="button" @click="form.shipping_type = opt; open = false"
                                            class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                            :class="form.shipping_type === opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"
                                            x-text="opt"></button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="col-span-1">
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Costo de Envío</label>
                            <input type="text" :value="form.shipping_cost"
                                @input="let v=$event.target.value.replace(/[^0-9.]/g,'');let p=v.split('.');v=p[0]+(p.length>1?'.'+p[1].slice(0,2):'');$event.target.value=v;form.shipping_cost=v"
                                placeholder="0.00"
                                class="w-full rounded-lg bg-[#F9FAFB] border border-[#E5E7EB] px-3 py-2 text-xs text-right text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                        </div>
                    </div>

                </div>

                {{-- Tabla de Productos --}}
                <div class="space-y-3">
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Productos del Pedido</label>
                    <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs table-fixed">
                                <colgroup>
                                    <col style="width: 30%">
                                    <col style="width: 20%">
                                    <col style="width: 15%">
                                    <col style="width: 15%">
                                    <col style="width: 20%">
                                </colgroup>
                                <thead>
                                    <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                        <th class="pb-3 pt-4 px-4 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Producto</th>
                                        <th class="pb-3 pt-4 px-4 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Talla</th>
                                        <th class="pb-3 pt-4 px-4 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Cantidad</th>
                                        <th class="pb-3 pt-4 px-4 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">P. Unitario</th>
                                        <th class="pb-3 pt-4 px-4 font-semibold text-xs whitespace-nowrap">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(item, index) in items" :key="index">
                                        <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                        {{-- Producto con búsqueda --}}
                                        <td class="px-4 py-3 border-r border-[#F9FAFB]">
                                            <div class="relative" @click.outside="productSearchOpen = false" x-data x-init="$watch('productSearchOpen', val => { if(val && productSearchItemIndex === index) $nextTick(() => { const input = $el.querySelector('input'); const dd = $el.querySelector('[data-dropdown]'); if(input && dd) { const r = input.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.width = r.width + 'px'; } }) })">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <x-lucide-search class="w-4 h-4 text-gray-400"/>
                                                </div>
                                                <input type="text"
                                                    :value="item.searchQuery"
                                                    @input="onProductInput($event.target.value, index)"
                                                    @blur="onProductBlur(index)"
                                                    @keydown="onProductKeydown($event, index)"
                                                    @focus="productSearchOpen = productSearchResults.length > 0"
                                                    placeholder="Buscar producto..."
                                                    class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] pl-9 pr-3 py-2 text-xs focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                {{-- Dropdown de resultados de productos --}}
                                                <div data-dropdown x-show="productSearchOpen && productSearchItemIndex === index" x-cloak
                                                    class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999] max-h-60 overflow-y-auto"
                                                    style="display:none;">
                                                    <template x-for="product in productSearchResults" :key="product.id">
                                                        <button type="button" @click="selectProduct(product, index)"
                                                            class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition flex items-center gap-2">
                                                            <span class="flex-1 min-w-0">
                                                                <span class="font-medium truncate block" x-text="product.name"></span>
                                                                <span class="text-[10px] text-gray-400 truncate block" x-text="'SKU: ' + (product.sku || 'N/A')"></span>
                                                                <span class="text-[10px] text-gray-400 truncate block" x-text="'S/ ' + (product.price || 0).toFixed(2)"></span>
                                                            </span>
                                                            <x-lucide-check class="w-4 h-4 shrink-0 text-gray-300"/>
                                                        </button>
                                                    </template>
                                                    <div x-show="productSearchResults.length === 0 && productSearchQuery.length >= 2" class="px-3 py-2 text-xs text-gray-400 text-center">
                                                        No se encontraron productos
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        {{-- Talla --}}
                                        <td class="py-3 px-4 border-r border-[#F9FAFB]">
                                            <div x-data="{ open: false }" class="relative" x-init="$watch('open', val => { if(val) $nextTick(() => { const btn = $el.querySelector('button'); const dd = $el.querySelector('[data-dropdown]'); if(btn && dd) { const r = btn.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = r.left + 'px'; dd.style.minWidth = r.width + 'px'; } }) })">
                                                <button type="button" @click="item.product_selected ? open = !open : null"
                                                    class="w-full flex items-center justify-between text-xs rounded-lg border px-3 py-2 transition min-h-[30px]"
                                                    :class="item.product_selected ? 'bg-[#F9FAFB] border-[#E5E7EB] focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15' : 'bg-gray-200 border-gray-300 cursor-not-allowed'"
                                                    :class="item.size ? 'text-gray-700' : (item.product_selected ? 'text-gray-500' : 'text-gray-400')">
                                                    <span x-text="item.size || (item.product_selected ? 'Seleccionar' : '')"></span>
                                                    <x-lucide-chevron-down x-show="item.product_selected" class="w-4 h-4 shrink-0 text-gray-400"/>
                                                </button>
                                                <div data-dropdown x-show="open && item.product_selected" @click.away="open = false"
                                                    class="fixed bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-[9999]"
                                                    style="display:none;">
                                                    <template x-for="size in (item.availableSizes && item.availableSizes.length > 0 ? item.availableSizes : [])" :key="size">
                                                        <button type="button" @click="item.size = size; open = false"
                                                            class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                            :class="item.size === size ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"
                                                            x-text="size"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </td>
                                        {{-- Cantidad --}}
                                        <td class="py-3 px-4 border-r border-[#F9FAFB]">
                                            <input type="text" :value="item.quantity"
                                                @input="let v=$event.target.value.replace(/[^0-9]/g,'');$event.target.value=v;item.quantity=v"
                                                placeholder="0"
                                                class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-2 py-1.5 text-xs text-center text-gray-500 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition"
                                                inputmode="numeric">
                                        </td>
                                        {{-- Precio Unitario (Solo lectura) --}}
                                        <td class="py-3 px-4 border-r border-[#F9FAFB]">
                                            <input type="text" :value="'S/ ' + item.unit_price.toFixed(2)" readonly
                                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-2 py-1 text-xs text-gray-500 cursor-not-allowed text-right">
                                        </td>
                                        {{-- Subtotal (Solo lectura) --}}
                                        <td class="px-4 py-3">
                                            <input type="text" :value="'S/ ' + (item.quantity * item.unit_price).toFixed(2)" readonly
                                                class="w-full rounded-lg border bg-gray-200 border-gray-300 px-2 py-1 text-xs text-gray-500 cursor-not-allowed text-right font-medium">
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="items.length === 0">
                                    <td colspan="5" class="py-6 px-4">
                                        <div class="flex flex-col items-center justify-center">
                                            <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                                <x-lucide-package class="w-6 h-6 text-[#7C3AED]" />
                                            </div>
                                            <p class="text-xs font-semibold text-[#111827] mb-0.5">Sin productos agregados</p>
                                            <p class="text-[11px] text-gray-400">Comienza agregando un producto</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="addItem()"
                        class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition inline-flex items-center gap-1.5">
                        <x-lucide-circle-plus class="w-4 h-4"/>
                        Agregar producto
                    </button>
                </div>

                {{-- Subtotal, Envío y Total --}}
                <div class="flex justify-end mt-4 pt-3 border-t border-[#F3F4F6]">
                    <div class="w-56 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <p class="text-[10px] font-medium text-gray-400 uppercase tracking-wider">Subtotal</p>
                            <p class="text-xs text-gray-600" x-text="'S/ ' + subTotal.toFixed(2)"></p>
                        </div>
                        <div class="flex items-center justify-between">
                            <p class="text-[10px] font-medium text-gray-400 uppercase tracking-wider">Envío</p>
                            <p class="text-xs text-gray-600" x-text="'S/ ' + (parseFloat(form.shipping_cost) || 0).toFixed(2)"></p>
                        </div>
                        <div class="flex items-center justify-between border-t border-[#F3F4F6] pt-1.5">
                            <p class="text-xs font-medium text-gray-700">Total del Pedido</p>
                            <p class="text-sm font-bold text-[#111827]" x-text="'S/ ' + grandTotal.toFixed(2)"></p>
                        </div>
                    </div>
                </div>
            </div>
            </div>

            {{-- Footer fijo al borde inferior del modal — siempre visible para todas las pestañas --}}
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
                    <span>Crear pedido</span>
                </button>
            </div>
        </div>
    </div>
</div>
