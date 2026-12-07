<x-app-layout>
    <div x-data="{
        exportOpen: false,
        filterOpen: false,
        origenOpen: false,
        estadoOpen: false,
        pagoOpen: false,
        loading: false,
        searchRequestId: 0,
        search: '{{ request('search') }}',
        originSelected: '{{ request('origin', 'Todos') }}',
        statusSelected: '{{ request('status', 'Todos') }}',
        paymentMethodSelected: '{{ request('payment_method', 'Todos') }}',
        dateFrom: null,
        dateTo: null,
        calFrom: { open: false, year: new Date().getFullYear(), month: new Date().getMonth() },
        calTo: { open: false, year: new Date().getFullYear(), month: new Date().getMonth() },
        monthNames: ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'],
        dayNames: ['L','M','X','J','V','S','D'],
        toggleCalendar(key) {
            const cal = this['cal' + key];
            const other = 'cal' + (key === 'From' ? 'To' : 'From');
            this[other].open = false;
            this.origenOpen = false;
            this.estadoOpen = false;
            this.pagoOpen = false;
            if (!cal.open) {
                const base = key === 'From' ? this.dateFrom : this.dateTo;
                const ref = base || new Date();
                cal.year = ref.getFullYear();
                cal.month = ref.getMonth();
            }
            cal.open = !cal.open;
        },
        changeMonth(key, dir) {
            const cal = this['cal' + key];
            let m = cal.month + dir;
            if (m < 0) { m = 11; cal.year--; }
            if (m > 11) { m = 0; cal.year++; }
            cal.month = m;
        },
        calendarCells(key) {
            const cal = this['cal' + key];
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
        isSelectedDay(key, day) {
            const date = key === 'From' ? this.dateFrom : this.dateTo;
            if (!date) return false;
            const cal = this['cal' + key];
            return date.getFullYear() === cal.year && date.getMonth() === cal.month && date.getDate() === day;
        },
        selectDate(key, cell) {
            if (!cell.current) return;
            const cal = this['cal' + key];
            const date = new Date(cal.year, cal.month, cell.day);
            if (key === 'From') {
                this.dateFrom = date;
                if (this.dateTo && this.dateTo < date) this.dateTo = null;
                this.calFrom.open = false;
            } else {
                this.dateTo = date;
                if (this.dateFrom && date < this.dateFrom) this.dateFrom = null;
                this.calTo.open = false;
            }
        },
        formatFilterDate(date) {
            if (!date) return '';
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + d;
        },
        hasActiveFilters() {
            return this.search.trim() !== ''
                || this.originSelected !== 'Todos'
                || this.statusSelected !== 'Todos'
                || this.paymentMethodSelected !== 'Todos'
                || this.dateFrom !== null
                || this.dateTo !== null;
        },
        normalizeOriginValue(value) {
            if (value === 'Manual') return 'STORE';
            if (value === 'Web') return 'WEB';
            return value;
        },
        normalizeStatusValue(value) {
            if (value === 'En preparación') return 'PREPARING';
            if (value === 'Empaquetado') return 'PACKED';
            if (value === 'Enviado') return 'SHIPPING';
            if (value === 'Listo para recojo') return 'READY_FOR_PICKUP';
            if (value === 'Entregado') return 'DELIVERED';
            if (value === 'Cancelado') return 'CANCEL';
            return value;
        },
        buildFilterUrl() {
            const params = new URLSearchParams();
            if (this.search.trim()) params.set('search', this.search.trim());
            if (this.originSelected !== 'Todos') params.set('origin', this.normalizeOriginValue(this.originSelected));
            if (this.statusSelected !== 'Todos') params.set('status', this.normalizeStatusValue(this.statusSelected));
            if (this.paymentMethodSelected !== 'Todos') params.set('payment_method', this.paymentMethodSelected);
            if (this.dateFrom) params.set('date_from', this.formatFilterDate(this.dateFrom));
            if (this.dateTo) params.set('date_to', this.formatFilterDate(this.dateTo));
            return '{{ route('admin.orders.index') }}' + (params.toString() ? '?' + params.toString() : '');
        },
        fetchOrders(url) {
            if (!url) url = this.buildFilterUrl();
            const requestId = ++this.searchRequestId;
            this.loading = true;
            const container = document.getElementById('orders-table-container');
            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            })
            .then(r => r.text())
            .then(html => {
                if (requestId !== this.searchRequestId) {
                    return;
                }
                if (container) {
                    container.innerHTML = html;
                    if (window.initAdminTree) window.initAdminTree(container);
                }
                history.pushState({}, '', url);
                this.bindPagination();
            })
            .finally(() => {
                if (requestId !== this.searchRequestId) {
                    return;
                }
                this.loading = false;
                this.filterOpen = false;
                this.origenOpen = false;
                this.estadoOpen = false;
                this.pagoOpen = false;
                this.calFrom.open = false;
                this.calTo.open = false;
            });
        },
        applyFilters() {
            this.fetchOrders(this.buildFilterUrl());
        },
        bindPagination() {
            document.querySelectorAll('#orders-table-container [data-pagination-link]').forEach(link => {
                if (link.dataset.bound === '1') return;
                link.dataset.bound = '1';
                link.addEventListener('click', event => {
                    event.preventDefault();
                    this.fetchOrders(link.href);
                });
            });
        },
        init() {
            this.bindPagination();
        },
        clearFilters() {
            this.search = '';
            this.originSelected = 'Todos';
            this.statusSelected = 'Todos';
            this.paymentMethodSelected = 'Todos';
            this.dateFrom = null;
            this.dateTo = null;
            this.origenOpen = false;
            this.estadoOpen = false;
            this.pagoOpen = false;
            this.calFrom = { open: false, year: new Date().getFullYear(), month: new Date().getMonth() };
            this.calTo = { open: false, year: new Date().getFullYear(), month: new Date().getMonth() };
            this.fetchOrders('{{ route('admin.orders.index') }}');
        },
        async cancelOrder(id) {
            if (!id) return;
            if (typeof showConfirm === 'function') {
                const ok = await showConfirm({
                    title: '¿Cancelar este pedido?',
                    message: 'El pedido pasará a estado Cancelado y el stock de los productos se restaurará.',
                    acceptLabel: 'Aceptar',
                    cancelLabel: 'Cancelar',
                });
                if (!ok) return;
            }
            try {
                const response = await fetch(`/admin/orders/${id}/cancel`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                    },
                    credentials: 'same-origin',
                });
                const data = await response.json();
                if (data.success) {
                    window.dispatchEvent(new CustomEvent('order-created'));
                    if (typeof showToast === 'function') {
                        showToast('El pedido fue cancelado correctamente', 'error');
                    }
                } else {
                    showToast(data.message || 'Error al cancelar el pedido.', 'error');
                }
            } catch (error) {
                showToast(error.message || 'Error al cancelar el pedido.', 'error');
            } finally {
                if (typeof hideConfirm === 'function') hideConfirm();
            }
        },
        async notifyPickup(orderId, whatsappUrl, alreadyReady) {
            if (!orderId) return;

            if (!whatsappUrl) {
                showToast('El cliente no tiene un teléfono válido registrado.', 'error');
                return;
            }

            let waWindow = null;

            if (!alreadyReady && typeof showConfirm === 'function') {
                const ok = await showConfirm({
                    title: '¿Marcar como Listo para recojo?',
                    message: 'Se abrirá WhatsApp con el aviso para el cliente.',
                    acceptLabel: 'Abrir WhatsApp',
                    cancelLabel: 'Cancelar',
                    onAccept: () => {
                        // Dentro del clic de Aceptar para que el navegador
                        // permita abrir la pestaña de WhatsApp.
                        waWindow = window.open('', '_blank');
                        if (waWindow) {
                            try {
                                waWindow.document.title = 'WhatsApp';
                                waWindow.document.body.textContent = 'Preparando WhatsApp…';
                                waWindow.document.body.style.cssText = 'font-family:system-ui,sans-serif;padding:24px;color:#374151';
                            } catch (e) {
                                // Sin acceso al documento: se navega igual al finalizar.
                            }
                        }
                    },
                });
                if (!ok) {
                    if (waWindow) waWindow.close();
                    return;
                }
            } else {
                // Reenvío (ya está listo) o sin tarjeta de confirmación.
                waWindow = window.open('', '_blank');
            }

            if (alreadyReady) {
                if (waWindow) {
                    waWindow.location.href = whatsappUrl;
                } else {
                    window.open(whatsappUrl, '_blank');
                }
                return;
            }

            try {
                const response = await fetch(`/admin/orders/${orderId}/ready-for-pickup`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                    },
                    credentials: 'same-origin',
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'No se pudo marcar el pedido como listo para recojo.');
                }
                const finalUrl = data.whatsapp_url || whatsappUrl;
                if (waWindow) {
                    waWindow.location.href = finalUrl;
                } else {
                    window.open(finalUrl, '_blank');
                }
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Pedido listo para recojo', 'success');
                }
                window.dispatchEvent(new CustomEvent('order-created'));
            } catch (error) {
                if (waWindow) waWindow.close();
                showToast(error.message || 'No se pudo marcar el pedido como listo para recojo.', 'error');
            } finally {
                if (typeof hideConfirm === 'function') hideConfirm();
            }
        },
        exportOrders() {
            const params = new URLSearchParams();
            if (this.search.trim()) params.set('search', this.search.trim());
            if (this.originSelected !== 'Todos') params.set('origin', this.normalizeOriginValue(this.originSelected));
            if (this.statusSelected !== 'Todos') params.set('status', this.normalizeStatusValue(this.statusSelected));
            if (this.paymentMethodSelected !== 'Todos') params.set('payment_method', this.paymentMethodSelected);
            if (this.dateFrom) params.set('date_from', this.formatFilterDate(this.dateFrom));
            if (this.dateTo) params.set('date_to', this.formatFilterDate(this.dateTo));
            const url = '{{ route('admin.orders.export') }}' + (params.toString() ? '?' + params.toString() : '');
            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(response) {
                if (!response.ok) {
                    throw new Error('Error ' + response.status);
                }
                return response.blob();
            })
            .then(function(blob) {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'pedidos_' + new Date().toISOString().slice(0,10) + '.csv';
                a.click();
                URL.revokeObjectURL(a.href);
            })
            .catch(function(error) {
                showToast(error.message, 'error');
            });
        }
    }" @order-created.window="clearFilters()" class="w-full min-h-full flex flex-col gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-[#111827]">Gestión de Pedidos</h1>
            <p class="mt-1 text-sm text-[#6B7280]">Consulta y gestión de las ventas registradas en el sistema</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
            <div class="flex items-center justify-between gap-3 p-4 border-b border-gray-100">
                <div class="w-1/3">
                    <div class="relative">
                            <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 shrink-0 w-4 h-4 text-gray-400"/>
                            <input type="text"
                                x-model="search"
                                @input="clearTimeout(window.ordersSearchTimer); window.ordersSearchTimer = setTimeout(() => { fetchOrders(); }, 400)"
                                placeholder="Buscar por N° Pedido, cliente, DNI o teléfono..."
                                class="w-full text-xs rounded-lg pl-9 pr-3 py-1.5 border border-gray-200 bg-gray-50 text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="relative" @click.outside="filterOpen = false; origenOpen = false; estadoOpen = false; pagoOpen = false; calFrom.open = false; calTo.open = false;">
                        <button type="button" @click.stop="filterOpen = !filterOpen; origenOpen = false; estadoOpen = false; pagoOpen = false; calFrom.open = false; calTo.open = false" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] transition flex items-center gap-1.5">
                            <x-lucide-filter class="w-4 h-4"/>
                            Filtrar
                        </button>
                        <div x-show="filterOpen" x-cloak x-transition
                            class="absolute right-0 top-full mt-1 w-72 bg-white rounded-xl border border-gray-200 shadow-lg py-4 z-40">
                            {{-- Origen --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Origen</p>
                                <div class="relative" @click.outside="origenOpen = false">
                                    <button type="button" @click.stop="estadoOpen = false; pagoOpen = false; calFrom.open = false; calTo.open = false; origenOpen = !origenOpen" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="originSelected"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="origenOpen" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-[60]">
                                        <template x-for="opt in ['Todos','Manual','Web']" :key="opt">
                                            <button type="button" @click.stop="originSelected = opt; origenOpen = false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="originSelected === opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Estado --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Estado</p>
                                <div class="relative" @click.outside="estadoOpen = false">
                                    <button type="button" @click.stop="origenOpen = false; pagoOpen = false; calFrom.open = false; calTo.open = false; estadoOpen = !estadoOpen" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="statusSelected"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="estadoOpen" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-[60] max-h-52 overflow-y-auto">
                                        <template x-for="opt in ['Todos','En preparación','Empaquetado','Enviado','Listo para recojo','Entregado','Cancelado']" :key="opt">
                                            <button type="button" @click.stop="statusSelected = opt; estadoOpen = false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="statusSelected === opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Método de Pago --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Método de Pago</p>
                                <div class="relative" @click.outside="pagoOpen = false">
                                    <button type="button" @click.stop="origenOpen = false; estadoOpen = false; calFrom.open = false; calTo.open = false; pagoOpen = !pagoOpen" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="paymentMethodSelected"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="pagoOpen" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-[60]">
                                        <template x-for="opt in ['Todos','Yape','Plin','Transferencia','Efectivo']" :key="opt">
                                            <button type="button" @click.stop="paymentMethodSelected = opt; pagoOpen = false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="paymentMethodSelected === opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Rango de Fechas --}}
                            <div class="pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Rango de Fechas</p>
                                <div class="space-y-2">
                                    <div class="relative" @click.outside="calFrom.open = false">
                                        <button type="button" @click.stop="toggleCalendar('From')" class="w-full text-[11px] bg-gray-50 border border-gray-200 rounded-lg pl-2.5 pr-2 py-1.5 font-medium transition flex items-center justify-between" :class="dateFrom ? 'text-[#090C17] border-gray-200' : 'text-gray-400 hover:border-[#7C3AED] hover:text-[#7C3AED]'">
                                            <span x-text="dateFrom ? formatFilterDate(dateFrom) : 'Desde'"></span>
                                            <x-lucide-calendar-days class="w-4 h-4 shrink-0" x-bind:class="calFrom.open || dateFrom ? 'text-[#7C3AED]' : ''"/>
                                        </button>
                                        <div x-show="calFrom.open" x-cloak x-transition class="absolute left-0 top-full mt-1.5 z-50 w-[264px] rounded-2xl border border-gray-200 bg-white shadow-[0_8px_24px_rgba(0,0,0,0.10)] p-3">
                                            <div class="flex items-center justify-between mb-2">
                                                <button type="button" @click.stop="changeMonth('From', -1)" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <x-lucide-chevron-left class="w-4 h-4"/>
                                                </button>
                                                <span class="text-xs font-semibold text-[#090C17]" x-text="monthNames[calFrom.month] + ' ' + calFrom.year"></span>
                                                <button type="button" @click.stop="changeMonth('From', 1)" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <x-lucide-chevron-right class="w-4 h-4"/>
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-7 mb-1">
                                                <template x-for="d in dayNames" :key="'fh-' + d">
                                                    <span class="h-6 flex items-center justify-center text-[9px] font-medium uppercase text-gray-400" x-text="d"></span>
                                                </template>
                                            </div>
                                            <div class="grid grid-cols-7">
                                                <template x-for="(cell, idx) in calendarCells('From')" :key="'fd-' + idx">
                                                    <button type="button" @click.stop="selectDate('From', cell)" class="w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[11px] transition" :class="!cell.current ? 'text-gray-300' : (isSelectedDay('From', cell.day) ? 'bg-[#7C3AED] text-white font-semibold shadow-sm' : 'text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED]')" x-text="cell.day"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="relative" @click.outside="calTo.open = false">
                                        <button type="button" @click.stop="toggleCalendar('To')" class="w-full text-[11px] bg-gray-50 border border-gray-200 rounded-lg pl-2.5 pr-2 py-1.5 font-medium transition flex items-center justify-between" :class="dateTo ? 'text-[#090C17] border-gray-200' : 'text-gray-400 hover:border-[#7C3AED] hover:text-[#7C3AED]'">
                                            <span x-text="dateTo ? formatFilterDate(dateTo) : 'Hasta'"></span>
                                            <x-lucide-calendar-days class="w-4 h-4 shrink-0" x-bind:class="calTo.open || dateTo ? 'text-[#7C3AED]' : ''"/>
                                        </button>
                                        <div x-show="calTo.open" x-cloak x-transition class="absolute left-0 top-full mt-1.5 z-50 w-[264px] rounded-2xl border border-gray-200 bg-white shadow-[0_8px_24px_rgba(0,0,0,0.10)] p-3">
                                            <div class="flex items-center justify-between mb-2">
                                                <button type="button" @click.stop="changeMonth('To', -1)" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <x-lucide-chevron-left class="w-4 h-4"/>
                                                </button>
                                                <span class="text-xs font-semibold text-[#090C17]" x-text="monthNames[calTo.month] + ' ' + calTo.year"></span>
                                                <button type="button" @click.stop="changeMonth('To', 1)" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <x-lucide-chevron-right class="w-4 h-4"/>
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-7 mb-1">
                                                <template x-for="d in dayNames" :key="'th-' + d">
                                                    <span class="h-6 flex items-center justify-center text-[9px] font-medium uppercase text-gray-400" x-text="d"></span>
                                                </template>
                                            </div>
                                            <div class="grid grid-cols-7">
                                                <template x-for="(cell, idx) in calendarCells('To')" :key="'td-' + idx">
                                                    <button type="button" @click.stop="selectDate('To', cell)" class="w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[11px] transition" :class="!cell.current ? 'text-gray-300' : (isSelectedDay('To', cell.day) ? 'bg-[#7C3AED] text-white font-semibold shadow-sm' : 'text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED]')" x-text="cell.day"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 px-4">
                                <button type="button" @click="clearFilters()" class="flex-1 text-[11px] rounded-lg px-3 py-1.5 font-medium border border-[#E5E7EB] bg-white text-gray-500 hover:bg-gray-50 transition text-center">
                                    Limpiar
                                </button>
                                <button type="button" @click="applyFilters()" class="flex-1 text-[11px] rounded-lg px-3 py-2 font-semibold border border-[#1F2937] bg-[#1F2937] text-white hover:bg-[#374151] transition">
                                    Aplicar filtros
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="button" @click="exportOrders()" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] transition flex items-center gap-1.5">
                        <x-lucide-download class="w-4 h-4"/>
                        Exportar
                    </button>

                    <button type="button" @click="$dispatch('open-new-order-modal')" class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition inline-flex items-center gap-1.5">
                        <x-lucide-circle-plus class="w-4 h-4"/>
                        Nuevo pedido
                    </button>
                </div>
            </div>
        </div>

        <div id="orders-table-container" class="flex-1 flex flex-col">
            @include('orders._table')
        </div>
    </div>

    @include('modals.new-order-modal')
    @include('modals.det-order-modal')
    @include('modals.reg-shipments-modal')
    @include('modals.det-shipments-modal')
</x-app-layout>
