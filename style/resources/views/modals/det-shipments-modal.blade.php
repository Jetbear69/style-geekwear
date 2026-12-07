<div x-data="{
    open: false,
    loading: false,
    submitting: false,
    delivering: false,
    shipment: null,
    statusOpen: false,
    selectedStatus: '',
    /* Listo para recojo no se elige aquí: se marca desde el ícono de
       mensaje de la tabla de pedidos, que también envía el aviso. */
    statusOptions: [
        { value: 'PREPARING', label: 'En preparación' },
        { value: 'PACKED', label: 'Empaquetado' },
        { value: 'SHIPPING', label: 'Enviado' },
        { value: 'DELIVERED', label: 'Entregado' },
        { value: 'CANCEL', label: 'Cancelado' },
    ],
    steps: ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'],
    stepLabels: {
        PREPARING: 'En preparación',
        PACKED: 'Empaquetado',
        SHIPPING: 'Enviado',
        READY_FOR_PICKUP: 'Listo para recojo',
        DELIVERED: 'Entregado',
    },
    openModal(detail) {
        if (!detail || (!detail.id && !detail.shipment_id && !detail.order_id)) { this.closeModal(); return; }
        this.shipment = null;
        this.selectedStatus = '';
        this.statusOpen = false;
        this.loading = true;
        const url = detail.shipment_id ? `/admin/shipments/${detail.shipment_id}` : `/admin/shipments/order/${detail.order_id || detail.id}`;
        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
        .then(async response => {
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();
            if (!response.ok || !contentType.includes('application/json')) {
                let message = 'No se pudo cargar el envío.';
                try { const data = JSON.parse(text); message = data.message || message; } catch { message = text || message; }
                throw new Error(message);
            }
            return JSON.parse(text);
        })
        .then(data => {
            this.shipment = data.shipment || data;
            this.selectedStatus = this.shipment.status;
            this.open = true;
            document.body.style.overflow = 'hidden';
        })
        .catch(error => { console.error(error); if (typeof showToast === 'function') showToast(error.message || 'No se encontró envío para este pedido.', 'error'); })
        .finally(() => { this.loading = false; });
    },
    closeModal() { this.open = false; this.statusOpen = false; document.body.style.overflow = ''; },
                        get isCourierShipping() {
                            return this.shipment && this.shipment.status === 'SHIPPING' && this.shipment.order && this.shipment.order.shipping_type === 'COURIER';
                        },
                        get isExpressShipping() {
                            return this.shipment && this.shipment.order && this.shipment.order.shipping_type === 'EXPRESS';
                        },
                        get isLocked() { return this.shipment && (this.shipment.status === 'DELIVERED' || this.shipment.status === 'CANCEL'); },
    get selectedLabel() {
        const found = this.statusOptions.find(o => o.value === this.selectedStatus);
        return found ? found.label : (this.stepLabels[this.selectedStatus] || 'Seleccionar');
    },
    stepIndex(status) { const i = this.steps.indexOf(status); return i === -1 ? 0 : i; },
    /* El timeline courier incluye Listo para recojo; el express no. */
    get timelineSteps() {
        const isCourier = this.shipment && this.shipment.order && this.shipment.order.shipping_type === 'COURIER';
        return isCourier ? this.steps : ['PREPARING', 'PACKED', 'SHIPPING', 'DELIVERED'];
    },
    async updateStatus() {
        if (!this.shipment || !this.selectedStatus || this.selectedStatus === this.shipment.status) return;
        if (typeof showConfirm === 'function') {
            const ok = await showConfirm({
                title: `¿Cambiar el estado a ${this.selectedLabel}?`,
                message: 'El cambio se reflejará también en el estado del pedido.',
                acceptLabel: 'Aceptar',
                cancelLabel: 'Cancelar',
            });
            if (!ok) return;
        }
        this.submitting = true;
        fetch(`/admin/shipments/${this.shipment.id}/status`, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
            },
            credentials: 'same-origin',
            body: JSON.stringify({ status: this.selectedStatus }),
        })
        .then(async response => {
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();
            if (!response.ok || !contentType.includes('application/json')) {
                let message = 'Error al actualizar el estado.';
                try { const data = JSON.parse(text); message = data.message || message; } catch { message = text || message; }
                throw new Error(message);
            }
            return JSON.parse(text);
        })
        .then(data => {
            if (data.success) {
                this.shipment = data.shipment;
                this.selectedStatus = this.shipment.status;
                this.statusOpen = false;
                window.dispatchEvent(new CustomEvent('order-created'));
                if (typeof showToast === 'function') showToast(data.message || 'Estado actualizado', 'success');
            } else { throw new Error(data.message || 'Error al actualizar'); }
        })
        .catch(error => { if (typeof showToast === 'function') showToast(error.message || 'Error al actualizar el estado', 'error'); })
        .finally(() => { this.submitting = false; if (typeof hideConfirm === 'function') hideConfirm(); });
    },
    async deliver() {
        if (!this.shipment || !['SHIPPING', 'READY_FOR_PICKUP'].includes(this.shipment.status)) return;

        // El courier debe pasar primero por Listo para recojo (aviso por WhatsApp).
        const isCourier = this.shipment.order && this.shipment.order.shipping_type === 'COURIER';
        if (isCourier && this.shipment.status !== 'READY_FOR_PICKUP') {
            if (typeof showToast === 'function') {
                showToast('Primero marca Listo para recojo.', 'error');
            }
            return;
        }

        if (typeof showConfirm === 'function') {
            const ok = await showConfirm({
                title: `¿Marcar el envío ${this.shipment.tracking_code} como Entregado?`,
                message: this.shipment.status === 'READY_FOR_PICKUP'
                    ? 'Confirmas que el cliente ya recogió su pedido en la agencia.'
                    : 'El envío pasará a estado Entregado.',
                acceptLabel: 'Aceptar',
                cancelLabel: 'Cancelar',
            });
            if (!ok) return;
        }
        this.delivering = true;
        fetch(`/admin/shipments/${this.shipment.id}/status`, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
            },
            credentials: 'same-origin',
            body: JSON.stringify({ status: 'DELIVERED' }),
        })
        .then(async response => {
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();
            if (!response.ok || !contentType.includes('application/json')) {
                let message = 'Error al entregar el envío.';
                try { const data = JSON.parse(text); message = data.message || message; } catch { message = text || message; }
                throw new Error(message);
            }
            return JSON.parse(text);
        })
        .then(data => {
            if (data.success) {
                this.shipment = data.shipment;
                window.dispatchEvent(new CustomEvent('order-created'));
                if (typeof showToast === 'function') showToast(data.message || 'Envío entregado', 'success');
            } else { throw new Error(data.message || 'Error al entregar'); }
        })
        .catch(error => { if (typeof showToast === 'function') showToast(error.message || 'Error al entregar el envío', 'error'); })
        .finally(() => { this.delivering = false; if (typeof hideConfirm === 'function') hideConfirm(); });
    },
}" @open-det-shipment-modal.window="openModal($event.detail)" x-effect="document.body.style.overflow = open ? 'hidden' : ''">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()"
        @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0">
                <h2 class="text-sm font-semibold text-gray-900">Seguimiento del envío</h2>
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
                <template x-if="shipment">
                    <div class="space-y-6">
                        <div class="flex items-center gap-3 flex-wrap">
                            <h3 class="text-base font-semibold text-[#090C17]" x-text="shipment.tracking_code"></h3>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                                :class="shipment.status_color" x-text="shipment.status_label"></span>
                            <span class="text-xs text-[#6B7280]" x-text="shipment.created_at"></span>
                        </div>

                        <template x-if="shipment.order">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Pedido</span>
                                    <span class="text-xs font-semibold text-[#111827] text-right truncate" x-text="shipment.order.order_number"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Cliente</span>
                                    <span class="text-xs text-[#374151] text-right truncate" x-text="shipment.order.customer_name"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Dirección de entrega</span>
                                    <span class="text-xs text-[#374151] text-right truncate" x-text="shipment.order.address_line"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Distrito</span>
                                    <span class="text-xs text-[#374151] text-right" x-text="shipment.order.district"></span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-gray-700 shrink-0">Tipo de envío</span>
                                    <span class="text-xs text-[#374151] text-right" x-text="shipment.order.shipping_type_label"></span>
                                </div>
                            </div>
                        </template>

                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-gray-700">Información logística</label>
                            <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                <table class="w-full text-xs">
                                    <thead>
                                        <template x-if="isExpressShipping">
                                            <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                                        <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Nombre del repartidor</th>
                                                        <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Placa de Vehículo</th>
                                                        <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Fecha de envío</th>
                                                        <th class="pb-3 pt-4 px-3 font-semibold text-xs whitespace-nowrap">Fecha de entrega</th>
                                                    </tr>
                                                </template>
                                                <template x-if="!isExpressShipping">
                                                    <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                                        <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Nombre de agencia</th>
                                                        <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Código de seguimiento</th>
                                                        <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Fecha de envío</th>
                                                        <th class="pb-3 pt-4 px-3 font-semibold text-xs whitespace-nowrap">Fecha de entrega</th>
                                                    </tr>
                                                </template>
                                            </thead>
                                            <tbody>
                                                <template x-if="isExpressShipping">
                                                    <tr class="hover:bg-[#FAFBFC] transition">
                                                        <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="shipment.delivery_person || '-'"></td>
                                                        <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="shipment.vehicle || '-'"></td>
                                                        <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="shipment.shipped_at || '-'"></td>
                                                        <td class="py-3 px-3 text-xs text-[#374151]" x-text="shipment.delivered_at || '-'"></td>
                                                    </tr>
                                                </template>
                                                <template x-if="!isExpressShipping">
                                                    <tr class="hover:bg-[#FAFBFC] transition">
                                                        <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="shipment.courier_name || '-'"></td>
                                                        <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="shipment.carrier_tracking || '-'"></td>
                                                        <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151]" x-text="shipment.shipped_at || '-'"></td>
                                                        <td class="py-3 px-3 text-xs text-[#374151]" x-text="shipment.delivered_at || '-'"></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-gray-700 mb-2">Productos del envío</label>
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
                                        <template x-for="item in (shipment.order?.items || [])" :key="item.product_id + '-' + (item.size_name || '')">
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
                                        <tr x-show="!shipment.order?.items || shipment.order.items.length === 0">
                                            <td colspan="6" class="px-4 py-6 text-center text-[11px] text-gray-400">Sin productos registrados</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-gray-700">Estados del pedido</label>
                            <div class="flex items-center gap-1">
                                <template x-for="(step, idx) in timelineSteps" :key="step">
                                    <div class="flex-1 flex items-center gap-1">
                                        <div class="flex-1">
                                            <div class="h-1.5 rounded-full" :class="stepIndex(shipment.status) >= stepIndex(step) ? 'bg-purple-600' : 'bg-gray-200'"></div>
                                            <div class="flex items-center gap-1 mt-1">
                                                <x-lucide-circle-check class="w-4 h-4 shrink-0"
                                                    x-bind:class="stepIndex(shipment.status) >= stepIndex(step) ? 'text-emerald-600' : 'text-gray-400'" />
                                                <p class="text-xs font-medium" :class="stepIndex(shipment.status) >= stepIndex(step) ? 'text-gray-700' : 'text-gray-500'" x-text="stepLabels[step]"></p>
                                            </div>
                                        </div>
                                <template x-if="idx < steps.length - 1"><div class="w-1"></div></template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-2 bg-white border-t border-gray-100">
                {{-- Enviado (express o courier) o listo para recojo: confirmar entrega --}}
                <template x-if="shipment && (shipment.status === 'SHIPPING' || shipment.status === 'READY_FOR_PICKUP')">
                    <button type="button" @click="deliver()" :disabled="delivering"
                        class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition inline-flex items-center gap-1.5"
                        :class="delivering ? 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed' : 'bg-[#F5F3FF] text-[#7C3AED] border-[#DDD6FE] hover:bg-[#EDE9FE]'">
                        <x-lucide-check class="w-4 h-4" />
                        <span>Entregado</span>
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
