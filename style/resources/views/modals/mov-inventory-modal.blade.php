<div x-data="{
    open: false,
    loading: false,
    data: null,
    genderLabels: {
        WOMAN: 'Mujer',
        MAN: 'Hombre',
        KIDS: 'Niños',
        UNISEX: 'Unisex',
    },
    currentPage: 1,
    lastPage: 1,
    dateFrom: null,
    dateTo: null,
    calFrom: { open: false, year: new Date().getFullYear(), month: new Date().getMonth() },
    calTo: { open: false, year: new Date().getFullYear(), month: new Date().getMonth() },
    monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
    dayNames: ['L', 'M', 'X', 'J', 'V', 'S', 'D'],
    toggleCalendar(key) {
        const cal = this['cal' + key];
        const other = 'cal' + (key === 'From' ? 'To' : 'From');
        this[other].open = false;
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
    loadPage(page) {
        if (page < 1 || page > this.lastPage || page === this.currentPage) return;
        this.currentPage = page;
        this.loading = true;

        fetch(`/admin/inventory-movements/product/${this.data.product.id}?page=${page}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        })
        .then(async response => {
            const text = await response.text();
            if (!response.ok) throw new Error('Error al cargar movimientos.');
            return JSON.parse(text);
        })
        .then(data => {
            this.data.movements = data.movements;
            this.currentPage = data.pagination.current_page;
            this.lastPage = data.pagination.last_page;
        })
        .catch(error => {
            console.error(error);
            showToast(error.message || 'Error al cargar movimientos.', 'error');
        })
        .finally(() => {
            this.loading = false;
        });
    },
    exportMovements() {
        if (!this.data || !this.data.product || !this.data.product.id) return;

        const params = new URLSearchParams();
        if (this.dateFrom) params.append('from', this.formatFilterDate(this.dateFrom));
        if (this.dateTo) params.append('to', this.formatFilterDate(this.dateTo));

        const qs = params.toString();
        const url = '/admin/inventory-movements/export/' + this.data.product.id + (qs ? '?' + qs : '');

        // Descarga usando fetch → blob → enlace temporal.
        // Se registra un listener en beforeunload para restaurar el overflow
        // por si la descarga provoca una navegación inesperada.
        const restoreOverflow = () => { document.body.style.overflow = ''; };
        window.addEventListener('beforeunload', restoreOverflow);

        fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
        .then(async response => {
            if (!response.ok) {
                const text = await response.text().catch(() => '');
                throw new Error(text || 'No se pudo generar la exportación.');
            }
            const disposition = response.headers.get('Content-Disposition') || '';
            let filename = 'movimientos.csv';
            const marker = 'filename=';
            const pos = disposition.indexOf(marker);
            if (pos !== -1) {
                let raw = disposition.slice(pos + marker.length).split(';')[0].trim();
                const dq = String.fromCharCode(34);
                const sq = String.fromCharCode(39);
                if (raw.charAt(0) === dq || raw.charAt(0) === sq) raw = raw.slice(1);
                if (raw.charAt(raw.length - 1) === dq || raw.charAt(raw.length - 1) === sq) raw = raw.slice(0, -1);
                if (raw) filename = raw;
            }
            const blob = await response.blob();
            const blobUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = blobUrl;
            a.download = filename;
            // Detener propagación para que el SPA navigation no intercepte el click
            a.addEventListener('click', (e) => e.stopPropagation());
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(blobUrl), 3000);
        })
        .catch(error => {
            console.error('Error al exportar:', error);
        })
        .finally(() => {
            // Restaurar overflow siempre, sin importar el resultado
            restoreOverflow();
            window.removeEventListener('beforeunload', restoreOverflow);
        });
    },
    openModal(product) {
        if (!product || !product.id) {
            this.closeModal();
            return;
        }

        // Reinicia el filtro de fechas en cada consulta
        this.dateFrom = null;
        this.dateTo = null;
        this.calFrom = { open: false, year: new Date().getFullYear(), month: new Date().getMonth() };
        this.calTo = { open: false, year: new Date().getFullYear(), month: new Date().getMonth() };

        this.data = null;
        this.loading = true;
        this.currentPage = 1;
        this.lastPage = 1;
        document.body.style.overflow = 'hidden';

        fetch(`/admin/inventory-movements/product/${product.id}?page=1`, {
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
                let message = 'No se pudieron cargar los movimientos del producto.';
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
            this.data = data;
            if (data.pagination) {
                this.currentPage = data.pagination.current_page;
                this.lastPage = data.pagination.last_page;
            }
            this.open = true;
        })
        .catch(error => {
            console.error(error);
            showToast(error.message || 'Error al cargar los movimientos.', 'error');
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
}" @open-mov-inventory-modal.window="openModal($event.detail)" x-effect="document.body.style.overflow = open ? 'hidden' : ''">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-[9999]" @click="closeModal()"></div>
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-4" @click.self="closeModal()"
        @keydown.escape.window="closeModal()">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] w-full max-w-3xl h-[90vh] flex flex-col overflow-hidden shadow-lg">
            <div class="px-6 py-4 border-b border-[#F3F4F6] bg-gray-50 flex items-center justify-between shrink-0">
                <h2 class="text-sm font-semibold text-gray-900">Movimientos del Producto</h2>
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
                <div x-show="loading && !data" class="flex items-center justify-center py-16">
                    <svg class="animate-spin w-6 h-6 text-[#7C3AED]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>

                <template x-if="data">
                    <div class="space-y-6">
                        <div class="grid grid-cols-[100px_1fr] gap-4">
                            <div class="row-span-3 w-[100px] h-[100px] border border-dashed border-[#DDD6FE] rounded-xl bg-[#F5F3FF] flex items-center justify-center overflow-hidden">
                                <template x-if="data.product.primary_image">
                                    <img :src="data.product.primary_image" class="w-full h-full object-cover rounded-xl">
                                </template>
                                <template x-if="!data.product.primary_image">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-400 mb-2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        <p class="text-[11px] text-gray-500 font-medium">Sin imagen</p>
                                    </div>
                                </template>
                            </div>

                            <div class="flex items-center gap-3">
                                <h3 class="text-base font-semibold text-[#090C17]" x-text="data.product.name"></h3>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                                    :class="data.product.status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'"
                                    x-text="data.product.status === 'ACTIVE' ? 'Activo' : 'Inactivo'">
                                </span>
                            </div>

                            <div class="flex items-center gap-6">
                                <div class="text-xs text-[#374151]">
                                    <span class="text-xs font-medium text-gray-700">SKU:</span> <span x-text="data.product.sku || '-'" class="text-[#374151]"></span>
                                </div>
                                <div class="text-xs text-[#374151]">
                                    <span class="text-xs font-medium text-gray-700">Categoría:</span> <span x-text="data.product.category || '-'" class="text-[#374151]"></span>
                                </div>
                                <div class="text-xs text-[#374151]">
                                    <span class="text-xs font-medium text-gray-700">Colección:</span> <span x-text="data.product.collection || 'Sin Colección'" class="text-[#374151]"></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-6">
                                <div class="text-xs text-[#374151]">
                                    <span class="text-xs font-medium text-gray-700">Color:</span> <span x-text="data.product.color || '-'" class="text-[#374151]"></span>
                                </div>
                                <div class="text-xs text-[#374151]">
                                    <span class="text-xs font-medium text-gray-700">Género:</span> <span x-text="genderLabels[data.product.gender] || data.product.gender || '-'" class="text-[#374151]"></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-medium text-gray-700">Disponibilidad:</span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                        :class="{
                                            'bg-emerald-50 text-emerald-700': data.product.availability === 'En stock',
                                            'bg-amber-50 text-amber-700': data.product.availability === 'Stock bajo',
                                            'bg-red-50 text-red-700': data.product.availability === 'Agotado'
                                        }"
                                        x-text="data.product.availability">
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-gray-700">Información Adicional</label>
                            <div class="grid grid-cols-4 gap-3">
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] p-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Stock Total</label>
                                    <p class="text-sm font-semibold text-[#090C17]" x-text="data.stock_total || 0"></p>
                                </div>
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] p-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Tallas Disponibles</label>
                                    <p class="text-sm font-semibold text-[#090C17]" x-text="data.total_sizes || 0"></p>
                                </div>
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] p-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Movimientos Totales</label>
                                    <p class="text-sm font-semibold text-[#090C17]" x-text="data.total_movements || 0"></p>
                                </div>
                                <div class="rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] p-2">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Último Movimiento</label>
                                    <p class="text-sm font-semibold text-[#090C17]" x-text="data.last_movement ? new Date(data.last_movement).toLocaleString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }) : '-'"></p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-medium text-gray-700">Resumen de Movimientos</label>
                                <div class="flex items-center gap-2">
                                    <div class="relative" @click.outside="calFrom.open = false">
                                        <button type="button" @click="toggleCalendar('From')"
                                            class="text-[11px] bg-white border border-gray-200 rounded-lg pl-2.5 pr-2 py-1.5 font-medium transition flex items-center gap-1.5"
                                            :class="dateFrom ? 'text-[#090C17] border-gray-200' : 'text-gray-400 hover:border-[#7C3AED] hover:text-[#7C3AED]'">
                                            <span x-text="dateFrom ? formatFilterDate(dateFrom) : 'Desde'"></span>
                                            <x-lucide-calendar-days class="w-4 h-4 shrink-0" x-bind:class="calFrom.open || dateFrom ? 'text-[#7C3AED]' : ''"/>
                                        </button>
                                        <div x-show="calFrom.open" x-cloak x-transition.opacity.duration.150ms
                                            class="absolute right-0 top-full mt-1.5 z-30 w-[264px] rounded-2xl border border-gray-200 bg-white shadow-[0_8px_24px_rgba(0,0,0,0.10)] p-3">
                                            <div class="flex items-center justify-between mb-2">
                                                <button type="button" @click="changeMonth('From', -1)" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                                                </button>
                                                <span class="text-xs font-semibold text-[#090C17]" x-text="monthNames[calFrom.month] + ' ' + calFrom.year"></span>
                                                <button type="button" @click="changeMonth('From', 1)" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-7 mb-1">
                                                <template x-for="d in dayNames" :key="'from-h-' + d">
                                                    <span class="h-6 flex items-center justify-center text-[9px] font-medium uppercase text-gray-400" x-text="d"></span>
                                                </template>
                                            </div>
                                            <div class="grid grid-cols-7">
                                                <template x-for="(cell, idx) in calendarCells('From')" :key="'from-d-' + idx">
                                                    <button type="button" @click="selectDate('From', cell)"
                                                        class="w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[11px] transition"
                                                        :class="!cell.current ? 'text-gray-300' : (isSelectedDay('From', cell.day) ? 'bg-[#7C3AED] text-white font-semibold shadow-sm' : 'text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED]')"
                                                        x-text="cell.day"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="relative" @click.outside="calTo.open = false">
                                        <button type="button" @click="toggleCalendar('To')"
                                            class="text-[11px] bg-white border border-gray-200 rounded-lg pl-2.5 pr-2 py-1.5 font-medium transition flex items-center gap-1.5"
                                            :class="dateTo ? 'text-[#090C17] border-gray-200' : 'text-gray-400 hover:border-[#7C3AED] hover:text-[#7C3AED]'">
                                            <span x-text="dateTo ? formatFilterDate(dateTo) : 'Hasta'"></span>
                                            <x-lucide-calendar-days class="w-4 h-4 shrink-0" x-bind:class="calTo.open || dateTo ? 'text-[#7C3AED]' : ''"/>
                                        </button>
                                        <div x-show="calTo.open" x-cloak x-transition.opacity.duration.150ms
                                            class="absolute right-0 top-full mt-1.5 z-30 w-[264px] rounded-2xl border border-gray-200 bg-white shadow-[0_8px_24px_rgba(0,0,0,0.10)] p-3">
                                            <div class="flex items-center justify-between mb-2">
                                                <button type="button" @click="changeMonth('To', -1)" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                                                </button>
                                                <span class="text-xs font-semibold text-[#090C17]" x-text="monthNames[calTo.month] + ' ' + calTo.year"></span>
                                                <button type="button" @click="changeMonth('To', 1)" class="p-1 rounded-lg text-gray-400 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-7 mb-1">
                                                <template x-for="d in dayNames" :key="'to-h-' + d">
                                                    <span class="h-6 flex items-center justify-center text-[9px] font-medium uppercase text-gray-400" x-text="d"></span>
                                                </template>
                                            </div>
                                            <div class="grid grid-cols-7">
                                                <template x-for="(cell, idx) in calendarCells('To')" :key="'to-d-' + idx">
                                                    <button type="button" @click="selectDate('To', cell)"
                                                        class="w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[11px] transition"
                                                        :class="!cell.current ? 'text-gray-300' : (isSelectedDay('To', cell.day) ? 'bg-[#7C3AED] text-white font-semibold shadow-sm' : 'text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED]')"
                                                        x-text="cell.day"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" @click="exportMovements()" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] flex items-center gap-1.5">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="7 10 12 15 17 10"/>
                                            <line x1="12" y1="15" x2="12" y2="3"/>
                                        </svg>
                                        Exportar
                                    </button>
                                </div>
                            </div>
                            <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm overflow-hidden">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Talla</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Tipo</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Motivo</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Cantidad</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Stock</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs border-r border-[#F3F4F6] whitespace-nowrap">Usuario</th>
                                            <th class="pb-3 pt-4 px-3 font-semibold text-xs whitespace-nowrap">Fecha</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="movement in data.movements" :key="movement.id">
                                            <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] whitespace-nowrap" x-text="movement.size_name"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB]">
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap"
                                                        :class="movement.tipo === 'Entrada' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'">
                                                        <svg x-show="movement.tipo === 'Entrada'" class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <circle cx="12" cy="12" r="10"/>
                                                            <path d="m16 12-4-4-4 4"/>
                                                            <path d="M12 16V8"/>
                                                        </svg>
                                                        <svg x-show="movement.tipo === 'Salida'" class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <circle cx="12" cy="12" r="10"/>
                                                            <path d="M12 8v8"/>
                                                            <path d="m16 12-4 4-4-4"/>
                                                        </svg>
                                                        <span x-text="movement.tipo"></span>
                                                    </span>
                                                </td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] whitespace-nowrap" x-text="movement.motivo"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs font-semibold whitespace-nowrap"
                                                    :class="movement.cantidad.startsWith('+') ? 'text-emerald-600' : 'text-red-600'"
                                                    x-text="movement.cantidad"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] whitespace-nowrap" x-text="movement.current_stock"></td>
                                                <td class="py-3 px-3 border-r border-[#F9FAFB] text-xs text-[#374151] max-w-[120px] truncate whitespace-nowrap" x-text="movement.user" :title="movement.user"></td>
                                                <td class="py-3 px-3 text-xs text-[#374151] whitespace-nowrap" x-text="new Date(movement.created_at).toLocaleString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true })"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="!data.movements || data.movements.length === 0">
                                            <td colspan="7" class="px-4 py-6 text-center text-[11px] text-gray-400">Sin movimientos registrados</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <template x-if="lastPage > 1">
                                    <div class="flex items-center justify-between px-4 py-3 border-t border-gray-100">
                                        <span class="text-[11px] text-gray-400">
                                            Página <span x-text="currentPage"></span> de <span x-text="lastPage"></span>
                                            (<span x-text="data.pagination?.total || 0"></span> movimientos)
                                        </span>
                                        <nav role="navigation" aria-label="Paginación de movimientos" class="flex items-center gap-1">
                                            {{-- Anterior --}}
                                            <button type="button" @click="loadPage(currentPage - 1)"
                                                :disabled="currentPage <= 1"
                                                class="w-7 h-7 rounded-lg border border-gray-200 bg-white flex items-center justify-center transition"
                                                :class="currentPage <= 1 ? 'text-gray-300 cursor-not-allowed' : 'text-gray-500 hover:bg-gray-50'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                                            </button>

                                            {{-- Páginas --}}
                                            <template x-for="p in Array.from({length: lastPage}, (_, i) => i + 1)" :key="'page-'+p">
                                                <button type="button" @click="loadPage(p)"
                                                    class="w-7 h-7 rounded-lg flex items-center justify-center text-xs transition"
                                                    :class="p === currentPage ? 'bg-purple-100 text-purple-600 font-semibold' : 'border border-[#E5E7EB] bg-white text-gray-500 hover:bg-[#F3F4F6]'"
                                                    x-text="p"></button>
                                            </template>

                                            {{-- Siguiente --}}
                                            <button type="button" @click="loadPage(currentPage + 1)"
                                                :disabled="currentPage >= lastPage"
                                                class="w-7 h-7 rounded-lg border border-gray-200 bg-white flex items-center justify-center transition"
                                                :class="currentPage >= lastPage ? 'text-gray-300 cursor-not-allowed' : 'text-gray-500 hover:bg-gray-50'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                            </button>
                                        </nav>
                                    </div>
                                </template>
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
