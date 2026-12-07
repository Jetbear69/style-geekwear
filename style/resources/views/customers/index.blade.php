<x-app-layout>

<div class="w-full min-h-full flex flex-col gap-4" x-data="{
    filtersOpen: false,
    estadoOpen: false,
    estadoSelected: '{{ request('status', 'Todos') }}',
    search: '{{ request('search') }}',
    searchRequestId: 0,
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
        this.estadoOpen = false;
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
    buildFilterUrl() {
        const params = new URLSearchParams();
        if (this.search && this.search.trim()) params.set('search', this.search.trim());
        if (this.estadoSelected !== 'Todos') params.set('status', this.estadoSelected);
        if (this.dateFrom) params.set('date_from', this.formatFilterDate(this.dateFrom));
        if (this.dateTo) params.set('date_to', this.formatFilterDate(this.dateTo));
        return '{{ route('admin.customers.index') }}' + (params.toString() ? '?' + params.toString() : '');
    },
    loading: false,
    fetchCustomers(url) {
        if (!url) url = this.buildFilterUrl();
        const requestId = ++this.searchRequestId;
        this.loading = true;
        const container = document.getElementById('customers-table-container');
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } })
            .then(r => r.text())
            .then(html => {
                if (requestId !== this.searchRequestId) return;
                if (container) {
                    container.innerHTML = html;
                    if (window.initAdminTree) window.initAdminTree(container);
                }
                history.pushState({}, '', url);
            })
            .finally(() => {
                if (requestId !== this.searchRequestId) return;
                this.loading = false;
                this.filtersOpen = false;
                this.estadoOpen = false;
                this.calFrom.open = false;
                this.calTo.open = false;
            });
    },
    exportCustomers() {
        const params = new URLSearchParams();
        if (this.search && this.search.trim()) params.set('search', this.search.trim());
        if (this.estadoSelected !== 'Todos') params.set('status', this.estadoSelected);
        if (this.dateFrom) params.set('date_from', this.formatFilterDate(this.dateFrom));
        if (this.dateTo) params.set('date_to', this.formatFilterDate(this.dateTo));
        const url = '{{ route('admin.customers.export') }}' + (params.toString() ? '?' + params.toString() : '');
        fetch(url).then(r => {
            if (!r.ok) throw new Error('Error al exportar');
            return r.blob();
        }).then(blob => {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'clientes_' + new Date().toISOString().slice(0,10) + '.csv';
            a.click();
            URL.revokeObjectURL(a.href);
        }).catch(e => showToast(e.message, 'error'));
    }
}">

    {{-- ENCABEZADO --}}
    <div>
        <h1 class="text-2xl font-semibold text-[#111827]">Gestión de Clientes</h1>
        <p class="mt-1 text-sm text-[#6B7280]">Administra la base de clientes de Style Geek Wear</p>
    </div>

    {{-- BARRA DE BÚSQUEDA, FILTROS Y BOTONES --}}
    <div id="customer-filter-form">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-sm">
            <div class="flex items-center justify-between gap-3 p-4 border-b border-[#F3F4F6]">
                <div class="w-1/3">
                    <div class="relative">
                        <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#9CA3AF]" />
                        <input type="text" x-model="search" placeholder="Buscar por nombre, DNI o teléfono..."
                            @input="clearTimeout(window.customersSearchTimer); window.customersSearchTimer = setTimeout(() => fetchCustomers(), 350)"
                            class="w-full text-xs rounded-lg pl-9 pr-3 py-1.5 border border-gray-200 bg-gray-50 text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    {{-- FILTROS --}}
                    <div class="relative" @click.outside="filtersOpen = false; estadoOpen = false; calFrom.open = false; calTo.open = false;">
                        <button type="button" @click.stop="filtersOpen = !filtersOpen" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] transition flex items-center gap-1.5">
                            <x-lucide-filter class="w-4 h-4" />
                            Filtrar
                        </button>
                        <div x-show="filtersOpen" x-cloak x-transition
                            class="absolute right-0 top-full mt-1 w-64 bg-white rounded-xl border border-[#E5E7EB] shadow-lg py-4 z-40">
                            {{-- Estado --}}
                            <div class="border-b border-[#F3F4F6] pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-[#6B7280] mb-2">Estado</p>
                                <div class="relative" @click.outside="estadoOpen = false">
                                    <button type="button" @click.stop="calFrom.open = false; calTo.open = false; estadoOpen = !estadoOpen" class="w-full flex items-center justify-between text-xs rounded-lg border border-[#E5E7EB] bg-white text-[#374151] px-3 py-2 focus:outline-none focus:border-[#7C3AED] focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="estadoSelected"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-[#9CA3AF]" />
                                    </button>
                                    <div x-show="estadoOpen" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-[#E5E7EB] shadow-lg py-1 z-[60]">
                                        <template x-for="opt in ['Todos','Activo','Inactivo']" :key="opt">
                                            <button type="button" @click.stop="estadoSelected = opt; estadoOpen = false" class="w-full text-left px-3 py-2 text-xs text-[#374151] hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="estadoSelected === opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                    <select name="status" class="hidden" x-model="estadoSelected">
                                        <option value="Todos">Todos</option>
                                        <option value="Activo">Activo</option>
                                        <option value="Inactivo">Inactivo</option>
                                    </select>
                                </div>
                            </div>
                            {{-- Fecha de registro --}}
                            <div class="pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-[#6B7280] mb-2">Fecha de registro</p>
                                <div class="space-y-2">
                                    {{-- Desde --}}
                                    <div class="relative" @click.outside="calFrom.open = false">
                                        <button type="button" @click.stop="toggleCalendar('From')"
                                            class="w-full text-[11px] bg-white border border-[#E5E7EB] rounded-lg pl-2.5 pr-2 py-2 font-medium transition flex items-center justify-between"
                                            :class="dateFrom ? 'text-[#111827] border-[#E5E7EB]' : 'text-[#9CA3AF] hover:border-[#7C3AED] hover:text-[#7C3AED]'">
                                            <span x-text="dateFrom ? formatFilterDate(dateFrom) : 'Desde'"></span>
                                            <x-lucide-calendar-days class="w-4 h-4 shrink-0" x-bind:class="calFrom.open || dateFrom ? 'text-[#7C3AED]' : ''"/>
                                        </button>
                                        <div x-show="calFrom.open" x-cloak x-transition
                                            class="absolute left-0 top-full mt-1.5 z-50 w-[264px] rounded-2xl border border-[#E5E7EB] bg-white shadow-[0_8px_24px_rgba(0,0,0,0.10)] p-3">
                                            <div class="flex items-center justify-between mb-2">
                                                <button type="button" @click.stop="changeMonth('From', -1)" class="p-1 rounded-lg text-[#9CA3AF] hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <x-lucide-chevron-left class="w-4 h-4" />
                                                </button>
                                                <span class="text-xs font-semibold text-[#111827]" x-text="monthNames[calFrom.month] + ' ' + calFrom.year"></span>
                                                <button type="button" @click.stop="changeMonth('From', 1)" class="p-1 rounded-lg text-[#9CA3AF] hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <x-lucide-chevron-right class="w-4 h-4" />
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-7 mb-1">
                                                <template x-for="d in dayNames" :key="'fh-' + d">
                                                    <span class="h-6 flex items-center justify-center text-[9px] font-medium uppercase text-[#9CA3AF]" x-text="d"></span>
                                                </template>
                                            </div>
                                            <div class="grid grid-cols-7">
                                                <template x-for="(cell, idx) in calendarCells('From')" :key="'fd-' + idx">
                                                    <button type="button" @click.stop="selectDate('From', cell)"
                                                        class="w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[11px] transition"
                                                        :class="!cell.current ? 'text-gray-300' : (isSelectedDay('From', cell.day) ? 'bg-[#7C3AED] text-white font-semibold shadow-sm' : 'text-[#374151] hover:bg-[#F5F3FF] hover:text-[#7C3AED]')"
                                                        x-text="cell.day"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    {{-- Hasta --}}
                                    <div class="relative" @click.outside="calTo.open = false">
                                        <button type="button" @click.stop="toggleCalendar('To')"
                                            class="w-full text-[11px] bg-white border border-[#E5E7EB] rounded-lg pl-2.5 pr-2 py-2 font-medium transition flex items-center justify-between"
                                            :class="dateTo ? 'text-[#111827] border-[#E5E7EB]' : 'text-[#9CA3AF] hover:border-[#7C3AED] hover:text-[#7C3AED]'">
                                            <span x-text="dateTo ? formatFilterDate(dateTo) : 'Hasta'"></span>
                                            <x-lucide-calendar-days class="w-4 h-4 shrink-0" x-bind:class="calTo.open || dateTo ? 'text-[#7C3AED]' : ''"/>
                                        </button>
                                        <div x-show="calTo.open" x-cloak x-transition
                                            class="absolute left-0 top-full mt-1.5 z-50 w-[264px] rounded-2xl border border-[#E5E7EB] bg-white shadow-[0_8px_24px_rgba(0,0,0,0.10)] p-3">
                                            <div class="flex items-center justify-between mb-2">
                                                <button type="button" @click.stop="changeMonth('To', -1)" class="p-1 rounded-lg text-[#9CA3AF] hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <x-lucide-chevron-left class="w-4 h-4" />
                                                </button>
                                                <span class="text-xs font-semibold text-[#111827]" x-text="monthNames[calTo.month] + ' ' + calTo.year"></span>
                                                <button type="button" @click.stop="changeMonth('To', 1)" class="p-1 rounded-lg text-[#9CA3AF] hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition">
                                                    <x-lucide-chevron-right class="w-4 h-4" />
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-7 mb-1">
                                                <template x-for="d in dayNames" :key="'th-' + d">
                                                    <span class="h-6 flex items-center justify-center text-[9px] font-medium uppercase text-[#9CA3AF]" x-text="d"></span>
                                                </template>
                                            </div>
                                            <div class="grid grid-cols-7">
                                                <template x-for="(cell, idx) in calendarCells('To')" :key="'td-' + idx">
                                                    <button type="button" @click.stop="selectDate('To', cell)"
                                                        class="w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[11px] transition"
                                                        :class="!cell.current ? 'text-gray-300' : (isSelectedDay('To', cell.day) ? 'bg-[#7C3AED] text-white font-semibold shadow-sm' : 'text-[#374151] hover:bg-[#F5F3FF] hover:text-[#7C3AED]')"
                                                        x-text="cell.day"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {{-- Botones --}}
                            <div class="flex items-center gap-2 px-4">
                                <button type="button" @click="
                                    estadoSelected = 'Todos';
                                    dateFrom = null;
                                    dateTo = null;
                                    estadoOpen = false;
                                    calFrom.open = false;
                                    calTo.open = false;
                                    filtersOpen = false;
                                    const search = document.querySelector('#customer-filter-form input[name=search]');
                                    if (search) search.value = '';
                                    fetchCustomers();
                                " class="flex-1 text-[11px] rounded-lg px-3 py-2 font-medium border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F9FAFB] transition text-center">
                                    Limpiar
                                </button>
                                <button type="button" @click="fetchCustomers(); filtersOpen = false" class="flex-1 text-[11px] rounded-lg px-3 py-2 font-semibold border border-[#1F2937] bg-[#1F2937] text-white hover:bg-[#374151] transition">
                                    Aplicar filtros
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- EXPORTAR --}}
                    <button @click="exportCustomers()" type="button" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] transition flex items-center gap-1.5">
                        <x-lucide-download class="w-4 h-4" />
                        Exportar
                    </button>

                    {{-- NUEVO CLIENTE --}}
                    <button @click="$dispatch('open-customer-modal')" type="button" class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition flex items-center gap-1.5">
                        <x-lucide-circle-plus class="w-4 h-4" />
                        Nuevo cliente
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- TABLA DE CLIENTES (AJAX) --}}
    <div class="flex-1 flex flex-col">
        {{-- Loading overlay --}}
        <div x-show="loading" x-cloak class="absolute inset-0 bg-white/60 z-10 flex items-center justify-center rounded-2xl transition-opacity">
            <svg class="animate-spin h-5 w-5 text-[#7C3AED]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
        </div>
        <div id="customers-table-container" class="flex-1 flex flex-col" x-init="
            $el.addEventListener('click', e => {
                const link = e.target.closest('.pagination a');
                if (link) { e.preventDefault(); fetchCustomers(link.href); }
            });
        ">
            @include('customers._table')
        </div>
    </div>

    <script>
        window.addEventListener('popstate', () => {
            const el = document.querySelector('[x-data]');
            if (el && el._x_dataStack) {
                el._x_dataStack[0].fetchCustomers(window.location.href);
            }
        });
    </script>

</div>

@include('modals.new-customer-modal')
@include('modals.edit-customer-modal')

</x-app-layout>
