<x-app-layout>

<div class="w-full min-h-full flex flex-col gap-4" x-data="{
    selectAll: false,
    exportOpen: false,
    selectedCount: 0,
    loading: false,
    searchRequestId: 0,
    search: '{{ request('search') }}',

    buildFilterUrl() {
        const params = new URLSearchParams();
        if (this.search && this.search.trim()) params.set('search', this.search.trim());
        return '{{ route('admin.users.index') }}' + (params.toString() ? '?' + params.toString() : '');
    },

    fetchUsers(url) {
        if (!url) url = this.buildFilterUrl();
        const requestId = ++this.searchRequestId;
        this.loading = true;
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.text())
            .then(html => {
                if (requestId !== this.searchRequestId) return;
                const container = document.getElementById('users-table-container');
                container.innerHTML = html;
                if (window.initAdminTree) window.initAdminTree(container);
                this.bindPagination();
                history.pushState({}, '', url);
            })
            .finally(() => {
                if (requestId !== this.searchRequestId) return;
                this.loading = false;
            });
    },

    init() {
        this.updateSelectedCount();
        this.bindPagination();
        window.addEventListener('popstate', () => {
            const url = location.href;
            const params = new URLSearchParams(location.search);
            this.search = params.get('search') || '';
            this.fetchUsers(url);
        });
    },

    toggleAll() {
        this.selectAll = !this.selectAll;
        const checkboxes = document.querySelectorAll('.user-checkbox');
        checkboxes.forEach(cb => cb.checked = this.selectAll);
        this.updateSelectedCount();
    },

    updateSelectedCount() {
        const checkboxes = document.querySelectorAll('.user-checkbox');
        this.selectedCount = Array.from(checkboxes).filter(cb => cb.checked).length;
        this.selectAll = checkboxes.length > 0 && this.selectedCount === checkboxes.length;
    },

    exportAll() {
        const url = '{{ route('admin.users.export') }}?all=1';
        fetch(url).then(r => {
            if (!r.ok) throw new Error('Error al exportar');
            return r.blob();
        }).then(blob => {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'usuarios_' + new Date().toISOString().slice(0,10) + '.csv';
            a.click();
            URL.revokeObjectURL(a.href);
        }).catch(e => showToast(e.message, 'error'));
        this.exportOpen = false;
    },

    exportSelected() {
        const ids = Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);
        if (ids.length === 0) { showToast('Selecciona al menos un usuario', 'error'); return; }
        const url = '{{ route('admin.users.export') }}?ids=' + ids.join(',');
        fetch(url).then(r => {
            if (!r.ok) throw new Error('Error al exportar');
            return r.blob();
        }).then(blob => {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'usuarios_' + new Date().toISOString().slice(0,10) + '.csv';
            a.click();
            URL.revokeObjectURL(a.href);
        }).catch(e => showToast(e.message, 'error'));
        this.exportOpen = false;
    },

    bindPagination() {
        document.querySelectorAll('#users-table-container [data-pagination-link]').forEach(a => {
            a.addEventListener('click', e => {
                e.preventDefault();
                this.fetchUsers(a.href);
            });
        });
    }
}">

    {{-- ENCABEZADO --}}
    <div>
        <h1 class="text-xl font-semibold text-[#090C17]">Gestión de Usuarios</h1>
        <p class="mt-0.5 text-xs text-gray-500">Gestiona a los miembros de tu equipo de trabajo en Style</p>
    </div>

    {{-- BARRA DE BÚSQUEDA Y BOTONES --}}
    <div class="bg-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
        <div class="flex items-center justify-between gap-3 p-4 border-b border-gray-100">
            <div class="w-1/3">
                <div class="relative">
                    <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"/>
                    <input type="text" x-model="search" @input="clearTimeout(window.usersSearchTimer); window.usersSearchTimer = setTimeout(() => fetchUsers(), 350)" placeholder="Buscar por Nombre o teléfono..."
                        class="w-full text-xs rounded-lg pl-9 pr-3 py-1.5 border border-gray-200 bg-gray-50 text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <div class="relative">
                    <button @click="exportOpen = !exportOpen" type="button" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] flex items-center gap-1.5 transition">
                        <x-lucide-download class="w-4 h-4"/>
                        Exportar
                        <x-lucide-chevron-down class="w-3 h-3"/>
                    </button>
                    <div x-show="exportOpen" @click.away="exportOpen = false" x-transition class="absolute right-0 mt-1 w-40 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-40" style="display:none;">
                        <button x-show="selectedCount === 0" @click="exportAll(); exportOpen = false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F8F4EC] hover:text-[#C8A24C]">Todos los Usuarios</button>
                        <button x-show="selectedCount > 0" @click="exportSelected(); exportOpen = false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F8F4EC] hover:text-[#C8A24C]">Seleccionados</button>
                    </div>
                </div>

                <button @click="$dispatch('open-user-modal')" type="button" class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] flex items-center gap-1.5 transition">
                    <x-lucide-circle-plus class="w-4 h-4"/>
                    Crear usuario
                </button>
            </div>
        </div>
    </div>

    {{-- TABLA (AJAX) --}}
    <div id="users-table-container" class="flex-1 flex flex-col">
        @include('users._table')
    </div>

    {{-- LOADING OVERLAY --}}
    <div x-show="loading" x-transition.opacity class="fixed inset-0 bg-white/60 flex items-center justify-center z-[10001] pointer-events-none">
        <div class="bg-white rounded-xl shadow-lg border border-gray-200 px-6 py-4 flex items-center gap-3">
            <div class="w-5 h-5 border-2 border-[#7C3AED] border-t-transparent rounded-full animate-spin"></div>
            <span class="text-sm text-gray-600">Cargando...</span>
        </div>
    </div>

    @include('modals.new-user-modal')
    @include('modals.edit-user-modal')

</div>

</x-app-layout>
