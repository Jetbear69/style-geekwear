<aside :class="sidebarOpen ? 'w-[15rem]' : 'w-0 opacity-0 pointer-events-none'"
    class="shrink-0 bg-white rounded-2xl border border-[#E4E5F2] shadow-[0_8px_30px_rgba(58,49,120,0.06)] flex flex-col sticky top-0 h-[calc(100vh-1.5rem)] overflow-hidden transition-all duration-200"
    x-data="{
        currentPath: window.location.pathname,
        productosOpen: false,

        initSidebar(path) {
            const normalized = path.replace(/\/$/, '');
            this.currentPath = normalized;
            this.productosOpen = ['/admin/products', '/admin/inventory'].some(p => normalized === p || normalized.startsWith(p + '/'));
        },

        isRouteActive(path) {
            const normalized = this.currentPath || '';
            const trimmed = path.replace(/\/$/, '');

            if (!trimmed) return false;

            if (trimmed === '/admin') {
                return normalized === '' || normalized === '/admin' || normalized === '/admin/dashboard';
            }

            if (normalized === trimmed) return true;
            if (normalized.startsWith(trimmed + '/')) return true;

            return false;
        },

        init() {
            this.initSidebar(window.location.pathname);
        },
    }"
    @spa-navigate.window="initSidebar($event.detail.path)">

    {{-- LOGO --}}
    <div class="px-6">
        <div class="flex items-center justify-center" style="height: 100px; min-height: 100px;">
            <img src="{{ asset('images/logo.png') }}" alt="Style" style="height: 100px !important; width: auto; max-width: 100%; object-fit: contain; display: block;" />
        </div>
    </div>

    <nav class="flex-1 text-[14px] overflow-y-auto sidebar-scroll">
        <div class="px-5 pb-2">
            <p class="text-[10px] uppercase tracking-[0.25em] font-semibold text-gray-500 mb-2">MENU</p>
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-all duration-200"
               :class="isRouteActive('/admin/') || isRouteActive('/admin/dashboard') ? 'bg-gradient-to-l from-purple-600 via-purple-200 to-white text-purple-900' : 'text-gray-800 hover:bg-gray-100 hover:text-gray-900'">
                <x-lucide-house class="w-5 h-5" />
                Inicio
            </a>
        </div>

        <div class="px-5 pb-2">
            <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-all duration-200"
               :class="isRouteActive('/admin/orders') ? 'bg-gradient-to-l from-purple-600 via-purple-200 to-white text-purple-900' : 'text-gray-800 hover:bg-gray-100 hover:text-gray-900'">
                <x-lucide-clipboard class="w-5 h-5" />
                Pedidos
            </a>
        </div>

        <div class="px-5 pb-2">
            <a href="{{ route('admin.payments.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-all duration-200"
               :class="isRouteActive('/admin/payments') ? 'bg-gradient-to-l from-purple-600 via-purple-200 to-white text-purple-900' : 'text-gray-800 hover:bg-gray-100 hover:text-gray-900'">
                <x-lucide-credit-card class="w-5 h-5" />
                Pagos
            </a>
        </div>

        <div class="px-5 pb-2">
            <button @click="productosOpen = !productosOpen" class="flex items-center justify-between gap-3 px-4 py-2 rounded-lg transition-all duration-200 w-full text-gray-800 hover:bg-gray-100 hover:text-gray-900">
                <div class="flex items-center gap-3">
                    <x-lucide-package class="w-5 h-5" />
                    Productos
                </div>
                <x-lucide-chevron-down class="w-4 h-4 transition-transform" x-bind:class="productosOpen ? 'rotate-180' : ''" />
            </button>
            <div x-show="productosOpen" x-collapse class="pl-8 space-y-0">
                 <a href="{{ route('admin.products.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-all duration-200"
                    :class="isRouteActive('/admin/products') ? 'bg-gradient-to-l from-purple-600 via-purple-200 to-white text-purple-900' : 'text-gray-800 hover:bg-gray-100 hover:text-gray-900'">
                    <x-lucide-corner-down-right class="w-4 h-4" />
                    Catálogo
                </a>
                 <a href="{{ route('admin.inventory.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-all duration-200"
                    :class="isRouteActive('/admin/inventory') ? 'bg-gradient-to-l from-purple-600 via-purple-200 to-white text-purple-900' : 'text-gray-800 hover:bg-gray-100 hover:text-gray-900'">
                    <x-lucide-corner-down-right class="w-4 h-4" />
                    Inventario
                </a>
            </div>
        </div>

        <div class="px-5 pb-2">
            <a href="{{ route('admin.customers.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-all duration-200"
               :class="isRouteActive('/admin/customers') ? 'bg-gradient-to-l from-purple-600 via-purple-200 to-white text-purple-900' : 'text-gray-800 hover:bg-gray-100 hover:text-gray-900'">
                <x-lucide-users class="w-5 h-5" />
                Clientes
            </a>
        </div>

        <div class="px-5 pb-2">
            <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-all duration-200"
               :class="isRouteActive('/admin/reports') ? 'bg-gradient-to-l from-purple-600 via-purple-200 to-white text-purple-900' : 'text-gray-800 hover:bg-gray-100 hover:text-gray-900'">
                <x-lucide-chart-no-axes-combined class="w-5 h-5" />
                Reportes
            </a>
        </div>

        <div class="px-5 pb-2">
            <p class="text-[10px] uppercase tracking-[0.25em] font-semibold text-gray-500 mb-2">OTROS</p>
            <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-all duration-200"
               :class="isRouteActive('/admin/settings') ? 'bg-gradient-to-l from-purple-600 via-purple-200 to-white text-purple-900' : 'text-gray-800 hover:bg-gray-100 hover:text-gray-900'">
                <x-lucide-settings class="w-5 h-5" />
                Configuración
            </a>
        </div>

        <div class="px-5 pb-2">
            <a href="{{ route('admin.support.index') }}" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-all duration-200"
               :class="isRouteActive('/admin/support') ? 'bg-gradient-to-l from-purple-600 via-purple-200 to-white text-purple-900' : 'text-gray-800 hover:bg-gray-100 hover:text-gray-900'">
                <x-lucide-headset class="w-5 h-5" />
                Ayuda
            </a>
        </div>
    </nav>

    <div class="mt-auto px-5 pb-4 text-[14px]">
        <div class="pb-2">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex items-center gap-3 w-full px-4 py-2 rounded-lg transition-all duration-200 text-gray-800 hover:bg-gray-100 hover:text-gray-900">
                    <x-lucide-log-out class="w-5 h-5" />
                    Cerrar sesión
                </button>
            </form>
        </div>

        {{-- Panel de Estado del Sistema --}}
        <div x-show="sidebarOpen" x-transition>
            <div x-data="systemStatus()" x-init="init()" class="system-status-container rounded-xl border border-[#E5E7EB] bg-white p-4 shadow-sm">
            {{-- Header --}}
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full shrink-0" :style="'background-color: ' + statusColor"></span>
                    <span class="text-xs font-semibold text-gray-900">Estado del sistema</span>
                </div>
                <button @click="verifySystem()" class="p-1 rounded hover:bg-gray-100 text text-gray-500 hover:text-[#7C3AED] transition" title="Actualizar estado">
                    <x-lucide-refresh-cw class="w-4 h-4" />
                </button>
            </div>

            {{-- Contenedor de estados --}}
            <div class="h-[60px] flex flex-col justify-center">
                <template x-if="status === 'operational'">
                    <div x-transition class="space-y-2">
                        <div class="flex items-center gap-2">
                            <x-lucide-check-circle class="w-4 h-4 text-green-500" />
                            <p class="text-sm font-medium text-gray-900">Inventario consistente</p>
                        </div>
                        <p class="text-[10px] text-gray-400">Última verificación: hace <span x-text="lastCheckTime"></span></p>
                    </div>
                </template>

                <template x-if="status === 'verifying'">
                    <div x-transition class="space-y-2">
                        <div class="flex items-center gap-2">
                            <x-lucide-refresh-cw class="w-4 h-4 text-[#7C3AED] animate-spin" />
                            <p class="text-sm font-medium text-gray-900">Verificando inventario...</p>
                        </div>
                        <div class="relative h-1.5 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-[#7C3AED] rounded-full transition-all duration-300" :style="'width: ' + progress + '%'"></div>
                        </div>
                    </div>
                </template>

                <template x-if="status === 'inconsistency'">
                    <div x-transition class="space-y-2">
                        <div class="flex items-center gap-2">
                            <x-lucide-triangle-alert class="w-4 h-4 text-yellow-500 justify-start" />
                            <p class="text-sm font-medium text-gray-900">Inconsistencia en inventario</p>
                        </div>
                    </div>
                </template>

                <template x-if="status === 'connection_error'">
                    <div x-transition class="space-y-2">
                        <div class="flex items-center gap-2">
                            <x-lucide-x-circle class="w-4 h-4 text-red-500" />
                            <p class="text-sm font-medium text-gray-900">Error de conexión</p>
                        </div>
                    </div>
                </template>

                <template x-if="status === 'verification_error'">
                    <div x-transition class="space-y-2">
                        <div class="flex items-center gap-2">
                            <x-lucide-x-circle class="w-4 h-4 text-red-500" />
                            <p class="text-sm font-medium text-gray-900">Error de verificación</p>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Info del Sistema --}}
            <div class="mt-3 pt-3 border-t border-gray-100 space-y-1">
                <p class="text-[10px] text-gray-500 flex justify-between">
                    <span class="text-gray-900 text-left">Style Geek Wear</span> · <span class="text-purple-700 text-right font-bold">v1.0.0</span>
                </p>
                <p class="text-[10px] text-gray-500 flex justify-between">
                    <span class="text-gray-900 text-left">Desarrollado por:</span> <span class="text-purple-700 text-right font-bold">Style Geek Wear</span>
                </p>
                <p class="text-[10px] text-gray-500 flex justify-between">
                    <span class="text-gray-900 text-left">Soporte:</span> <span class="text-purple-700 text-right font-bold">+51 999 999 999</span>
                </p>
            </div>
        </div>
    </div>
</aside>
