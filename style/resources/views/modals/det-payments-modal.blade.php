<div x-data="{
    open: false,
    loading: false,
    confirming: false,
    payment: null,
    openModal(detail) {
        if (!detail || !detail.id) { this.closeModal(); return; }
        this.payment = null;
        this.loading = true;
        this.open = true;
        document.body.style.overflow = 'hidden';
        fetch(`/admin/payments/${detail.id}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
        .then(async response => {
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();
            if (!response.ok || !contentType.includes('application/json')) {
                let message = 'No se pudo cargar el detalle del pago.';
                try { const data = JSON.parse(text); message = data.message || message; } catch { message = text || message; }
                throw new Error(message);
            }
            return JSON.parse(text);
        })
        .then(data => { this.payment = data; })
        .catch(error => { console.error(error); showToast(error.message || 'Error al cargar el pago.', 'error'); this.closeModal(); })
        .finally(() => { this.loading = false; });
    },
    async confirmPayment() {
        if (!this.payment || this.payment.status !== 'PENDING') return;
        if (typeof showConfirm === 'function') {
            const ok = await showConfirm({
                title: `¿Confirmar el pago ${this.payment.transaction_code}?`,
                message: 'El pago pasará a Pagado y el pedido podrá ser empaquetado y enviado.',
                acceptLabel: 'Confirmar',
                cancelLabel: 'Cancelar',
            });
            if (!ok) return;
        }
        this.confirming = true;
        fetch(`/admin/payments/${this.payment.id}/confirm`, {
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
                let message = 'No se pudo confirmar el pago.';
                try { const data = JSON.parse(text); message = data.message || message; } catch { message = text || message; }
                throw new Error(message);
            }
            return JSON.parse(text);
        })
        .then(data => {
            if (data.success) {
                this.payment.status = data.status;
                this.payment.status_label = data.status_label;
                this.payment.status_color = data.status_color;
                this.payment.paid_at = data.paid_at;
                window.dispatchEvent(new CustomEvent('payments-updated'));
                if (typeof showToast === 'function') showToast(data.message || 'Pago confirmado', 'success');
            } else { throw new Error(data.message || 'Error al confirmar el pago'); }
        })
        .catch(error => { if (typeof showToast === 'function') showToast(error.message || 'Error al confirmar el pago', 'error'); else showToast(error.message || 'Error al confirmar el pago', 'error'); })
        .finally(() => { this.confirming = false; if (typeof hideConfirm === 'function') hideConfirm(); });
    },
    closeModal() { this.open = false; document.body.style.overflow = ''; },
}" @open-det-payment-modal.window="openModal($event.detail)" x-effect="document.body.style.overflow = open ? 'hidden' : ''">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()"
        @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0">
                <h2 class="text-sm font-semibold text-gray-900">Detalles del pago</h2>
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
                <template x-if="payment">
                    <div class="space-y-6">
                        <div class="flex items-center gap-3 flex-wrap">
                            <h3 class="text-base font-semibold text-[#090C17]" x-text="payment.transaction_code"></h3>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                                :class="payment.status_color" x-text="payment.status_label"></span>
                            <span class="text-xs text-[#6B7280]" x-text="payment.paid_at"></span>
                        </div>

                        <template x-if="payment.order">
                            <div class="grid grid-cols-5 gap-x-8 gap-6">
                                <div class="col-span-2 space-y-3">
                                    <label class="block text-xs font-medium text-gray-700">Información del pago:</label>
                                    <div class="w-full aspect-square max-h-[200px] border border-dashed border-[#DDD6FE] rounded-xl bg-[#F5F3FF] flex items-center justify-center overflow-hidden">
                                        <template x-if="payment.method_icon_url">
                                            <img :src="payment.method_icon_url" class="w-24 h-24 object-contain" alt="">
                                        </template>
                                        <template x-if="!payment.method_icon_url">
                                            <div class="flex flex-col items-center justify-center">
                                                <x-lucide-credit-card class="w-8 h-8 text-gray-400 mb-2" />
                                                <p class="text-[11px] text-gray-500 font-medium" x-text="payment.method_label"></p>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="space-y-2.5">
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">Método de pago:</span>
                                            <span class="text-xs text-[#374151] text-right" x-text="payment.method_label"></span>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">N° Pedido:</span>
                                            <span class="text-xs font-semibold text-[#111827] text-right" x-text="payment.order.order_number"></span>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">Estado:</span>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                                                :class="payment.order.status_color" x-text="payment.order.status_label"></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-span-3 space-y-3">
                                    <label class="block text-xs font-medium text-gray-700">Información del cliente:</label>
                                    <div class="space-y-2.5">
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">Nombre:</span>
                                            <span class="text-xs text-[#374151] text-right" x-text="payment.order.customer_name"></span>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">DNI:</span>
                                            <span class="text-xs text-[#374151] text-right" x-text="payment.order.customer_dni"></span>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">Teléfono:</span>
                                            <span class="text-xs text-[#374151] text-right" x-text="payment.order.customer_phone"></span>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">Correo:</span>
                                            <span class="text-xs text-[#374151] text-right truncate" x-text="payment.order.customer_email"></span>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">Origen:</span>
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium shrink-0"
                                                :class="payment.order.origin_is_web ? 'bg-emerald-50 text-emerald-700' : 'bg-sky-50 text-sky-700'">
                                                <template x-if="payment.order.origin_is_web"><x-lucide-globe class="w-3.5 h-3.5 shrink-0" /></template>
                                                <template x-if="!payment.order.origin_is_web"><x-lucide-clipboard-pen class="w-3.5 h-3.5 shrink-0" /></template>
                                                <span x-text="payment.order.origin_label"></span>
                                            </span>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">Dirección de entrega:</span>
                                            <span class="text-xs text-[#374151] text-right" x-text="payment.order.address_line"></span>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">Distrito:</span>
                                            <span class="text-xs text-[#374151] text-right" x-text="payment.order.district"></span>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-medium text-gray-700 shrink-0">Observaciones:</span>
                                            <span class="text-xs text-[#374151] text-right" x-text="payment.order.notes || '-'"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-gray-700">Productos del pedido</label>
                            <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-center">Imagen</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Producto</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-center">Talla</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-center">Cant.</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap text-right">P. Unitario</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs whitespace-nowrap text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="item in payment.items" :key="item.product_id + '-' + (item.size_name || '')">
                                            <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                <td class="py-2 px-3 border-r border-[#F9FAFB] text-center">
                                                    <template x-if="item.image_url">
                                                        <img :src="item.image_url" class="w-10 h-10 rounded-lg object-cover border border-[#E5E7EB] mx-auto" alt="">
                                                    </template>
                                                    <template x-if="!item.image_url">
                                                        <div class="w-10 h-10 rounded-lg bg-gray-100 border border-[#E5E7EB] flex items-center justify-center text-gray-400 text-[10px] mx-auto">IMG</div>
                                                    </template>
                                                </td>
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
                                        <tr x-show="!payment.items || payment.items.length === 0">
                                            <td colspan="6" class="px-4 py-6 text-center text-[11px] text-gray-400">Sin productos registrados</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <template x-if="payment.order">
                                <div class="flex justify-end">
                                    <div class="w-56 space-y-1.5 text-xs">
                                        <div class="flex items-center justify-between">
                                            <span class="text-gray-500">Subtotal</span>
                                            <span class="text-gray-700" x-text="'S/ ' + parseFloat(payment.order.subtotal).toFixed(2)"></span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-gray-500" x-text="'Envío (' + payment.order.shipping_type_label + ')'"></span>
                                            <span class="text-gray-700" x-text="'S/ ' + parseFloat(payment.order.shipping_cost).toFixed(2)"></span>
                                        </div>
                                        <div class="flex items-center justify-between border-t border-[#F3F4F6] pt-1.5">
                                            <span class="font-semibold text-[#111827]">Total</span>
                                            <span class="font-bold text-[#111827]" x-text="'S/ ' + parseFloat(payment.order.total).toFixed(2)"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-2 bg-white border-t border-gray-100">
                <template x-if="payment && payment.status === 'PENDING' && payment.provider !== 'MERCADOPAGO'">
                    <button type="button" @click="confirmPayment()" :disabled="confirming"
                        class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition inline-flex items-center gap-1.5"
                        :class="confirming ? 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed' : 'bg-[#F5F3FF] text-[#7C3AED] border-[#DDD6FE] hover:bg-[#EDE9FE]'">
                        <x-lucide-check class="w-4 h-4" />
                        <span x-text="confirming ? 'Confirmando...' : 'Confirmar pago'"></span>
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
