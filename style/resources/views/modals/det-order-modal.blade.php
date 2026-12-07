<div x-data="{
    open: false,
    loading: false,
    packing: false,
    order: null,
    currentImageIndex: 0,
    async packOrder() {
        if (!this.order || this.order.status !== 'PREPARING') return;
        if (this.order.payment_is_pending) {
            if (typeof showToast === 'function') showToast('El pago aún está pendiente. Confírmalo en la sección Pagos.', 'error');
            return;
        }
        if (typeof showConfirm === 'function') {
            const ok = await showConfirm({
                title: `¿Marcar el pedido ${this.order.order_number} como Empaquetado?`,
                message: 'El pedido pasará a estado Empaquetado y podrás crear su envío.',
                acceptLabel: 'Aceptar',
                cancelLabel: 'Cancelar',
            });
            if (!ok) return;
        }
        this.packing = true;
        fetch(`/admin/orders/${this.order.id}/pack`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
            },
            credentials: 'same-origin',
        })
        .then(async response => {
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();
            if (!response.ok || !contentType.includes('application/json')) {
                let message = 'Error al empaquetar el pedido.';
                try { const data = JSON.parse(text); message = data.message || message; } catch { message = text || message; }
                throw new Error(message);
            }
            return JSON.parse(text);
        })
        .then(data => {
            if (data.success) {
                this.order.status = data.order.status;
                this.order.status_label = data.order.status_label;
                this.order.status_color = data.order.status_color;
                window.dispatchEvent(new CustomEvent('order-created'));
                if (typeof showToast === 'function') showToast(data.message || 'Pedido empaquetado', 'success');
            } else { throw new Error(data.message || 'Error al empaquetar'); }
        })
        .catch(error => { showToast(error.message || 'Error al empaquetar el pedido', 'error'); })
        .finally(() => { this.packing = false; if (typeof hideConfirm === 'function') hideConfirm(); });
    },
    prevImage() {
        if (!this.order || !this.order.items || this.order.items.length === 0) return;
        this.currentImageIndex = this.currentImageIndex > 0 ? this.currentImageIndex - 1 : this.order.items.length - 1;
    },
    nextImage() {
        if (!this.order || !this.order.items || this.order.items.length === 0) return;
        this.currentImageIndex = this.currentImageIndex < this.order.items.length - 1 ? this.currentImageIndex + 1 : 0;
    },
    openModal(detail) {
        if (!detail || !detail.id) {
            this.closeModal();
            return;
        }
        this.order = null;
        this.loading = true;
        this.open = true;
        document.body.style.overflow = 'hidden';
        fetch(`/admin/orders/${detail.id}`, {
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
                let message = 'No se pudo cargar el detalle del pedido.';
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
            this.order = data;
        })
        .catch(error => {
            console.error(error);
            showToast(error.message || 'Error al cargar el pedido.', 'error');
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
}" @open-det-order-modal.window="openModal($event.detail)" x-effect="document.body.style.overflow = open ? 'hidden' : ''">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()"
        @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0">
                <h2 class="text-sm font-semibold text-gray-900">Detalles del pedido</h2>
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
                <template x-if="order">
                    <div class="space-y-6">
                        <div class="flex items-center gap-3">
                            <h3 class="text-base font-semibold text-[#090C17]" x-text="order.order_number"></h3>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                                :class="order.status_color" x-text="order.status_label"></span>
                            <span class="text-xs text-[#6B7280]" x-text="order.created_at"></span>
                        </div>

                        <div class="flex items-start gap-6">
                            <div class="w-[260px] h-[260px] border border-dashed border-[#DDD6FE] rounded-xl bg-[#F5F3FF] flex items-center justify-center overflow-hidden shrink-0 relative">
                                <template x-if="order && order.items && order.items.length > 0">
                                    <img :src="order.items[currentImageIndex]?.image_url" class="w-full h-full object-cover rounded-xl">
                                </template>
                                <template x-if="!order || !order.items || order.items.length === 0 || !order.items[currentImageIndex]?.image_url">
                                    <div class="flex flex-col items-center justify-center">
                                        <x-lucide-package class="w-8 h-8 text-gray-400 mb-2" />
                                        <p class="text-[11px] text-gray-500 font-medium">Sin imagen</p>
                                    </div>
                                </template>
                                <template x-if="order && order.items && order.items.length > 1">
                                    <div class="absolute justify-between center left-2 right-2 flex items-center gap-2    ">
                                        <button type="button" @click="prevImage()" class="w-6 h-6 rounded-lg bg-purple-200 text-[#7C3AED] flex items-center justify-center hover:bg-purple-300 transition">
                                            <x-lucide-chevron-left class="w-4 h-4" />
                                        </button>
                                        <button type="button" @click="nextImage()" class="w-6 h-6 rounded-lg bg-purple-200 text-[#7C3AED] flex items-center justify-center hover:bg-purple-300 transition">
                                            <x-lucide-chevron-right class="w-4 h-4" />
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <div class="flex-1 space-y-3 min-w-0">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Cliente</span>
                                    <span class="text-xs font-semibold text-[#111827] text-right truncate" x-text="order.customer?.full_name"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">DNI</span>
                                    <span class="text-xs text-[#374151] text-right" x-text="order.customer?.dni"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Teléfono</span>
                                    <span class="text-xs text-[#374151] text-right" x-text="order.customer?.phone"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Correo</span>
                                    <span class="text-xs text-[#374151] text-right truncate" x-text="order.customer?.email"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Origen</span>
                                    <template x-if="order.origin === 'Web'">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-medium shrink-0">
                                            <x-lucide-globe class="w-3.5 h-3.5 shrink-0" />
                                            Web
                                        </span>
                                    </template>
                                    <template x-if="order.origin !== 'Web'">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-medium shrink-0">
                                            <x-lucide-clipboard-pen class="w-3.5 h-3.5 shrink-0" />
                                            Manual
                                        </span>
                                    </template>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Tipo</span>
                                    <span class="text-xs text-[#374151] text-right" x-text="order.type"></span>
                                </div>
                                <template x-if="order.payment_is_pending">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-xs font-medium text-gray-700 shrink-0">Estado del pago</span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-semibold shrink-0">
                                            <x-lucide-clock-3 class="w-3.5 h-3.5 shrink-0" />
                                            Pago pendiente
                                        </span>
                                    </div>
                                </template>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Tipo de envío</span>
                                    <span class="text-xs text-[#374151] text-right" x-text="order.shipping_type_label || (order.shipping_type === 'COURIER' ? 'Courier' : 'Express')"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Dirección de entrega</span>
                                    <span class="text-xs text-[#374151] text-right truncate" x-text="order.address?.address_line"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Distrito</span>
                                    <span class="text-xs text-[#374151] text-right" x-text="order.address?.district"></span>
                                </div>
                            </div>
                        </div>
                        <template x-if="order.notes">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Observaciones</label>
                                <p class="text-xs text-[#374151] leading-relaxed" x-text="order.notes"></p>
                            </div>
                        </template>

                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-gray-700">Productos del pedido</label>
                            <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Producto</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-center">Talla</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-center">Cant.</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-right">P. Unitario</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs whitespace-nowrap text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="item in order.items" :key="item.product_id + '-' + (item.size_name || '')">
                                            <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]">
                                                    <span x-text="item.product_name"></span>
                                                    <span class="block text-[10px] text-gray-400" x-text="item.product_sku"></span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] text-center" x-text="item.size_name || '-'"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] text-center" x-text="item.quantity"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] text-right" x-text="'S/ ' + parseFloat(item.unit_price).toFixed(2)"></td>
                                                <td class="py-3 px-3 text-xs font-semibold text-[#111827] text-right" x-text="'S/ ' + parseFloat(item.subtotal).toFixed(2)"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="!order.items || order.items.length === 0">
                                            <td colspan="5" class="px-4 py-6 text-center text-[11px] text-gray-400">Sin productos registrados</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="flex justify-end">
                                <div class="w-56 space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="text-gray-500">Subtotal</span>
                                        <span class="text-gray-700" x-text="'S/ ' + parseFloat(order.subtotal).toFixed(2)"></span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-gray-500" x-text="'Envío (' + (order.shipping_type_label || (order.shipping_type === 'COURIER' ? 'Courier' : 'Express')) + ')'"></span>
                                        <span class="text-gray-700" x-text="'S/ ' + parseFloat(order.shipping_cost).toFixed(2)"></span>
                                    </div>
                                    <div class="flex items-center justify-between border-t border-[#F3F4F6] pt-1.5">
                                        <span class="font-semibold text-[#111827]">Total</span>
                                        <span class="font-bold text-[#111827]" x-text="'S/ ' + parseFloat(order.total).toFixed(2)"></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <template x-if="order.payment">
                            <div class="space-y-3">
                                <label class="block text-xs font-medium text-gray-700">Información de pago</label>
                                <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                    <table class="w-full text-xs">
                                        <thead>
                                            <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Método</th>
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">N° Transacción</th>
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-center">Estado</th>
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Fecha de pago</th>
                                                <th class="pb-3 pt-4 px-3 font-semibold text-xs whitespace-nowrap text-right">Monto pagado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="hover:bg-[#FAFBFC] transition">
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]">
                                                    <span class="inline-flex items-center gap-2">
                                                        <template x-if="order.payment.method_icon_url">
                                                            <img :src="order.payment.method_icon_url" class="w-4 h-4 object-contain" alt="">
                                                        </template>
                                                        <span x-text="order.payment.method_label"></span>
                                                    </span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] font-mono" x-text="order.payment.transaction_code"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-center">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                                        :class="order.payment.status_color" x-text="order.payment.status_label"></span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="order.payment.paid_at"></td>
                                                <td class="py-3 px-3 text-sm font-semibold text-[#111827] text-right" x-text="'S/ ' + parseFloat(order.payment.amount).toFixed(2)"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-2 bg-white border-t border-gray-100">
                <template x-if="order && order.status === 'PREPARING' && order.payment_is_pending">
                    <span class="mr-auto inline-flex items-center gap-1.5 text-[11px] font-semibold text-amber-600">
                        <x-lucide-triangle-alert class="w-4 h-4 shrink-0" />
                        Confirma el pago para poder empaquetar
                    </span>
                </template>
                <template x-if="order && order.status === 'PREPARING'">
                    <button type="button" @click="packOrder()" :disabled="packing || order.payment_is_pending"
                        class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition inline-flex items-center gap-1.5"
                        :class="(packing || order.payment_is_pending) ? 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed' : 'bg-[#F5F3FF] text-[#7C3AED] border-[#DDD6FE] hover:bg-[#EDE9FE]'">
                        <x-lucide-package class="w-4 h-4" />
                        <span>Empaquetado</span>
                    </button>
                </template>
                <button type="button" @click="closeModal()"
                    class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-2 font-semibold hover:bg-[#374151] transition">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
