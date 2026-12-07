<x-app-layout>
    <script>
        window.categoriesData = @json($categories);
        window.collectionsData = @json($collections);
        window.colorsData = @json($colors);
        window.sizesData = @json($sizes);
        window.productsSkuData = @json($productSkus);
    </script>
    <div x-data="{
        filtersOpen: false,
        loading: false,
        searchTimeout: null,
        search: '{{ request('search') }}',
        category: '{{ request('category', 'Todas') }}',
        collection: '{{ request('collection', 'Todas') }}',
        color: '{{ request('color', 'Todos') }}',
        size: '{{ request('size', 'Todas') }}',
        availability: '{{ request('availability', 'Todas') }}',
        status: '{{ request('status', 'Todos') }}',
        openCat: false,
        openCol: false,
        openMat: false,
        openSiz: false,
        openAva: false,
        openSta: false,

        get currentUrl() {
            const params = new URLSearchParams();
            if (this.search) params.set('search', this.search);
            if (this.category !== 'Todas') params.set('category', this.category);
            if (this.collection !== 'Todas') params.set('collection', this.collection);
            if (this.color !== 'Todos') params.set('color', this.color);
            if (this.size !== 'Todas') params.set('size', this.size);
            if (this.availability !== 'Todas') params.set('availability', this.availability);
            if (this.status !== 'Todos') params.set('status', this.status);
            return '{{ route('admin.inventory.index') }}' + (params.toString() ? '?' + params.toString() : '');
        },

        fetchInventory(url) {
            this.loading = true;
            if (!url) url = this.currentUrl;
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.text())
                .then(html => {
                    const container = document.getElementById('inventory-table-container');
                    container.innerHTML = html;
                    if (window.initAdminTree) window.initAdminTree(container);
                    this.loading = false;
                    history.pushState({}, '', url);
                    this.bindPagination();
                });
        },

        onSearch() {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => this.fetchInventory(), 350);
        },

        exportInventory() {
            const params = new URLSearchParams();
            if (this.search.trim()) params.set('search', this.search.trim());
            if (this.category !== 'Todas') params.set('category', this.category);
            if (this.collection !== 'Todas') params.set('collection', this.collection);
            if (this.color !== 'Todos') params.set('color', this.color);
            if (this.size !== 'Todas') params.set('size', this.size);
            if (this.availability !== 'Todas') params.set('availability', this.availability);
            if (this.status !== 'Todos') params.set('status', this.status);
            const url = '{{ route('admin.inventory.export') }}' + (params.toString() ? '?' + params.toString() : '');
            fetch(url).then(r => {
                if (!r.ok) throw new Error('Error al exportar');
                return r.blob();
            }).then(blob => {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'inventario_' + new Date().toISOString().slice(0,10) + '.csv';
                a.click();
                URL.revokeObjectURL(a.href);
            }).catch(e => showToast(e.message, 'error'));
        },

        clearFilters() {
            this.search = '';
            this.category = 'Todas';
            this.collection = 'Todas';
            this.color = 'Todos';
            this.size = 'Todas';
            this.availability = 'Todas';
            this.status = 'Todos';
            this.fetchInventory();
        },

        bindPagination() {
            document.querySelectorAll('#inventory-table-container [data-pagination-link]').forEach(a => {
                a.addEventListener('click', e => {
                    e.preventDefault();
                    this.fetchInventory(a.href);
                });
            });
        },

        init() {
            window.addEventListener('popstate', () => {
                const url = location.href;
                const params = new URLSearchParams(location.search);
                this.search = params.get('search') || '';
                this.category = params.get('category') || 'Todas';
                this.collection = params.get('collection') || 'Todas';
                this.color = params.get('color') || 'Todos';
                this.size = params.get('size') || 'Todas';
                this.availability = params.get('availability') || 'Todas';
                this.status = params.get('status') || 'Todos';
                this.fetchInventory(url);
            });
            this.bindPagination();
        }
    }" class="w-full min-h-full flex flex-col gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-[#111827]">Gestión de Inventario</h1>
            <p class="mt-1 text-sm text-[#6B7280]">Consulta y gestiona el stock de productos, variantes y disponibilidad</p>
        </div>

        {{-- FILTROS --}}
        <div class="bg-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
            <div class="flex items-center justify-between gap-3 p-4 border-b border-gray-100">
                <div class="w-1/3">
                    <div class="relative">
                        <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"/>
                        <input type="text" x-model="search" @input="clearTimeout(window.inventorySearchTimer); window.inventorySearchTimer = setTimeout(() => fetchInventory(), 350)" placeholder="Buscar por SKU o nombre..." class="w-full text-xs rounded-lg pl-9 pr-3 py-1.5 border border-gray-200 bg-gray-50 text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    {{-- FILTRO DESPLEGABLE --}}
                    <div class="relative" @click.outside="filtersOpen = false; openCat=false;openCol=false;openMat=false;openSiz=false;openAva=false;openSta=false">
                        <button type="button" @click.stop="filtersOpen = !filtersOpen" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] transition flex items-center gap-1.5">
                            <x-lucide-filter class="w-4 h-4"/>
                            Filtrar
                        </button>
                        <div x-show="filtersOpen" x-cloak x-transition class="absolute right-0 top-full mt-1 w-64 bg-white rounded-xl border border-gray-200 shadow-lg py-4 z-40">
                            {{-- Categoría --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Categoría</p>
                                <div class="relative" @click.outside="openCat = false">
                                    <button type="button" @click.stop="openCol=false;openMat=false;openSiz=false;openAva=false;openSta=false;openCat=!openCat" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="category"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="openCat" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-30">
                                        <template x-for="opt in ['Todas', ...window.categoriesData.map(c => c.name)]" :key="opt">
                                            <button type="button" @click.stop="category=opt; openCat=false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="category===opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Colección --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Colección</p>
                                <div class="relative" @click.outside="openCol = false">
                                    <button type="button" @click.stop="openCat=false;openMat=false;openSiz=false;openAva=false;openSta=false;openCol=!openCol" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="collection"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="openCol" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-30">
                                        <template x-for="opt in ['Todas', ...window.collectionsData.map(c => c.name)]" :key="opt">
                                            <button type="button" @click.stop="collection=opt; openCol=false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="collection===opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Color --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Color</p>
                                <div class="relative" @click.outside="openMat = false">
                                    <button type="button" @click.stop="openCat=false;openCol=false;openSiz=false;openAva=false;openSta=false;openMat=!openMat" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="color"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="openMat" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-30">
                                        <template x-for="opt in ['Todos', ...window.colorsData.map(c => c.name)]" :key="opt">
                                            <button type="button" @click.stop="color=opt; openMat=false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="color===opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Talla --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Talla</p>
                                <div class="relative" @click.outside="openSiz = false">
                                    <button type="button" @click.stop="openCat=false;openCol=false;openMat=false;openAva=false;openSta=false;openSiz=!openSiz" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="size"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="openSiz" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-30">
                                        <template x-for="opt in ['Todas', ...window.sizesData.map(c => c.name)]" :key="opt">
                                            <button type="button" @click.stop="size=opt; openSiz=false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="size===opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Disponibilidad --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Disponibilidad</p>
                                <div class="relative" @click.outside="openAva = false">
                                    <button type="button" @click.stop="openCat=false;openCol=false;openMat=false;openSiz=false;openSta=false;openAva=!openAva" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="availability"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="openAva" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-30">
                                        <template x-for="opt in ['Todas','Disponible','Stock Bajo','Agotado']" :key="opt">
                                            <button type="button" @click.stop="availability=opt; openAva=false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="availability===opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Estado --}}
                            <div class="pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Estado</p>
                                <div class="relative" @click.outside="openSta = false">
                                    <button type="button" @click.stop="openCat=false;openCol=false;openMat=false;openSiz=false;openAva=false;openSta=!openSta" class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="status"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="openSta" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-30">
                                        <template x-for="opt in ['Todos','Activo','Inactivo']" :key="opt">
                                            <button type="button" @click.stop="status=opt; openSta=false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="status===opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 px-4">
                                <button type="button" @click="clearFilters(); filtersOpen = false" class="flex-1 text-[11px] rounded-lg px-3 py-1.5 font-medium border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 transition text-center">
                                    Limpiar
                                </button>
                                <button type="button" @click="fetchInventory(); filtersOpen = false" class="flex-1 text-[11px] rounded-lg px-3 py-2 font-semibold border border-[#1F2937] bg-[#1F2937] text-white hover:bg-[#374151] transition">
                                    Aplicar filtros
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="button" @click="exportInventory()" class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] transition flex items-center gap-1.5">
                        <x-lucide-download class="w-4 h-4"/>
                        Exportar
                    </button>

                    <button type="button" @click="$dispatch('open-reg-inventory-modal')" class="text-[11px] bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] transition flex items-center gap-1.5">
                        <x-lucide-circle-plus class="w-4 h-4"/>
                        Nuevo registro
                    </button>
                </div>
            </div>
        </div>

        {{-- TABLA (AJAX) --}}
        <div id="inventory-table-container" class="flex-1 flex flex-col">
            @include('inventory._table')
        </div>

        {{-- LOADING OVERLAY --}}
        <div x-show="loading" x-transition.opacity class="fixed inset-0 bg-white/60 flex items-center justify-center z-[10001] pointer-events-none">
            <div class="bg-white rounded-xl shadow-lg border border-gray-200 px-6 py-4 flex items-center gap-3">
                <div class="w-5 h-5 border-2 border-[#7C3AED] border-t-transparent rounded-full animate-spin"></div>
                <span class="text-sm text-gray-600">Cargando...</span>
            </div>
        </div>

        {{-- Modales dentro de <main>: así viajan en la navegación SPA/AJAX
             y no queda contenido recortado por DetectAjaxLayout. --}}
        @include('modals.reg-inventory-modal')
        @include('modals.edit-inventory-modal')
        @include('modals.det-inventory-modal')
        @include('modals.mov-inventory-modal')
    </div>
</x-app-layout>
