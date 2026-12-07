<x-app-layout>
    <div class="w-full min-h-full flex flex-col gap-4" x-data="{
        search: '{{ request('search') }}',
        statusSelected: '{{ request('status', 'Todos') }}',
        paymentMethodSelected: '{{ request('payment_method', 'Todos') }}',
        filterOpen: false,
        statusOpen: false,
        paymentOpen: false,
        loading: false,
        searchRequestId: 0,

        buildFilterUrl() {
            const params = new URLSearchParams();
            if (this.search && this.search.trim()) params.set('search', this.search.trim());
            if (this.statusSelected && this.statusSelected !== 'Todos') params.set('status', this.statusSelected);
            if (this.paymentMethodSelected && this.paymentMethodSelected !== 'Todos') params.set('payment_method', this.paymentMethodSelected);
            return '{{ route('admin.payments.index') }}' + (params.toString() ? '?' + params.toString() : '');
        },

        fetchPayments(url) {
            if (!url) url = this.buildFilterUrl();
            const requestId = ++this.searchRequestId;
            this.loading = true;
            const container = document.getElementById('payments-table-container');

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            })
                .then(response => response.text())
                .then(html => {
                    if (requestId !== this.searchRequestId) return;
                    if (container) {
                        container.innerHTML = html;
                        if (window.initAdminTree) window.initAdminTree(container);
                    }
                    history.pushState({}, '', url);
                    this.bindPagination();
                })
                .finally(() => {
                    if (requestId !== this.searchRequestId) return;
                    this.loading = false;
                });
        },

        bindPagination() {
            document.querySelectorAll('#payments-table-container [data-pagination-link]').forEach(link => {
                link.addEventListener('click', (event) => {
                    event.preventDefault();
                    this.fetchPayments(link.href);
                });
            });
        },

        applyFilters() {
            this.fetchPayments(this.buildFilterUrl());
        },

        clearFilters() {
            this.search = '';
            this.statusSelected = 'Todos';
            this.paymentMethodSelected = 'Todos';
            this.fetchPayments('{{ route('admin.payments.index') }}');
        },
        exportPayments() {
            const params = new URLSearchParams();
            if (this.search.trim()) params.set('search', this.search.trim());
            if (this.statusSelected !== 'Todos') params.set('status', this.statusSelected);
            if (this.paymentMethodSelected !== 'Todos') params.set('payment_method', this.paymentMethodSelected);
            const url = '{{ route('admin.payments.export') }}' + (params.toString() ? '?' + params.toString() : '');
            fetch(url).then(r => {
                if (!r.ok) throw new Error('Error al exportar');
                return r.blob();
            }).then(blob => {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'pagos_' + new Date().toISOString().slice(0,10) + '.csv';
                a.click();
                URL.revokeObjectURL(a.href);
            }).catch(e => showToast(e.message, 'error'));
        },
        printReceipt(paymentId) {
            const url = '{{ route('admin.payments.receipt', ':id') }}'.replace(':id', paymentId);
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(r => {
                if (!r.ok) throw new Error('Error al generar comprobante');
                return r.blob();
            }).then(blob => {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'comprobante_' + paymentId + '.pdf';
                a.click();
                URL.revokeObjectURL(a.href);
            }).catch(e => showToast(e.message, 'error'));
        },
        async confirmPayment(paymentId) {
            if (typeof showConfirm === 'function') {
                const ok = await showConfirm({
                    title: '¿Confirmar este pago?',
                    message: 'El pago se marcará como Pagado.',
                    acceptLabel: 'Confirmar',
                    cancelLabel: 'Cancelar',
                });
                if (!ok) return;
            }
            const url = '{{ route('admin.payments.confirm', ':id') }}'.replace(':id', paymentId);
            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(async r => {
                const data = await r.json().catch(() => ({}));
                if (!r.ok) throw new Error(data.message || 'No se pudo confirmar el pago.');
                if (typeof showToast === 'function') showToast(data.message || 'Pago confirmado', 'success');
                this.fetchPayments();
            }).catch(e => {
                if (typeof showToast === 'function') showToast(e.message || 'Error al confirmar el pago', 'error');
            }).finally(() => {
                if (typeof hideConfirm === 'function') hideConfirm();
            });
        },
        async syncMercadoPago(paymentId) {
            if (typeof showConfirm === 'function') {
                const ok = await showConfirm({
                    title: '¿Sincronizar con Mercado Pago?',
                    message: 'Se consultará Mercado Pago y se actualizará el estado del pago.',
                    acceptLabel: 'Sincronizar',
                    cancelLabel: 'Cancelar',
                });
                if (!ok) return;
            }
            const url = '{{ route('admin.payments.sync', ':id') }}'.replace(':id', paymentId);
            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(async r => {
                const data = await r.json().catch(() => ({}));
                if (!r.ok) throw new Error(data.message || 'No se pudo sincronizar el pago.');
                if (typeof showToast === 'function') showToast(data.message || 'Pago sincronizado', 'success');
                this.fetchPayments();
            }).catch(e => {
                if (typeof showToast === 'function') showToast(e.message || 'Error al sincronizar el pago', 'error');
            }).finally(() => {
                if (typeof hideConfirm === 'function') hideConfirm();
            });
        },
        openPaymentFromUrl() {
            const params = new URLSearchParams(window.location.search);
            const id = params.get('open_payment');
            if (!id) return;
            const paymentId = parseInt(id, 10);
            setTimeout(() => {
                window.dispatchEvent(new CustomEvent('open-det-payment-modal', { detail: { id: paymentId } }));
            }, 300);
            params.delete('open_payment');
            const query = params.toString();
            window.history.replaceState({}, '', window.location.pathname + (query ? '?' + query : ''));
        }
    }" x-init="bindPagination(); openPaymentFromUrl()" @payments-updated.window="fetchPayments()">
        <div>
            <h1 class="text-2xl font-semibold text-[#111827]">Gestión de Pagos</h1>
            <p class="mt-1 text-sm text-[#6B7280]">Consulta y gestiona todos los pagos registrados en el sistema</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
            <div class="flex items-center justify-between gap-3 p-4 border-b border-gray-100">
                <div class="w-1/3">
                    <div class="relative">
                        <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"/>
                        <input type="text" x-model="search" @input="clearTimeout(window.paymentsSearchTimer); window.paymentsSearchTimer = setTimeout(() => fetchPayments(), 350)" placeholder="Buscar transacción..." class="w-full text-xs rounded-lg pl-9 pr-3 py-1.5 border border-gray-200 bg-gray-50 text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="relative" @click.outside="filterOpen = false; statusOpen = false; paymentOpen = false">
                        <button type="button" @click.stop="filterOpen = !filterOpen; statusOpen = false; paymentOpen = false" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] flex items-center gap-1.5 transition">
                            <x-lucide-filter class="w-4 h-4"/>
                            Filtrar
                        </button>

                        <div x-show="filterOpen" x-cloak x-transition class="absolute right-0 top-full mt-1 w-64 bg-white rounded-xl border border-gray-200 shadow-lg py-4 z-40">
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Estado</p>
                                <div class="relative" @click.outside="statusOpen = false">
                                    <button type="button" @click.stop="paymentOpen = false; statusOpen = !statusOpen" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="statusSelected"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="statusOpen" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-[60]">
                                        <template x-for="opt in ['Todos','Pendiente','Pagado','Rechazado','Reembolsado']" :key="opt">
                                            <button type="button" @click.stop="statusSelected = opt; statusOpen = false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="statusSelected === opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Método de pago</p>
                                <div class="relative" @click.outside="paymentOpen = false">
                                    <button type="button" @click.stop="statusOpen = false; paymentOpen = !paymentOpen" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="paymentMethodSelected"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="paymentOpen" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-[60]">
                                        <template x-for="opt in ['Todos','Yape','Plin','Tarjeta','Transferencia','Efectivo']" :key="opt">
                                            <button type="button" @click.stop="paymentMethodSelected = opt; paymentOpen = false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="paymentMethodSelected === opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 px-4">
                                <button type="button" @click="clearFilters(); filterOpen = false" class="flex-1 text-[11px] rounded-lg px-3 py-1.5 font-medium border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F3F4F6] transition text-center">
                                    Limpiar
                                </button>
                                <button type="button" @click="applyFilters(); filterOpen = false" class="flex-1 text-[11px] rounded-lg px-3 py-1.5 font-semibold bg-[#1F2937] text-white border border-[#1F2937] hover:bg-[#374151] transition">
                                    Aplicar filtros
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="button" @click="exportPayments()" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] flex items-center gap-1.5 transition">
                        <x-lucide-download class="w-4 h-4"/>
                        Exportar
                    </button>
                </div>
            </div>
        </div>

        <div id="payments-table-container" class="flex-1 flex flex-col">
            @include('payments._table')
        </div>

        @include('modals.det-payments-modal')

        <div x-show="loading" x-transition.opacity class="fixed inset-0 bg-white/60 flex items-center justify-center z-[10001] pointer-events-none" style="display: none;">
            <div class="bg-white rounded-xl shadow-lg border border-gray-200 px-6 py-4 flex items-center gap-3">
                <div class="w-5 h-5 border-2 border-[#7C3AED] border-t-transparent rounded-full animate-spin"></div>
                <span class="text-sm text-gray-600">Cargando...</span>
            </div>
        </div>
    </div>
</x-app-layout>

