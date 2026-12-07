@extends('layouts.shop')

@section('content')
    @php
        $accountNav = [
            ['route' => 'shop.account.dashboard', 'label' => 'Mi cuenta', 'icon' => 'circle-user-round', 'active' => request()->routeIs('shop.account.dashboard')],
            ['route' => 'shop.account.orders', 'label' => 'Mis pedidos', 'icon' => 'package', 'active' => request()->routeIs('shop.account.orders')],
            ['route' => 'shop.account.favorites', 'label' => 'Favoritos', 'icon' => 'heart', 'active' => request()->routeIs('shop.account.favorites')],
            ['route' => 'shop.account.recently-viewed', 'label' => 'Recién vistos', 'icon' => 'history', 'active' => request()->routeIs('shop.account.recently-viewed')],
        ];
        $accountNavBottom = [
            ['route' => 'shop.account.settings', 'label' => 'Configuración', 'icon' => 'settings', 'active' => request()->routeIs('shop.account.settings')],
        ];
    @endphp

    {{-- Título --}}
    <div class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 md:pt-14 lg:px-8">
        <h1 class="font-neue text-4xl font-black uppercase leading-[0.95] text-shop-dark sm:text-5xl md:text-6xl">@yield('account_title', 'Mi cuenta')</h1>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        {{-- Tabs móviles --}}
        <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 lg:hidden" aria-label="Secciones de mi cuenta">
            @foreach(array_merge($accountNav, $accountNavBottom) as $item)
                <a href="{{ route($item['route']) }}" @if($item['active']) aria-current="page" @endif class="shrink-0 rounded-full border px-4 py-2 text-xs font-bold transition {{ $item['active'] ? 'border-black bg-black text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-shop-dark hover:text-shop-dark' }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="mt-6 grid grid-cols-1 items-start gap-6 lg:mt-0 lg:grid-cols-[210px_minmax(0,1fr)]">
            {{-- Sidebar --}}
            <aside class="hidden rounded-2xl border border-gray-100 bg-white p-4 shadow-sm lg:sticky lg:top-24 lg:block" aria-label="Navegación de mi cuenta">
                <nav class="space-y-1">
                    @foreach($accountNav as $item)
                        <a href="{{ route($item['route']) }}" @if($item['active']) aria-current="page" @endif class="flex items-center gap-2.5 rounded-xl px-3 py-3 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-purple-500/40 {{ $item['active'] ? 'bg-purple-500/10 text-purple-700' : 'text-slate-600 hover:bg-slate-50 hover:text-shop-dark' }}">
                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="h-4 w-4 shrink-0" />
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
                <div class="my-3 border-t border-slate-100"></div>
                <nav class="space-y-1">
                    @foreach($accountNavBottom as $item)
                        <a href="{{ route($item['route']) }}" @if($item['active']) aria-current="page" @endif class="flex items-center gap-2.5 rounded-xl px-3 py-3 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-purple-500/40 {{ $item['active'] ? 'bg-purple-500/10 text-purple-700' : 'text-slate-600 hover:bg-slate-50 hover:text-shop-dark' }}">
                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="h-4 w-4 shrink-0" />
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                    <form method="POST" action="{{ route('shop.account.logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-3 text-left text-xs font-semibold text-slate-600 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-200">
                            <x-lucide-log-out class="h-4 w-4 shrink-0" />
                            Cerrar sesión
                        </button>
                    </form>
                </nav>
            </aside>

            <div class="min-w-0">
                @yield('account_content')
            </div>
        </div>
    </div>

    {{-- Franja teal de beneficios --}}
    @include('shop.partials.benefits-strip')

    {{-- Aviso de éxito --}}
    @if(session('status'))
        <div data-shop-toast role="status" class="pointer-events-none fixed right-4 top-24 z-[80] flex max-w-xs translate-x-4 items-start gap-2.5 rounded-xl border border-slate-200 bg-white p-3.5 opacity-0 shadow-lg transition duration-300">
            <x-lucide-check-circle-2 class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" />
            <p class="text-xs leading-5 text-shop-dark">{{ session('status') }}</p>
        </div>
    @endif
@endsection
