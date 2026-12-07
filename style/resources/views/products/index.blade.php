<x-app-layout>
    <div x-data="{
        loading: false,
        filtersOpen: false,
        search: '{{ request('search') }}',
        category: '{{ request('category', 'Todos') }}',
        collection: '{{ request('collection', 'Todas') }}',
        color: '{{ request('color', 'Todos') }}',
        priceMin: '{{ request('price_min') }}',
        priceMax: '{{ request('price_max') }}',
        availability: {{ json_encode((array) request('availability', [])) }},
        openCat: false,
        openCol: false,
        openMat: false,

        get currentUrl() {
            const params = new URLSearchParams();
            if (this.search) params.set('search', this.search);
            if (this.category !== 'Todos') params.set('category', this.category);
            if (this.collection !== 'Todas') params.set('collection', this.collection);
            if (this.color !== 'Todos') params.set('color', this.color);
            if (this.priceMin) params.set('price_min', this.priceMin);
            if (this.priceMax) params.set('price_max', this.priceMax);
            this.availability.forEach(v => params.append('availability[]', v));
            return '{{ route('admin.products.index') }}' + (params.toString() ? '?' + params.toString() : '');
        },

        fetchProducts(url) {
            this.loading = true;
            if (!url) url = this.currentUrl;
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.text())
                .then(html => {
                    const container = document.getElementById('products-grid-container');
                    container.innerHTML = html;
                    if (window.initAdminTree) window.initAdminTree(container);
                    this.loading = false;
                    history.pushState({}, '', url);
                    this.bindPagination();
                });
        },

        toggleAvailability(val) {
            const idx = this.availability.indexOf(val);
            if (idx === -1) this.availability.push(val);
            else this.availability.splice(idx, 1);
        },

        clearFilters() {
            this.search = '';
            this.category = 'Todos';
            this.collection = 'Todas';
            this.color = 'Todos';
            this.priceMin = '';
            this.priceMax = '';
            this.availability = [];
            this.fetchProducts();
        },

        bindPagination() {
            document.querySelectorAll('#products-grid-container [data-pagination-link]').forEach(a => {
                a.addEventListener('click', e => {
                    e.preventDefault();
                    this.fetchProducts(a.href);
                });
            });
        },

        init() {
            window.addEventListener('popstate', () => {
                const url = location.href;
                const params = new URLSearchParams(location.search);
                this.search = params.get('search') || '';
                this.category = params.get('category') || 'Todos';
                this.collection = params.get('collection') || 'Todas';
                this.color = params.get('color') || 'Todos';
                this.priceMin = params.get('price_min') || '';
                this.priceMax = params.get('price_max') || '';
                this.availability = params.getAll('availability[]');
                this.fetchProducts(url);
            });
            this.bindPagination();
        }
    }" class="w-full min-h-full flex flex-col gap-4">

        {{-- Header --}}
        <div>
            <h1 class="text-2xl font-semibold text-[#111827]">Catálogo de Productos</h1>
            <p class="mt-1 text-sm text-[#6B7280]">Consulta los productos disponibles de la tienda</p>
        </div>

        {{-- FILTROS --}}
        <div class="bg-white rounded-xl border border-[#E5E7EB] shadow-sm">
            <div class="flex items-center justify-between gap-3 p-3">
                <div class="w-2/5">
                    <div class="relative">
                        <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"/>
                        <input type="text" x-model="search" @input="clearTimeout(window.productsSearchTimer); window.productsSearchTimer = setTimeout(() => fetchProducts(), 350)" placeholder="Buscar por SKU o nombre..." class="w-full text-xs rounded-lg pl-9 pr-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    {{-- FILTRO DESPLEGABLE --}}
                    <div class="relative" @click.outside="filtersOpen = false; openCat=false;openCol=false;openMat=false">
                        <button type="button" @click.stop="filtersOpen = !filtersOpen"
                            class="text-[11px] bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-1.5 font-medium hover:bg-[#E5E7EB] flex items-center gap-1.5 transition">
                            <x-lucide-filter class="w-4 h-4"/>
                            Filtrar
                        </button>
                        <div x-show="filtersOpen" x-cloak x-transition class="absolute right-0 top-full mt-1 w-64 bg-white rounded-xl border border-gray-200 shadow-lg py-4 z-40">
                            {{-- Categoría --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Categoría</p>
                                <div class="relative" @click.outside="openCat = false">
                                    <button type="button" @click.stop="openCol=false;openMat=false;openCat=!openCat"
                                        class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="category"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="openCat" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-30">
                                        <template x-for="opt in {{ $categories->pluck('name')->prepend('Todos')->values()->toJson() }}" :key="opt">
                                            <button type="button" @click.stop="category=opt; openCat=false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="category===opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Colección --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Colección</p>
                                <div class="relative" @click.outside="openCol = false">
                                    <button type="button" @click.stop="openCat=false;openMat=false;openCol=!openCol"
                                        class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="collection"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="openCol" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-30">
                                        <template x-for="opt in {{ $collections->pluck('name')->prepend('Todas')->values()->toJson() }}" :key="opt">
                                            <button type="button" @click.stop="collection=opt; openCol=false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="collection===opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Color --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Color</p>
                                <div class="relative" @click.outside="openMat = false">
                                    <button type="button" @click.stop="openCat=false;openCol=false;openMat=!openMat"
                                        class="w-full flex items-center justify-between text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                        <span x-text="color"></span>
                                        <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-gray-400"/>
                                    </button>
                                    <div x-show="openMat" x-cloak x-transition class="absolute left-0 right-0 mt-1 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-30">
                                        <template x-for="opt in {{ $colors->pluck('name')->prepend('Todos')->values()->toJson() }}" :key="opt">
                                            <button type="button" @click.stop="color=opt; openMat=false" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="opt" :class="color===opt ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Precio --}}
                            <div class="border-b border-gray-100 pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Rango de precio</p>
                                <div class="flex items-center gap-2">
                                    <input type="text" x-model="priceMin" @keydown.enter="fetchProducts()" @blur="fetchProducts()" placeholder="S/. 0.00" class="w-full text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-500 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                    <span class="text-gray-400 text-xs">a</span>
                                    <input type="text" x-model="priceMax" @keydown.enter="fetchProducts()" @blur="fetchProducts()" placeholder="S/. 10,000.00" class="w-full text-xs rounded-lg border border-gray-200 bg-gray-50 text-gray-500 px-3 py-1.5 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                                </div>
                            </div>
                            {{-- Disponibilidad --}}
                            <div class="pb-3 mb-3 px-4">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Disponibilidad</p>
                                <label class="flex items-center gap-2 cursor-pointer mb-1.5">
                                    <input type="checkbox" :checked="availability.includes('available')" @change="toggleAvailability('available')" class="rounded border-gray-300 text-[#7C3AED] focus:ring-[#7C3AED]/20">
                                    <span class="text-[11px] text-gray-500">Solo disponibles</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer mb-1.5">
                                    <input type="checkbox" :checked="availability.includes('low')" @change="toggleAvailability('low')" class="rounded border-gray-300 text-[#7C3AED] focus:ring-[#7C3AED]/20">
                                    <span class="text-[11px] text-gray-500">Stock bajo</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" :checked="availability.includes('out')" @change="toggleAvailability('out')" class="rounded border-gray-300 text-[#7C3AED] focus:ring-[#7C3AED]/20">
                                    <span class="text-[11px] text-gray-500">Agotados</span>
                                </label>
                            </div>
                            <div class="flex items-center gap-2 px-4">
                                <button type="button" @click="clearFilters(); filtersOpen = false"
                                    class="flex-1 text-[11px] rounded-lg px-3 py-1.5 font-medium border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F3F4F6] transition text-center">
                                    Limpiar
                                </button>
                                <button type="button" @click="fetchProducts(); filtersOpen = false"
                                    class="flex-1 text-[11px] rounded-lg px-3 py-1.5 font-semibold bg-[#1F2937] text-white border border-[#1F2937] hover:bg-[#374151] transition">
                                    Aplicar filtros
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- GRID (AJAX) --}}
        <div id="products-grid-container" class="flex-1 flex flex-col">
            @include('products._grid')
        </div>

        @include('modals.det-products-modal')

        {{-- LOADING OVERLAY --}}
        <div x-show="loading" x-transition.opacity class="fixed inset-0 bg-white/60 flex items-center justify-center z-[10001] pointer-events-none">
            <div class="bg-white rounded-xl shadow-lg border border-[#E5E7EB] px-6 py-4 flex items-center gap-3">
                <div class="w-5 h-5 border-2 border-[#7C3AED] border-t-transparent rounded-full animate-spin"></div>
                <span class="text-sm text-gray-600">Cargando...</span>
            </div>
        </div>

    </div>
</x-app-layout>
