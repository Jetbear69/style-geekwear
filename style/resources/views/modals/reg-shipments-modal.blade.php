<div x-data="{
    open: false,
    loading: false,
    submitting: false,
    order: null,
    deliveryPersonType: '',
    deliveryPersonDropdownOpen: false,
    deliveryPersonOptions: ['Interno', 'Externo'],
    form: { shipping_type: 'COURIER', carrier_tracking: '', courier_name: '', delivery_person: '', delivery_person_type: '', vehicle: '', delivery_type: '', shipped_at: '', estimated_delivery: '' },
    init() {
        this.$watch('form.shipping_type', () => this.syncDeliveryType());
        this.$watch('deliveryPersonType', value => {
            this.form.delivery_person_type = value;
            if (value === 'Interno') this.form.vehicle = '';
        });
    },
    calShip: { open: false, year: new Date().getFullYear(), month: new Date().getMonth() },
    calEst: { open: false, year: new Date().getFullYear(), month: new Date().getMonth() },
    monthNames: ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'],
    dayNames: ['L','M','X','J','V','S','D'],
    isCourier() { return (this.form.shipping_type || this.order?.shipping_type || '') === 'COURIER'; },
    isExpress() { return !this.isCourier(); },
    syncDeliveryType() {
        this.form.delivery_type = this.isExpress() ? 'Personalmente' : 'Agencia';
    },
    applyShippingType(type) {
        const shippingType = type === 'COURIER' ? 'COURIER' : 'EXPRESS';
        this.form.shipping_type = shippingType;
        this.syncDeliveryType();
        if (shippingType === 'COURIER') {
            this.deliveryPersonType = '';
            this.form.delivery_person_type = '';
            this.form.delivery_person = '';
            this.form.vehicle = '';
            this.form.courier_name = '';
        } else {
            this.form.carrier_tracking = '';
        }
    },
    calendarCells(cal) {
        const firstOffset = (new Date(cal.year, cal.month, 1).getDay() + 6) % 7;
        const daysInMonth = new Date(cal.year, cal.month + 1, 0).getDate();
        const daysPrev = new Date(cal.year, cal.month, 0).getDate();
        const cells = [];
        for (let i = firstOffset; i > 0; i--) cells.push({ day: daysPrev - i + 1, current: false });
        for (let d = 1; d <= daysInMonth; d++) cells.push({ day: d, current: true });
        let next = 1;
        while (cells.length % 7 !== 0) cells.push({ day: next++, current: false });
        return cells;
    },
    formatInputDate(iso) {
        if (!iso) return '';
        const [y, m, d] = iso.split('-');
        return `${d}/${m}/${y}`;
    },
    pickDate(field, calName, cell) {
        if (!cell.current) return;
        if (this.isCellDisabled(calName, cell)) return;
        const cal = this[calName];
        const iso = `${cal.year}-${String(cal.month + 1).padStart(2, '0')}-${String(cell.day).padStart(2, '0')}`;
        this.form[field] = iso;
        cal.open = false;
    },
    isCellDisabled(calName, cell) {
        if (!cell.current) return true;
        const cal = this[calName];
        const cellDate = new Date(cal.year, cal.month, cell.day);
        cellDate.setHours(0, 0, 0, 0);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        if (cellDate < today) return true;
        if (calName === 'calEst' && this.form.shipped_at) {
            const shippedDate = new Date(this.form.shipped_at);
            shippedDate.setHours(0, 0, 0, 0);
            if (cellDate < shippedDate) return true;
        }
        return false;
    },
    isPicked(field, calName, day) {
        const iso = this.form[field];
        if (!iso) return false;
        const cal = this[calName];
        const [y, m, d] = iso.split('-').map(Number);
        return y === cal.year && m === cal.month + 1 && d === day;
    },
    openCalendar(calName, field) {
        const other = calName === 'calShip' ? 'calEst' : 'calShip';
        this[other].open = false;
        const cal = this[calName];
        const iso = this.form[field];
        if (iso) {
            const [y, m] = iso.split('-').map(Number);
            cal.year = y; cal.month = m - 1;
        } else {
            const now = new Date();
            cal.year = now.getFullYear(); cal.month = now.getMonth();
        }
        cal.open = !cal.open;
    },
    openModal(detail) {
        if (!detail || !detail.id) { this.closeModal(); return; }
        if (detail.status === 'SHIPPING') {
            if (typeof showToast === 'function') showToast('El pedido ya tiene un Envío registrado', 'error');
            return;
        }
        if (detail.status === 'DELIVERED') {
            if (typeof showToast === 'function') showToast('El pedido ya fue entregado, no se puede crear un envío.', 'error');
            return;
        }
        if (detail.status === 'CANCEL') {
            if (typeof showToast === 'function') showToast('El pedido está cancelado, no se puede crear un envío.', 'error');
            return;
        }
        this.order = null;
        this.deliveryPersonType = '';
        this.deliveryPersonDropdownOpen = false;
        this.form = { shipping_type: 'COURIER', carrier_tracking: '', courier_name: '', delivery_person: '', delivery_person_type: '', vehicle: '', delivery_type: '', shipped_at: '', estimated_delivery: '' };
        this.calShip.open = false;
        this.calEst.open = false;
        this.loading = true;
        // No se abre el modal hasta confirmar que el pedido está Empaquetado.
        // Si no lo está, solo se muestra el aviso informativo.
        fetch(`/admin/shipments/create/${detail.id}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
        .then(async response => {
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();
            if (!response.ok || !contentType.includes('application/json')) {
                let message = 'No se pudo cargar el pedido.';
                let code = null;
                try { const data = JSON.parse(text); message = data.message || message; code = data.code || null; } catch { message = text || message; }
                const err = new Error(message);
                err.code = code;
                throw err;
            }
            return JSON.parse(text);
        })
        .then(data => {
            this.order = data.order;
            this.applyShippingType(data.order?.shipping_type);
            this.open = true;
            document.body.style.overflow = 'hidden';
        })
        .catch(error => {
            console.error(error);
            this.open = false;
            document.body.style.overflow = '';
            if (typeof showToast === 'function') showToast(error.message || 'Error al cargar el pedido.', 'error');
        })
        .finally(() => { this.loading = false; });
    },
    closeModal() { this.open = false; document.body.style.overflow = ''; },
    submit() {
        if (!this.order) return;
        if (this.isCourier() && !String(this.form.carrier_tracking || '').trim()) {
            showToast('Ingresa el código de seguimiento del courier.', 'error');
            return;
        }
        if (this.isCourier() && !String(this.form.courier_name || '').trim()) {
            showToast('Ingresa el nombre del courier.', 'error');
            return;
        }
        if (this.isExpress() && !String(this.form.delivery_person || '').trim()) {
            showToast('Ingresa el nombre del repartidor.', 'error');
            return;
        }
        const deliveryPersonType = String(this.deliveryPersonType || '').trim();
        if (this.isExpress() && deliveryPersonType !== 'Interno' && deliveryPersonType !== 'Externo') {
            showToast('Selecciona el tipo de repartidor.', 'error');
            return;
        }
        if (this.isExpress() && deliveryPersonType === 'Externo' && !String(this.form.vehicle || '').trim()) {
            showToast('Falta colocar la placa del vehículo.', 'error');
            return;
        }
        this.form.delivery_person_type = deliveryPersonType;
        this.submitting = true;
        fetch(`/admin/shipments/${this.order.id}`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
            },
            credentials: 'same-origin',
            body: JSON.stringify(this.form),
        })
        .then(async response => {
            const contentType = response.headers.get('content-type') || '';
            const text = await response.text();
            if (!response.ok || !contentType.includes('application/json')) {
                let message = 'Error al crear el envío.';
                try { const data = JSON.parse(text); message = data.message || message; } catch { message = text || message; }
                throw new Error(message);
            }
            return JSON.parse(text);
        })
        .then(data => {
            if (data.success) {
                this.closeModal();
                window.dispatchEvent(new CustomEvent('order-created'));
                if (typeof showToast === 'function') showToast('El envío fue registrado correctamente', 'success');
            } else { throw new Error(data.message || 'Error al crear el envío'); }
        })
        .catch(error => { showToast(error.message || 'Error al crear el envío', 'error'); })
        .finally(() => { this.submitting = false; });
    },
}" @open-reg-shipment-modal.window="openModal($event.detail)" x-effect="document.body.style.overflow = open ? 'hidden' : ''">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()"
        @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0">
                <h2 class="text-sm font-semibold text-gray-900">Crear envío</h2>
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
                <template x-if="order">
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-base font-semibold text-[#090C17]">Información del Envío</h3>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-gray-700 shrink-0">Cliente</span>
                                <span class="text-xs font-semibold text-[#111827] text-right truncate" x-text="order.customer_name"></span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-gray-700 shrink-0">Teléfono</span>
                                <span class="text-xs text-[#374151] text-right" x-text="order.customer_phone || '-'"></span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-gray-700 shrink-0">Dirección de entrega</span>
                                <span class="text-xs text-[#374151] text-right truncate" x-text="order.address_line"></span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-gray-700 shrink-0">Distrito</span>
                                <span class="text-xs text-[#374151] text-right" x-text="order.district"></span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-gray-700 shrink-0">N° Pedido</span>
                                <span class="text-xs font-semibold text-[#111827] text-right" x-text="order.order_number"></span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-gray-700 shrink-0">Estado</span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                                    :class="order.status_color" x-text="order.status_label"></span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-gray-700 shrink-0">Costo de envío</span>
                                <span class="text-xs text-[#374151] text-right" x-text="'S/ ' + parseFloat(order.shipping_cost || 0).toFixed(2)"></span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-gray-700 shrink-0">Observaciones</span>
                                <span class="text-xs text-[#374151] text-right" x-text="order.notes || '-'"></span>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <label class="block text-xs font-medium text-gray-700">Programar Envío</label>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Tipo de envío</label>
                                        <input type="text" :value="isCourier() ? 'Courier' : 'Express'" readonly
                                            class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Código de seguimiento</label>
                                        <input type="text" x-model="form.carrier_tracking" placeholder="Código del courier..."
                                            :disabled="isExpress()"
                                            :class="isExpress() ? 'bg-gray-200 border-gray-300 cursor-not-allowed text-gray-500' : ''"
                                            class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Repartidor</label>
                                        <div class="relative" @click.outside="deliveryPersonDropdownOpen = false">
                                            <button type="button" @click="deliveryPersonDropdownOpen = isCourier() ? false : !deliveryPersonDropdownOpen"
                                                :disabled="isCourier()"
                                                :class="isCourier() ? 'bg-gray-200 border-gray-300 cursor-not-allowed text-gray-500' : ''"
                                                class="w-full flex items-center justify-between text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                                <span :class="deliveryPersonType ? 'text-gray-700' : 'text-gray-500'" x-text="deliveryPersonType || 'Seleccionar'"></span>
                                                <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400" />
                                            </button>
                                            <div x-show="deliveryPersonDropdownOpen" x-cloak x-transition
                                                class="absolute left-0 right-0 mt-1 bg-white rounded-lg border border-gray-200 shadow-lg py-1 z-50">
                                                <template x-for="option in deliveryPersonOptions" :key="option">
                                                    <button type="button" @click="deliveryPersonType = option; deliveryPersonDropdownOpen = false"
                                                        class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition"
                                                        x-text="option"
                                                        :class="deliveryPersonType === option ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Placa de Vehículo</label>
                                        <input type="text" x-model="form.vehicle" placeholder=""
                                            :disabled="isCourier() || deliveryPersonType === 'Interno'"
                                            :class="(isCourier() || deliveryPersonType === 'Interno') ? 'bg-gray-200 border-gray-300 cursor-not-allowed text-gray-500' : ''"
                                            class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Nombre del repartidor</label>
                                    <input type="text" x-model="form.delivery_person" placeholder=""
                                        :disabled="isCourier()"
                                        :class="isCourier() ? 'bg-gray-200 border-gray-300 cursor-not-allowed text-gray-500' : ''"
                                        class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Tipo de entrega</label>
                                        <input type="text" :value="isExpress() ? 'Personalmente' : 'Agencia'" readonly
                                            class="w-full rounded-lg border bg-gray-200 border-gray-300 px-3 py-2 text-xs text-gray-500 cursor-not-allowed">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Nombre de courier</label>
                                        <input type="text" x-model="form.courier_name"
                                            :disabled="isExpress()"
                                            :class="isExpress() ? 'bg-gray-200 border-gray-300 cursor-not-allowed text-gray-500' : ''"
                                            class="w-full rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15 transition">
                                    </div>
                                </div>
                                <div class="relative" @click.outside="calShip.open = false">
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Fecha de envío</label>
                                    <button type="button" @click.stop="openCalendar('calShip', 'shipped_at')"
                                        class="w-full text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 transition flex items-center justify-between focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                        :class="form.shipped_at ? 'text-gray-700' : 'text-gray-400'">
                                        <span x-text="form.shipped_at ? formatInputDate(form.shipped_at) : 'Seleccionar fecha'"></span>
                                        <x-lucide-calendar-days class="w-4 h-4 shrink-0" x-bind:class="form.shipped_at || calShip.open ? 'text-[#7C3AED]' : ''" />
                                    </button>
                                    <div x-show="calShip.open" x-cloak x-transition class="absolute left-0 top-full mt-1.5 z-50 w-[264px] rounded-2xl border border-gray-200 bg-white shadow-[0_8px_24px_rgba(0,0,0,0.10)] p-3">
                                        <div class="flex items-center justify-between mb-2">
                                            <button type="button" @click.stop="calShip.month = calShip.month === 0 ? 11 : calShip.month - 1; if (calShip.month === 11) calShip.year--;" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                <x-lucide-chevron-left class="w-4 h-4"/>
                                            </button>
                                            <span class="text-xs font-semibold text-[#090C17]" x-text="monthNames[calShip.month] + ' ' + calShip.year"></span>
                                            <button type="button" @click.stop="calShip.month = calShip.month === 11 ? 0 : calShip.month + 1; if (calShip.month === 0) calShip.year++;" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                <x-lucide-chevron-right class="w-4 h-4"/>
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-7 mb-1">
                                            <template x-for="d in dayNames" :key="'sh-' + d">
                                                <span class="h-6 flex items-center justify-center text-[9px] font-medium uppercase text-gray-400" x-text="d"></span>
                                            </template>
                                        </div>
                                        <div class="grid grid-cols-7">
                                            <template x-for="(cell, idx) in calendarCells(calShip)" :key="'shd-' + idx">
                                                 <button type="button" @click.stop="pickDate('shipped_at', 'calShip', cell)" class="w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[11px] transition" :class="!cell.current || isCellDisabled('calShip', cell) ? 'text-gray-300 opacity-50 cursor-not-allowed' : (isPicked('shipped_at', 'calShip', cell.day) ? 'bg-[#7C3AED] text-white font-semibold shadow-sm' : 'text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED]')" x-text="cell.day"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                                <div class="relative" @click.outside="calEst.open = false">
                                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Entrega estimada</label>
                                    <button type="button" @click.stop="openCalendar('calEst', 'estimated_delivery')"
                                        class="w-full text-xs rounded-lg border bg-[#F9FAFB] border-[#E5E7EB] px-3 py-2 transition flex items-center justify-between focus:outline-none focus:border-[#7C3AED] focus:ring-4 focus:ring-[#7C3AED]/15"
                                        :class="form.estimated_delivery ? 'text-gray-700' : 'text-gray-400'">
                                        <span x-text="form.estimated_delivery ? formatInputDate(form.estimated_delivery) : 'Seleccionar fecha'"></span>
                                        <x-lucide-calendar-days class="w-4 h-4 shrink-0" x-bind:class="form.estimated_delivery || calEst.open ? 'text-[#7C3AED]' : ''" />
                                    </button>
                                    <div x-show="calEst.open" x-cloak x-transition class="absolute left-0 top-full mt-1.5 z-50 w-[264px] rounded-2xl border border-gray-200 bg-white shadow-[0_8px_24px_rgba(0,0,0,0.10)] p-3">
                                        <div class="flex items-center justify-between mb-2">
                                            <button type="button" @click.stop="calEst.month = calEst.month === 0 ? 11 : calEst.month - 1; if (calEst.month === 11) calEst.year--;" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                <x-lucide-chevron-left class="w-4 h-4"/>
                                            </button>
                                            <span class="text-xs font-semibold text-[#090C17]" x-text="monthNames[calEst.month] + ' ' + calEst.year"></span>
                                            <button type="button" @click.stop="calEst.month = calEst.month === 11 ? 0 : calEst.month + 1; if (calEst.month === 0) calEst.year++;" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                <x-lucide-chevron-right class="w-4 h-4"/>
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-7 mb-1">
                                            <template x-for="d in dayNames" :key="'es-' + d">
                                                <span class="h-6 flex items-center justify-center text-[9px] font-medium uppercase text-gray-400" x-text="d"></span>
                                            </template>
                                        </div>
                                        <div class="grid grid-cols-7">
                                            <template x-for="(cell, idx) in calendarCells(calEst)" :key="'esd-' + idx">
                                                 <button type="button" @click.stop="pickDate('estimated_delivery', 'calEst', cell)" class="w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[11px] transition" :class="!cell.current || isCellDisabled('calEst', cell) ? 'text-gray-300 opacity-50 cursor-not-allowed' : (isPicked('estimated_delivery', 'calEst', cell.day) ? 'bg-[#7C3AED] text-white font-semibold shadow-sm' : 'text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED]')" x-text="cell.day"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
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
                                        <template x-for="item in (order.items || [])" :key="item.product_id + '-' + (item.size_name || '')">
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
                                        <tr x-show="!order.items || order.items.length === 0">
                                            <td colspan="6" class="px-4 py-6 text-center text-[11px] text-gray-400">Sin productos registrados</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-2 bg-white border-t border-gray-100">
                <button type="button" @click="submit()" :disabled="submitting || loading"
                    class="text-[11px] rounded-lg px-3 py-2 font-semibold border transition inline-flex items-center gap-1.5"
                    :class="(submitting || loading) ? 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed' : 'bg-[#F5F3FF] text-[#7C3AED] border-[#DDD6FE] hover:bg-[#EDE9FE]'">
                    <x-lucide-send class="w-4 h-4" />
                    <span>Crear envío</span>
                </button>
                <button type="button" @click="closeModal()"
                    class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-2 font-semibold hover:bg-[#374151] transition">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
