<x-app-layout class="flex flex-col min-h-full gap-6">
    <div x-data="{
        periodOpen: false,
        selectedPeriod: 'current_month',
        periodLabel: 'Mes actual',

        periods: [
            { value: 'current_month', label: 'Mes actual' },
            { value: 'last_month', label: 'Mes anterior' },
            { value: 'last_3_months', label: 'Últimos 3 meses' },
            { value: 'last_6_months', label: 'Últimos 6 meses' },
            { value: 'this_year', label: 'Este año' },
        ],

        selectPeriod(period) {
            this.selectedPeriod = period.value;
            this.periodLabel = period.label;
            this.periodOpen = false;
        },

        exportVentas() {
            window.location.href = '{{ route('admin.reports.export-ventas') }}';
        },

        exportPedidos() {
            window.location.href = '{{ route('admin.reports.export-pedidos') }}';
        },

        exportProductos() {
            window.location.href = '{{ route('admin.reports.export-productos') }}';
        },

        exportInventario() {
            window.location.href = '{{ route('admin.reports.export-inventario') }}';
        },

        exportGeneral() {
            window.location.href = '{{ route('admin.reports.export-general') }}?period=' + this.selectedPeriod;
        }
    }" class="flex-1 flex flex-col min-h-0 gap-4">

        {{-- Header --}}
        <div>
            <h1 class="text-2xl font-semibold text-[#111827]">Reportes</h1>
            <p class="mt-1 text-sm text-[#6B7280]">Consulta y descarga información importante de tu tienda.</p>
        </div>

        {{-- Report Cards Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

            {{-- Ventas Card --}}
            <div class="bg-gradient-to-bl from-purple-50 via-white to-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-5 flex flex-col relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 flex items-center justify-center opacity-10">
                    <x-lucide-trending-up class="w-16 h-16 text-purple-600" />
                </div>
                <div class="flex items-center justify-between mb-4 relative z-10">
                    <div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center">
                        <x-lucide-bar-chart-3 class="w-5 h-5 text-purple-600" />
                    </div>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Ventas</h3>
                <p class="text-sm text-gray-600 mb-4">Conoce cuánto vendiste, cómo evolucionaron tus ventas y cuál fue tu mejor período.</p>
                <div class="space-y-2 mb-4">
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Ventas totales</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Cantidad de pedidos</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Ticket promedio</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Ventas por período</span>
                    </div>
                </div>
                <div class="mt-auto pt-4 border-t border-gray-100">
                    <p class="text-xs text-gray-500 mb-3">Último mes cerrado · {{ $lastClosedMonth['month_name'] }} {{ $lastClosedMonth['year'] }}</p>
                    <button @click="exportVentas()" class="w-full text-xs bg-gradient-to-r from-purple-600 via-purple-500 to-purple-400 text-white border border-purple-500 rounded-lg px-3 py-2 font-semibold hover:from-purple-700 hover:via-purple-600 hover:to-purple-500 transition flex items-center justify-center gap-1.5">
                        <x-lucide-download class="w-4 h-4"/>
                        Exportar Excel
                    </button>
                </div>
            </div>

            {{-- Pedidos Card --}}
            <div class="bg-gradient-to-bl from-blue-50 via-white to-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-5 flex flex-col relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 flex items-center justify-center opacity-10">
                    <x-lucide-file-text class="w-16 h-16 text-blue-600" />
                </div>
                <div class="flex items-center justify-between mb-4 relative z-10">
                    <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                        <x-lucide-clipboard class="w-5 h-5 text-blue-600" />
                    </div>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Pedidos</h3>
                <p class="text-sm text-gray-600 mb-4">Consulta el comportamiento de tus pedidos y sus principales estados.</p>
                <div class="space-y-2 mb-4">
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Cantidad de pedidos</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Pedidos entregados</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Pedidos cancelados</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Pedidos por estado</span>
                    </div>
                </div>
                <div class="mt-auto pt-4 border-t border-gray-100">
                    <p class="text-xs text-gray-500 mb-3">Último mes cerrado · {{ $lastClosedMonth['month_name'] }} {{ $lastClosedMonth['year'] }}</p>
                    <button @click="exportPedidos()" class="w-full text-xs bg-gradient-to-r from-blue-600 via-blue-500 to-blue-400 text-white border border-blue-500 rounded-lg px-3 py-2 font-semibold hover:from-blue-700 hover:via-blue-600 hover:to-blue-500 transition flex items-center justify-center gap-1.5">
                        <x-lucide-download class="w-4 h-4"/>
                        Exportar Excel
                    </button>
                </div>
            </div>

            {{-- Productos Card --}}
            <div class="bg-gradient-to-bl from-orange-50 via-white to-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-5 flex flex-col relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 flex items-center justify-center opacity-10">
                    <x-lucide-shirt class="w-16 h-16 text-orange-600" />
                </div>
                <div class="flex items-center justify-between mb-4 relative z-10">
                    <div class="w-10 h-10 rounded-lg bg-orange-100 flex items-center justify-center">
                        <x-lucide-shirt class="w-5 h-5 text-orange-600" />
                    </div>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Productos</h3>
                <p class="text-sm text-gray-600 mb-4">Descubre qué diseños se venden más y cuáles tienen mejor rendimiento.</p>
                <div class="space-y-2 mb-4">
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Productos más vendidos</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Unidades vendidas</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Ingresos por producto</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Productos con mayor movimiento</span>
                    </div>
                </div>
                <div class="mt-auto pt-4 border-t border-gray-100">
                    <p class="text-xs text-gray-500 mb-3">Último mes cerrado · {{ $lastClosedMonth['month_name'] }} {{ $lastClosedMonth['year'] }}</p>
                    <button @click="exportProductos()" class="w-full text-xs bg-gradient-to-r from-orange-600 via-orange-500 to-orange-400 text-white border border-orange-500 rounded-lg px-3 py-2 font-semibold hover:from-orange-700 hover:via-orange-600 hover:to-orange-500 transition flex items-center justify-center gap-1.5">
                        <x-lucide-download class="w-4 h-4"/>
                        Exportar Excel
                    </button>
                </div>
            </div>

            {{-- Inventario Card --}}
            <div class="bg-gradient-to-bl from-emerald-50 via-white to-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-5 flex flex-col relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 flex items-center justify-center opacity-10">
                    <x-lucide-package class="w-16 h-16 text-green-600" />
                </div>
                <div class="flex items-center justify-between mb-4 relative z-10">
                    <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                        <x-lucide-package class="w-5 h-5 text-green-600" />
                    </div>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Inventario</h3>
                <p class="text-sm text-gray-600 mb-4">Revisa el movimiento de tu inventario durante el último período y conoce cómo se comportó tu stock.</p>
                <div class="space-y-2 mb-4">
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Unidades ingresadas</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Unidades vendidas</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Ajustes de inventario</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500" />
                        <span>Productos con mayor movimiento</span>
                    </div>
                </div>
                <div class="mt-auto pt-4 border-t border-gray-100">
                    <p class="text-xs text-gray-500 mb-3">Último mes cerrado · {{ $lastClosedMonth['month_name'] }} {{ $lastClosedMonth['year'] }}</p>
                    <button @click="exportInventario()" class="w-full text-xs bg-gradient-to-r from-green-600 via-green-500 to-green-400 text-white border border-green-500 rounded-lg px-3 py-2 font-semibold hover:from-green-700 hover:via-green-600 hover:to-green-500 transition flex items-center justify-center gap-1.5">
                        <x-lucide-download class="w-4 h-4"/>
                        Exportar Excel
                    </button>
                </div>
            </div>
        </div>

        {{-- General Report Section --}}
        <div class="bg-gradient-to-br from-purple-100 via-white to-blue-100 rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] pr-4 pt-4 pl-4 -mb-5 h-[335px] relative overflow-hidden">
            {{-- Collage de iconos con degradado distribuido --}}
            <div class="absolute top-0 right-0 w-full h-full opacity-8">
                <div class="relative w-full h-full">
                    <div class="absolute top-8 right-8 w-28 h-28 flex items-center justify-center">
                        <x-lucide-trending-up class="w-20 h-20 text-purple-300" />
                    </div>
                    <div class="absolute top-16 right-48 w-24 h-24 flex items-center justify-center">
                        <x-lucide-file-text class="w-20 h-20 text-blue-300" />
                    </div>
                    <div class="absolute top-32 right-24 w-24 h-24 flex items-center justify-center">
                        <x-lucide-shirt class="w-20 h-20 text-orange-300" />
                    </div>
                    <div class="absolute top-24 right-72 w-24 h-24 flex items-center justify-center">
                        <x-lucide-package class="w-18 h-18 text-green-200" />
                    </div>
                    <div class="absolute top-40 right-40 w-20 h-20 flex items-center justify-center">
                        <x-lucide-bar-chart-3 class="w-16 h-16 text-purple-200" />
                    </div>
                    <div class="absolute top-48 right-16 w-20 h-20 flex items-center justify-center">
                        <x-lucide-clipboard class="w-14 h-14 text-blue-200" />
                    </div>
                    <div class="absolute top-36 right-56 w-20 h-20 flex items-center justify-center">
                        <x-lucide-shirt class="w-14 h-14 text-orange-200" />
                    </div>
                    <div class="absolute top-56 right-32 w-20 h-20 flex items-center justify-center">
                        <x-lucide-package-open class="w-12 h-12 text-green-200" />
                    </div>
                </div>
            </div>

            <div class="relative z-10">
                {{-- Header con título y selector de período --}}
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Reporte general</h3>
                        <p class="text-sm text-gray-600 mb-4">Consolida la información más importante de Style Geek Wear en un solo archivo, incluyendo:</p>
                    </div>
                    <div class="relative" @click.outside="periodOpen = false">
                        <button @click="periodOpen = !periodOpen" class="flex items-center gap-2 text-xs bg-[#F3F4F6] text-[#374151] border border-[#E5E7EB] rounded-lg px-3 py-2 font-medium hover:bg-[#E5E7EB] transition">
                            <span x-text="periodLabel"></span>
                            <x-lucide-chevron-down class="w-4 h-4"/>
                        </button>
                        <div x-show="periodOpen" x-cloak x-transition class="absolute right-0 top-full mt-1 w-48 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-40" style="display:none;">
                            <template x-for="period in periods" :key="period.value">
                                <button @click="selectPeriod(period)" class="w-full text-left px-3 py-2 text-xs text-gray-600 hover:bg-[#F5F3FF] hover:text-[#7C3AED] transition" x-text="period.label" :class="selectedPeriod === period.value ? 'bg-[#F5F3FF] text-[#7C3AED] font-semibold' : ''"></button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Lista de características --}}
                <div class="space-y-2 mb-6">
                    <div class="flex items-center gap-3 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500 shrink-0" />
                        <span>Resumen de ventas y pedidos</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500 shrink-0" />
                        <span>Rendimiento de productos</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500 shrink-0" />
                        <span>Movimiento de inventario</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500 shrink-0" />
                        <span>Información de clientes</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-700">
                        <x-lucide-check class="w-4 h-4 text-green-500 shrink-0" />
                        <span>Consolidado por período</span>
                    </div>
                </div>

                {{-- Botón de exportar --}}
                <button @click="exportGeneral()" class="text-xs bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-4 py-2 font-semibold hover:bg-[#374151] transition flex items-center gap-1.5">
                    <x-lucide-download class="w-4 h-4"/>
                    Exportar reporte general
                </button>
            </div>
        </div>

    </div>
</x-app-layout>
