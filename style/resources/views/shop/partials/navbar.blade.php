<header x-data="{ mobileMenu: false }" class="fixed top-0 left-0 right-0 z-50 bg-shop-card shadow-sm w-full">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20 gap-2">
            <a href="{{ route('shop.home') }}" class="flex shrink-0 items-center gap-2">
                <img src="{{ asset('images/logo.png') }}" alt="Style Geek Wear" class="h-16 w-auto object-contain sm:h-20">
            </a>
            <nav class="hidden md:flex items-center gap-8">
                <a href="{{ route('shop.home') }}" class="nav-link relative px-3 py-2 text-sm font-medium group {{ request()->routeIs('shop.home') ? 'text-teal-500' : 'text-shop-dark hover:text-shop-purple' }}">
                    Inicio
                    <span class="absolute bottom-0 left-3 w-4/5 h-0.5 bg-teal-500 transition-transform duration-300 origin-left {{ request()->routeIs('shop.home') ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-100' }}"></span>
                </a>
                <a href="{{ route('shop.collections.index') }}" class="nav-link relative px-3 py-2 text-sm font-medium group {{ request()->routeIs('shop.collections.*') ? 'text-teal-500' : 'text-shop-dark hover:text-shop-purple' }}">
                    Colecciones
                    <span class="absolute bottom-0 left-3 w-4/5 h-0.5 bg-teal-500 transition-transform duration-300 origin-left {{ request()->routeIs('shop.collections.*') ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-100' }}"></span>
                </a>
                <a href="{{ route('shop.products.index') }}" class="nav-link relative px-3 py-2 text-sm font-medium group {{ request()->routeIs('shop.products.*') ? 'text-teal-500' : 'text-shop-dark hover:text-shop-purple' }}">
                    Tienda
                    <span class="absolute bottom-0 left-3 w-4/5 h-0.5 bg-teal-500 transition-transform duration-300 origin-left {{ request()->routeIs('shop.products.*') ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-100' }}"></span>
                </a>
                <a href="{{ route('shop.about') }}" class="nav-link relative px-3 py-2 text-sm font-medium group {{ request()->routeIs('shop.about') ? 'text-teal-500' : 'text-shop-dark hover:text-shop-purple' }}">
                    Nosotros
                    <span class="absolute bottom-0 left-3 w-4/5 h-0.5 bg-teal-500 transition-transform duration-300 origin-left {{ request()->routeIs('shop.about') ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-100' }}"></span>
                </a>
                <a href="{{ route('shop.contact') }}" class="nav-link relative px-3 py-2 text-sm font-medium group {{ request()->routeIs('shop.contact') ? 'text-teal-500' : 'text-shop-dark hover:text-shop-purple' }}">
                    Contacto
                    <span class="absolute bottom-0 left-3 w-4/5 h-0.5 bg-teal-500 transition-transform duration-300 origin-left {{ request()->routeIs('shop.contact') ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-100' }}"></span>
                </a>
            </nav>
            <div class="flex items-center gap-2 sm:gap-4">
                <div class="relative">
                    <button id="cart-toggle" class="text-shop-dark hover:text-shop-purple relative" aria-label="Ver carrito">
                        <x-lucide-shopping-cart class="h-6 w-6" />
                        <span id="cart-badge" class="absolute -top-1.5 -right-1.5 bg-shop-purple text-white text-[10px] font-bold w-4 h-4 rounded-full items-center justify-center hidden">0</span>
                    </button>
                    @include('shop.partials.cart-dropdown')
                </div>
                @auth('customer')
                    @php
                        $navCustomer = auth('customer')->user();
                        $navAvatar = $navCustomer->profile_photo ? asset($navCustomer->profile_photo) : null;
                        $navInitials = strtoupper(mb_substr(trim($navCustomer->first_name ?? ''), 0, 1).mb_substr(trim($navCustomer->last_name ?? ''), 0, 1));
                    @endphp
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open" class="inline-flex items-center gap-2 rounded-2xl border border-black bg-white py-1 pl-1 pr-3 text-sm font-semibold text-shop-dark transition hover:bg-slate-50" aria-haspopup="menu" x-bind:aria-expanded="open ? 'true' : 'false'">
                            @if($navAvatar)
                                <img src="{{ $navAvatar }}" alt="{{ $navCustomer->full_name }}" class="h-7 w-7 rounded-full object-cover ring-1 ring-slate-200">
                            @else
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-shop-dark text-[11px] font-bold text-white">{{ $navInitials ?: 'C' }}</span>
                            @endif
                            <span class="hidden max-w-28 truncate sm:inline">{{ $navCustomer->first_name }}</span>
                            <x-lucide-chevron-down class="h-4 w-4 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="open" x-cloak x-transition class="absolute right-0 top-full z-50 mt-2 w-52 overflow-hidden rounded-xl border border-gray-100 bg-white py-1 shadow-lg" role="menu">
                            <a href="{{ route('shop.account.dashboard') }}" class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-slate-600 transition hover:bg-shop-bg hover:text-shop-dark" role="menuitem"><x-lucide-circle-user-round class="h-4 w-4" /> Mi cuenta</a>
                            <a href="{{ route('shop.account.orders') }}" class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-slate-600 transition hover:bg-shop-bg hover:text-shop-dark" role="menuitem"><x-lucide-package class="h-4 w-4" /> Mis pedidos</a>
                            <a href="{{ route('shop.account.favorites') }}" class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-slate-600 transition hover:bg-shop-bg hover:text-shop-dark" role="menuitem"><x-lucide-heart class="h-4 w-4" /> Productos favoritos</a>
                            <a href="{{ route('shop.account.settings') }}" class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-slate-600 transition hover:bg-shop-bg hover:text-shop-dark" role="menuitem"><x-lucide-settings class="h-4 w-4" /> Configuración</a>
                            <div class="my-1 border-t border-slate-100"></div>
                            <form method="POST" action="{{ route('shop.account.logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-xs font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-600" role="menuitem"><x-lucide-log-out class="h-4 w-4" /> Cerrar sesión</button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="hidden items-center gap-2 sm:flex">
                        <a href="{{ route('shop.account.login') }}" id="shop-login-btn" class="relative inline-flex items-center justify-center bg-white text-black border border-black px-4 py-1 rounded-2xl text-sm font-semibold overflow-hidden transition-colors duration-300 hover:text-white">
                            <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                                <span id="shop-login-fill" class="w-full aspect-square bg-shop-purple rounded-full transition-transform duration-300 ease-out translate-y-full"></span>
                            </span>
                            <span id="shop-login-text" class="relative z-10 transition-colors duration-300">Iniciar sesión</span>
                        </a>
                        <a href="{{ route('shop.account.register') }}" id="shop-register-btn" class="relative inline-flex items-center justify-center bg-black text-white border border-black px-4 py-1 rounded-2xl text-sm font-semibold overflow-hidden transition-colors duration-300 hover:text-white">
                            <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                                <span id="shop-register-fill" class="w-full aspect-square bg-teal-500 rounded-full transition-transform duration-300 ease-out translate-y-full"></span>
                            </span>
                            <span id="shop-register-text" class="relative z-10 transition-colors duration-300">Registrarse</span>
                        </a>
                    </div>
                @endauth
                <button type="button" @click="mobileMenu = !mobileMenu" class="md:hidden -mr-1 inline-flex h-10 w-10 items-center justify-center rounded-xl text-shop-dark hover:bg-slate-100" aria-label="Abrir menú de navegación" :aria-expanded="mobileMenu ? 'true' : 'false'">
                    <x-lucide-menu class="h-6 w-6" x-show="!mobileMenu" />
                    <x-lucide-x class="h-6 w-6" x-show="mobileMenu" x-cloak />
                </button>
            </div>
        </div>

        {{-- Menú de navegación móvil --}}
        <div x-show="mobileMenu" x-cloak x-transition.opacity class="md:hidden border-t border-slate-100 pb-3">
            <nav class="flex flex-col py-1" @click="mobileMenu = false" aria-label="Menú principal">
                <a href="{{ route('shop.home') }}" class="rounded-lg px-3 py-3 text-sm font-semibold {{ request()->routeIs('shop.home') ? 'text-teal-500' : 'text-shop-dark hover:bg-slate-50' }}">Inicio</a>
                <a href="{{ route('shop.collections.index') }}" class="rounded-lg px-3 py-3 text-sm font-semibold {{ request()->routeIs('shop.collections.*') ? 'text-teal-500' : 'text-shop-dark hover:bg-slate-50' }}">Colecciones</a>
                <a href="{{ route('shop.products.index') }}" class="rounded-lg px-3 py-3 text-sm font-semibold {{ request()->routeIs('shop.products.*') ? 'text-teal-500' : 'text-shop-dark hover:bg-slate-50' }}">Tienda</a>
                <a href="{{ route('shop.about') }}" class="rounded-lg px-3 py-3 text-sm font-semibold {{ request()->routeIs('shop.about') ? 'text-teal-500' : 'text-shop-dark hover:bg-slate-50' }}">Nosotros</a>
                <a href="{{ route('shop.contact') }}" class="rounded-lg px-3 py-3 text-sm font-semibold {{ request()->routeIs('shop.contact') ? 'text-teal-500' : 'text-shop-dark hover:bg-slate-50' }}">Contacto</a>
                @guest('customer')
                    <div class="mt-2 flex flex-col gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ route('shop.account.login') }}" class="inline-flex items-center justify-center rounded-2xl border border-black bg-white px-4 py-2.5 text-sm font-semibold text-shop-dark">Iniciar sesión</a>
                        <a href="{{ route('shop.account.register') }}" class="inline-flex items-center justify-center rounded-2xl border border-black bg-black px-4 py-2.5 text-sm font-semibold text-white">Registrarse</a>
                    </div>
                @endguest
            </nav>
        </div>
    </div>
</header>
