<x-app-layout>
    <div x-data="{
        loading: false,
        search: '',
        cards: [
            {
                id: 'start',
                title: 'Empezando',
                description: 'Conoce cómo acceder al panel administrativo con la cuenta asignada por el administrador, configurar tu perfil y actualizar tus datos personales. Aprende a cambiar tu contraseña, recuperar el acceso a tu cuenta y mantener tu información siempre actualizada.',
                linkText: 'Como empezar',
                iconColor: 'text-purple-800',
            },
            {
                id: 'orders',
                title: 'Pedidos',
                description: 'Aprende a gestionar los pedidos de tu tienda desde su registro hasta su entrega. Conoce cómo consultar el detalle de cada pedido, revisar su estado, verificar la información del cliente y realizar el seguimiento de cada compra.',
                linkText: 'Aprende sobre pedidos',
                iconColor: 'text-purple-800',
            },
            {
                id: 'products',
                title: 'Productos',
                description: 'Aprende a administrar el catálogo y el inventario de tu tienda. Conoce la diferencia entre Catálogo e Inventario, cómo registrar productos, categorías, colecciones y colores, y cómo controlar el stock por talla con sus movimientos.',
                linkText: 'Aprende sobre productos',
                iconColor: 'text-purple-800',
            },
            {
                id: 'customers',
                title: 'Clientes',
                description: 'Aprende a administrar la información de tus clientes y consultar su historial de compras. Conoce cómo registrar y actualizar sus datos, revisar sus pedidos y consultar información que te permita mantener una gestión ordenada de tus clientes.',
                linkText: 'Leer más',
                iconColor: 'text-purple-800',
            },
            {
                id: 'reports',
                title: 'Reportes',
                description: 'Conoce cómo consultar el rendimiento de tu tienda mediante reportes de ventas, pedidos, productos e inventario. Aprende a seleccionar períodos, revisar los principales datos de cada reporte y exportar la información para su análisis.',
                linkText: 'Aprende cómo',
                iconColor: 'text-purple-800',
            },
            {
                id: 'settings',
                title: 'Configuración',
                description: 'Aprende a configurar la información principal de tu tienda y mantener actualizados sus datos. Conoce cómo administrar la información del comprobante de compra y gestionar las cuentas de usuario que tienen acceso al sistema.',
                linkText: 'Aprende a configurar',
                iconColor: 'text-purple-800',
            },
            {
                id: 'payments',
                title: 'Pagos',
                description: 'Conoce cómo consultar y gestionar los pagos asociados a los pedidos de tu tienda. Aprende a revisar el método de pago utilizado, verificar el estado de las transacciones y consultar la información relacionada con cada pago registrado.',
                linkText: 'Leer más',
                iconColor: 'text-purple-800',
            },
            {
                id: 'shipments',
                title: 'Envíos',
                description: 'Aprende a gestionar el proceso de preparación y envío de los pedidos de tu tienda. Conoce cómo registrar la información del envío, consultar el código de seguimiento, actualizar su estado y realizar el seguimiento hasta la entrega al cliente.',
                linkText: 'Aprende sobre envíos',
                iconColor: 'text-purple-800',
            },
        ],
        get filteredCards() {
            const query = this.search.toLowerCase().trim();
            if (!query) return [...this.cards];
            return this.cards.filter(card =>
                card.title.toLowerCase().includes(query) ||
                card.description.toLowerCase().includes(query)
            );
        },
    }" class="w-full flex flex-col gap-6">

        {{-- HEADER --}}
        <div>
            <h1 class="text-2xl font-semibold text-[#111827]">Ayuda y Soporte</h1>
            <p class="mt-1 text-sm text-[#6B7280]">Aprende a usar cada módulo de tu tienda y saca el máximo provecho</p>
        </div>

        {{-- SEARCH BAR --}}
        <div class="bg-white rounded-xl border border-[#E5E7EB] shadow-sm">
            <div class="flex items-center gap-3 p-3">
                <div class="w-2/5">
                    <div class="relative">
                        <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"/>
                        <input type="text" x-model="search" placeholder="Buscar tutorial..." class="w-full text-xs rounded-lg pl-9 pr-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 placeholder-gray-400 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                    </div>
                </div>
            </div>
        </div>

        {{-- CARDS --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4" x-show="filteredCards.length > 0" x-transition>
            <template x-for="card in filteredCards" :key="card.id">
                <div class="bg-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-5 min-h-[280px] flex flex-col">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-gray-50">
                            <span :class="card.iconColor">
                                <template x-if="card.id === 'start'"><x-lucide-rocket class="w-5 h-5" /></template>
                                <template x-if="card.id === 'orders'"><x-lucide-clipboard class="w-5 h-5" /></template>
                                <template x-if="card.id === 'products'"><x-lucide-package class="w-5 h-5" /></template>
                                <template x-if="card.id === 'customers'"><x-lucide-users class="w-5 h-5" /></template>
                                <template x-if="card.id === 'reports'"><x-lucide-bar-chart-3 class="w-5 h-5" /></template>
                                <template x-if="card.id === 'settings'"><x-lucide-settings class="w-5 h-5" /></template>
                                <template x-if="card.id === 'payments'"><x-lucide-credit-card class="w-5 h-5" /></template>
                                <template x-if="card.id === 'shipments'"><x-lucide-truck class="w-5 h-5" /></template>
                            </span>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900" x-text="card.title"></h3>
                    </div>
                    <p class="text-sm text-gray-600 mb-4 flex-1" x-text="card.description"></p>
                    <button @click.stop="$dispatch('open-' + card.id + '-support-modal')" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-white bg-[#1F2937] rounded-lg hover:bg-[#374151] transition self-start">
                        <span x-text="card.linkText"></span>
                        <x-lucide-chevron-right class="w-3 h-3" />
                    </button>
                </div>
            </template>
        </div>

        <div x-show="filteredCards.length === 0" class="text-center py-12">
            <p class="text-gray-500">No se encontraron tutoriales</p>
        </div>

        {{-- LOADING OVERLAY --}}
        <div x-show="loading" x-transition.opacity class="fixed inset-0 bg-white/60 flex items-center justify-center z-[10001] pointer-events-none">
            <div class="bg-white rounded-xl shadow-lg border border-[#E5E7EB] px-6 py-4 flex items-center gap-3">
                <div class="w-5 h-5 border-2 border-[#7C3AED] border-t-transparent rounded-full animate-spin"></div>
                <span class="text-sm text-gray-600">Cargando...</span>
            </div>
        </div>

    </div>

    @include('modals.start-support-modal')
    @include('modals.orders-support-modal')
    @include('modals.products-support-modal')
    @include('modals.customers-support-modal')
    @include('modals.reports-support-modal')
    @include('modals.settings-support-modal')
    @include('modals.payments-support-modal')
    @include('modals.shipments-support-modal')
</x-app-layout>

