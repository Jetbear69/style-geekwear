@extends('layouts.shop')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 md:py-14 lg:px-8">
        <div class="mx-auto mb-11">
            <h1 class="font-neue text-4xl font-black uppercase leading-[0.95] text-shop-dark sm:text-5xl md:text-6xl">Carrito</h1>
        </div>

        @if(session('cart_warning'))
            <div class="mx-auto mt-6 max-w-4xl rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 lg:max-w-7xl">
                <p class="font-bold">Ajustamos la cantidad</p>
                <p class="mt-1 text-xs leading-5">{{ session('cart_warning') }}</p>
            </div>
        @endif

        {{-- Stepper: Carrito → Checkout → Confirmación --}}
        <ol class="mx-auto mt-11 mb-11 flex max-w-4xl items-center gap-2 sm:gap-3" aria-label="Progreso de compra">
            <li class="flex items-center gap-2">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-shop-dark text-xs font-bold text-white" aria-current="step">1</span>
                <span class="text-xs font-bold uppercase tracking-wide text-shop-dark">Carrito</span>
            </li>
            <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
            <li class="flex items-center gap-2">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-slate-300 text-xs font-bold text-slate-400">2</span>
                <span class="text-xs font-bold uppercase tracking-wide text-slate-400">Checkout</span>
            </li>
            <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
            <li class="flex items-center gap-2">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-slate-300 text-xs font-bold text-slate-400">3</span>
                <span class="text-xs font-bold uppercase tracking-wide text-slate-400">Confirmación</span>
            </li>
        </ol>

        @if(count($items) === 0)
            <div class="mx-auto mt-8 max-w-4xl rounded-xl border border-gray-100 bg-white p-10 text-center shadow-sm sm:p-14">
                <span class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-full bg-shop-bg text-shop-dark"><x-lucide-shopping-cart class="h-6 w-6" /></span>
                <h2 class="mt-4 font-neue text-2xl font-black uppercase text-shop-dark">Tu carrito está vacío</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-gray-600">Explora el catálogo y encuentra tu próximo diseño favorito.</p>
                <a href="{{ route('shop.products.index') }}" id="cart-empty-cta" class="relative mt-6 inline-flex items-center justify-center overflow-hidden rounded-3xl border border-black bg-teal-500 px-8 py-3 text-sm font-semibold text-white transition-colors duration-300 hover:text-white">
                    <span class="absolute inset-0 flex items-center justify-center overflow-hidden"><span id="cart-empty-fill" class="aspect-square w-full rounded-full bg-shop-purple transition-transform duration-300 ease-out translate-y-full"></span></span>
                    <span class="relative z-10">Ver catálogo</span>
                </a>
            </div>
        @else
            <div class="mx-auto mt-8 flex max-w-4xl justify-start lg:max-w-7xl lg:justify-end">
                <a href="{{ route('shop.products.index') }}" class="group inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-shop-dark transition hover:text-purple-600 lg:w-[360px] lg:justify-left"><x-lucide-arrow-left class="h-4 w-4 text-shop-dark transition-transform duration-500 ease-out group-hover:-translate-x-1" /> Seguir comprando</a>
            </div>
            <div class="mx-auto mt-4 grid max-w-4xl grid-cols-1 items-start gap-6 lg:max-w-7xl lg:grid-cols-[minmax(0,1fr)_360px]">
                {{-- Lista de productos --}}
                <div class="space-y-4" id="cart-page-items">
                    @foreach($items as $row)
                        <article class="flex gap-4 rounded-xl border border-gray-100 bg-white p-4 shadow-sm sm:p-5" data-cart-key="{{ $row['key'] }}">
                            <a href="{{ route('shop.products.show', $row['slug']) }}" class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-white p-2 ring-1 ring-slate-100 sm:h-28 sm:w-28">
                                @if($row['image'])
                                    <img src="{{ $row['image'] }}" alt="{{ $row['name'] }}" class="h-full w-full object-contain">
                                @else
                                    <span class="flex h-full w-full items-center justify-center text-xs text-gray-400">Sin imagen</span>
                                @endif
                            </a>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ $row['collection'] }}</p>
                                        <a href="{{ route('shop.products.show', $row['slug']) }}" class="block truncate font-neue text-base font-black text-shop-dark">{{ $row['name'] }}</a>
                                        <p class="mt-1 text-xs text-slate-500">Talla: <span class="font-semibold text-shop-dark">{{ $row['size_name'] ?? '-' }}</span>@if(!is_null($row['max_stock']))@php $rowStock = (int) $row['max_stock']; $rowAvailable = max(0, $rowStock - (int) $row['quantity']); $rowMinStock = (int) ($row['min_stock'] ?? 0); $rowStockLabel = 'Stock disponible: '.$rowAvailable; $rowStockClass = $rowAvailable <= 0 ? 'text-red-600' : ($rowAvailable <= $rowMinStock ? 'text-amber-500' : 'text-emerald-600'); @endphp<span class="ml-1.5 font-semibold {{ $rowStockClass }}">· {{ $rowStockLabel }}</span>@endif</p>
                                    </div>
                                    <button type="button" class="cart-page-remove inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-red-400 hover:text-red-500" data-key="{{ $row['key'] }}" aria-label="Eliminar {{ $row['name'] }}"><x-lucide-trash-2 class="h-4 w-4" /></button>
                                </div>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                    <div class="inline-flex items-center rounded-full border border-slate-200" data-max-stock="{{ $row['max_stock'] ?? 99 }}">
                                        <button type="button" class="cart-page-qty flex h-8 w-8 items-center justify-center rounded-l-full text-shop-dark transition hover:bg-slate-50" data-action="decrease" data-key="{{ $row['key'] }}" aria-label="Disminuir cantidad"><x-lucide-minus class="h-3.5 w-3.5" /></button>
                                        <span class="flex h-8 w-10 items-center justify-center text-xs font-bold text-shop-dark" data-qty-display>{{ $row['quantity'] }}</span>
                                        <button type="button" class="cart-page-qty flex h-8 w-8 items-center justify-center rounded-r-full text-shop-dark transition hover:bg-slate-50" data-action="increase" data-key="{{ $row['key'] }}" aria-label="Aumentar cantidad"><x-lucide-plus class="h-3.5 w-3.5" /></button>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[11px] text-slate-400">S/ {{ number_format($row['price'], 2) }} c/u</p>
                                        <p class="font-neue text-lg font-black text-shop-dark" data-line-total>S/ {{ number_format($row['line_total'], 2) }}</p>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Resumen --}}
                <aside class="lg:sticky lg:top-24">
                    <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                        <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Resumen</h2>

                        {{-- Cupón primero: afecta el total --}}
                        <form method="POST" action="{{ route('cart.coupon') }}" class="mt-4" id="cart-coupon-form">
                            @csrf
                            <label for="cart-coupon" class="mb-1.5 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-shop-dark"><x-lucide-ticket-percent class="h-4 w-4 text-purple-600" /> Cupón de descuento</label>
                            <div class="flex gap-2">
                                <input type="text" id="cart-coupon" name="coupon" value="{{ $couponCode }}" maxlength="20" class="w-full rounded-xl border border-[#E5E7EB] bg-white px-3 py-2.5 text-sm uppercase text-shop-dark placeholder:text-slate-400 focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-500/15">
                                <button type="submit" class="shrink-0 rounded-xl border border-black bg-white px-4 text-xs font-bold text-shop-dark transition hover:bg-slate-50">Aplicar</button>
                            </div>
                            @if(session('coupon_error'))<p class="mt-1.5 text-xs font-medium text-red-500">{{ session('coupon_error') }}</p>@endif
                            @error('coupon')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
                            @if($couponCode)<p class="mt-1.5 text-xs font-medium text-teal-600">Cupón {{ $couponCode }} aplicado: 10% de descuento.</p>@endif
                        </form>

                        <dl class="mt-5 space-y-2.5 border-t border-slate-100 pt-4 text-sm">
                            <div class="flex items-center justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-semibold text-shop-dark" id="cart-page-subtotal">S/ {{ number_format($subtotal, 2) }}</dd></div>
                            <div class="flex items-center justify-between"><dt class="text-slate-500">Descuento @if($discount > 0)<span class="text-teal-600">({{ $couponCode }})</span>@endif</dt><dd class="font-semibold text-purple-600" id="cart-page-discount">− S/ {{ number_format($discount, 2) }}</dd></div>
                            <div class="flex items-center justify-between border-t border-slate-100 pt-3"><dt class="font-neue font-black uppercase text-shop-dark">Total</dt><dd class="font-neue text-xl font-black text-shop-dark" id="cart-page-total">S/ {{ number_format($total, 2) }}</dd></div>
                        </dl>

                        <a href="{{ route('cart.checkout') }}" id="cart-page-checkout" class="relative mt-5 inline-flex w-full items-center justify-center overflow-hidden rounded-3xl border border-black bg-black px-8 py-3 text-sm font-semibold text-white transition-colors duration-300 hover:text-white">
                            <span class="absolute inset-0 flex items-center justify-center overflow-hidden"><span id="cart-page-checkout-fill" class="aspect-square w-full rounded-full bg-teal-500 transition-transform duration-300 ease-out translate-y-full"></span></span>
                            <span class="relative z-10 inline-flex items-center gap-2"><x-lucide-lock class="h-4 w-4" /> Ir al checkout</span>
                        </a>
                        <div class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-xs leading-5 text-slate-500">
                            <p class="flex items-center gap-2"><x-lucide-truck class="h-4 w-4 shrink-0 text-shop-dark" /> Envíos a todo el Perú. Gratis desde S/ 120.</p>
                            <p class="flex items-center gap-2"><x-lucide-shield-check class="h-4 w-4 shrink-0 text-shop-dark" /> Pago 100% seguro y verificado.</p>
                        </div>
                    </div>
                </aside>
            </div>
            {{-- Vaciar carrito: acción secundaria bajo la lista, sin duplicar --}}
            <div class="mx-auto mt-6 flex max-w-4xl flex-wrap items-center justify-end gap-3 lg:max-w-7xl">
                <button type="button" id="cart-page-clear" class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-400 transition hover:text-red-500"><x-lucide-trash-2 class="h-4 w-4" /> Vaciar carrito</button>
            </div>
        @endif
    </div>

    @if($suggested->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pb-16 pt-16 sm:px-6 lg:px-8">
            <div class="mb-7 flex items-center justify-between gap-4">
                <h2 class="font-neue text-3xl font-black uppercase text-shop-dark md:text-5xl">Otros diseños para ti</h2>
                <a href="{{ route('shop.products.index') }}" class="font-neue text-md font-extrabold text-black transition-colors inline-flex items-center gap-1 group">
                    VER MÁS
                    <span class="relative inline-flex items-center">
                        <x-lucide-arrow-right class="w-6 h-6 text-teal-500 transition-transform duration-500 ease-out group-hover:-rotate-45" />
                    </span>
                </a>
            </div>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                @foreach($suggested as $product)
                    @include('shop.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif

    <section id="recently-viewed-section" class="mx-auto hidden max-w-7xl px-4 pt-16 pb-16 sm:px-6 lg:px-8">
        <div class="mb-7 flex items-center justify-between gap-4">
            <h2 class="font-neue text-3xl font-black uppercase text-shop-dark md:text-5xl">Recién vistos</h2>
        </div>
        <div id="recently-viewed-grid" class="grid grid-cols-2 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4"></div>
    </section>

    {{-- Beneficios --}}
    <section class="rounded-t-3xl bg-teal-500 text-shop-dark">
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-stretch md:grid-cols-3">
            <div class="relative flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-24 w-24 shrink-0" fill="currentColor" aria-hidden="true"><path d="M89.334 47.69 79.145 36.229a2.963 2.963 0 0 0-1.97-.885h-9.356v-6.467c0-3.053-2.1-5.537-4.681-5.537H31.866c-2.581 0-4.681 2.484-4.681 5.537v30.23c0 1.758 1.245 3.188 2.774 3.188h7.277c.563 2.495 2.794 4.365 5.457 4.365s4.893-1.87 5.457-4.365h17.669v-1h2v1h7.542c.563 2.495 2.794 4.365 5.457 4.365s4.894-1.87 5.457-4.365h1.089c1.453 0 2.636-1.183 2.636-2.636V49.441c0-.644-.236-1.266-.666-1.751ZM86.773 47.819H74.619a.463.463 0 0 1-.463-.462v-5.44c0-.255.208-.463.463-.463h6.495l5.659 6.365ZM42.693 64.66a3.598 3.598 0 1 1 0-7.197 3.598 3.598 0 0 1 0 7.197ZM48.232 60.295c-.376-2.724-2.713-4.831-5.539-4.831s-5.163 2.107-5.539 4.831h-7.195c-.366 0-.774-.487-.774-1.188v-30.23c0-1.95 1.203-3.537 2.681-3.537h31.272c1.479 0 2.681 1.587 2.681 3.537v22.065H38.095a1 1 0 1 0 0 2h27.724v7.353H48.232ZM80.817 64.66a3.598 3.598 0 1 1 0-7.197 3.598 3.598 0 0 1 0 7.197ZM87.364 60.295h-1.007c-.376-2.724-2.714-4.831-5.54-4.831s-5.163 2.107-5.539 4.831h-7.46V37.344h9.356c.182 0 .354.078.476.214l1.686 1.896h-4.717a2.463 2.463 0 0 0-2.463 2.463v5.44a2.462 2.462 0 0 0 2.463 2.462H88v9.84c0 .351-.285.636-.636.636Z"/><path d="M21.207 52.942H8.615a1 1 0 1 1 0-2h12.592a1 1 0 1 1 0 2ZM21.207 46.031H4.617a1 1 0 1 1 0-2h16.59a1 1 0 1 1 0 2ZM21.207 39.121H1a1 1 0 1 1 0-2h20.207a1 1 0 1 1 0 2Z"/></svg><div><h3 class="font-semibold uppercase font-neue">Envíos a todo el Perú</h3><p class="mt-1 text-sm font-semibold text-shop-dark/75">Recibe tu pedido en tu ciudad.</p></div>
                <span class="absolute bottom-0 left-1/2 h-px w-10 -translate-x-1/2 bg-shop-dark/15 md:bottom-auto md:left-auto md:right-0 md:top-1/2 md:h-8 md:w-px md:-translate-y-1/2 md:translate-x-0"></span>
            </div>
            <div class="relative flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-12 w-12 shrink-0" fill="currentColor" aria-hidden="true"><path d="M45 89.998c-.867 0-1.734-.137-2.559-.41C22.855 83.082 10.2 67.552 10.2 50.022V18.234c0-2.718 1.936-5.043 4.603-5.529 10.332-1.879 19.341-5.76 26.775-11.534 2.014-1.564 4.828-1.564 6.843 0 7.435 5.774 16.442 9.655 26.775 11.534 2.666.485 4.602 2.811 4.602 5.529v31.788c0 17.53-12.654 33.061-32.238 39.566-.826.273-1.693.41-2.56.41ZM15.519 16.641c-.764.139-1.318.809-1.318 1.593v31.788c0 15.776 11.58 29.817 29.5 35.77.837.279 1.76.277 2.6 0 17.919-5.952 29.498-19.993 29.498-35.77V18.234c0-.784-.555-1.455-1.318-1.593-10.972-1.996-20.564-6.138-28.512-12.31-.57-.441-1.366-.442-1.937 0-7.948 6.172-17.541 10.314-28.513 12.31Z"/><path d="M40.439 58.572c-.613 0-1.191-.281-1.571-.762l-9.121-11.572a2 2 0 1 1 3.142-2.476l7.55 9.58 16.672-21.152a2 2 0 1 1 3.141 2.476L42.01 57.811c-.379.48-.958.761-1.571.761Z"/></svg><div><h3 class="font-semibold uppercase font-neue">Pagos 100% seguros</h3><p class="mt-1 text-sm font-semibold text-shop-dark/75">Compra con confianza y protección.</p></div>
                <span class="absolute bottom-0 left-1/2 h-px w-10 -translate-x-1/2 bg-shop-dark/15 md:bottom-auto md:left-auto md:right-0 md:top-1/2 md:h-8 md:w-px md:-translate-y-1/2 md:translate-x-0"></span>
            </div>
            <div class="flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-12 w-12 shrink-0" fill="currentColor" stroke="currentColor" stroke-width="0.7" stroke-linejoin="round" aria-hidden="true">
                    <path d="M45 89.761c-2.41 0-4.82-.716-6.923-2.147-2.042-1.391-4.517-2.002-6.973-1.719-5.054.589-9.867-1.946-12.261-6.435-1.163-2.181-3.072-3.872-5.376-4.762-4.745-1.835-7.833-6.309-7.866-11.395-.016-2.471-.921-4.856-2.547-6.716-3.348-3.831-4.003-9.227-1.669-13.746 1.134-2.195 1.441-4.727.866-7.13-1.185-4.947.742-10.029 4.91-12.946 2.024-1.417 3.473-3.516 4.08-5.911 1.249-4.931 5.317-8.535 10.364-9.182 2.45-.314 4.709-1.499 6.359-3.337 3.398-3.786 8.675-5.087 13.444-3.314 2.315.861 4.866.861 7.181 0 4.769-1.772 10.046-.472 13.444 3.313 1.65 1.839 3.909 3.024 6.359 3.338 5.046.646 9.115 4.251 10.365 9.182.606 2.395 2.055 4.494 4.079 5.911 4.169 2.918 6.096 8 4.911 12.946-.576 2.403-.268 4.935.865 7.13 2.335 4.519 1.68 9.915-1.668 13.746-1.626 1.86-2.531 4.245-2.547 6.716-.033 5.086-3.12 9.56-7.866 11.394-2.303.891-4.213 2.583-5.376 4.763-2.392 4.489-7.211 7.019-12.26 6.435-2.45-.281-4.93.329-6.974 1.718-2.103 1.431-4.513 2.147-6.923 2.147ZM32.279 83.828c2.458 0 4.874.738 6.923 2.133 3.522 2.397 8.075 2.398 11.596 0 2.439-1.661 5.399-2.389 8.327-2.052 4.233.487 8.264-1.628 10.267-5.39 1.389-2.604 3.669-4.623 6.42-5.686 3.973-1.538 6.56-5.284 6.587-9.544.02-2.95 1.099-5.798 3.041-8.018 2.805-3.208 3.353-7.727 1.397-11.512-1.353-2.621-1.72-5.644-1.033-8.513.993-4.143-.621-8.399-4.112-10.843-2.417-1.692-4.147-4.198-4.872-7.058-1.047-4.13-4.454-7.148-8.68-7.69-2.926-.374-5.623-1.79-7.593-3.985-2.845-3.169-7.264-4.261-11.259-2.775-2.765 1.027-5.81 1.027-8.576 0-3.995-1.486-8.417-.394-11.263 2.777-1.97 2.196-4.667 3.611-7.593 3.985-4.226.542-7.634 3.56-8.68 7.69-.724 2.86-2.454 5.366-4.872 7.058-3.491 2.443-5.104 6.699-4.112 10.843.687 2.869.32 5.892-1.034 8.513-1.955 3.785-1.407 8.304 1.398 11.512 1.942 2.22 3.022 5.068 3.041 8.018.028 4.26 2.613 8.006 6.587 9.543 2.751 1.064 5.031 3.084 6.419 5.687 2.004 3.76 6.031 5.873 10.268 5.39.467-.056.936-.084 1.403-.084Z" />
                    <polygon points="26.39,25.22 29.46,26.81 28.86,23.4 31.32,20.97 27.89,20.5 26.34,17.41 24.83,20.52 21.41,21.04 23.9,23.43 23.34,26.85" />
                    <polygon points="63.66,24.98 66.74,26.56 66.13,23.16 68.59,20.73 65.17,20.25 63.61,17.16 62.1,20.27 58.68,20.79 61.18,23.19 60.61,26.6" />
                    <polygon points="26.39,71.2 29.46,72.8 28.86,69.39 31.32,66.96 27.89,66.48 26.34,63.39 24.83,66.5 21.41,67.02 23.9,69.42 23.34,72.83" />
                    <polygon points="63.66,70.96 66.74,72.55 66.13,69.14 68.59,66.72 65.17,66.24 63.61,63.15 62.1,66.26 58.68,66.78 61.18,69.18 60.61,72.59" />
                    <polygon points="45,19.49 49.43,21.82 48.58,16.89 52.17,13.4 47.22,12.68 45,8.19 42.78,12.68 37.83,13.4 41.42,16.89 40.57,21.82" />
                    <polygon points="45,79.48 49.43,81.81 48.58,76.87 52.17,73.38 47.22,72.66 45,68.17 42.78,72.66 37.83,73.38 41.42,76.87 40.57,81.81" />
                    <path d="M65.985 60.201H24.014c-8.384 0-15.204-6.82-15.204-15.204s6.82-15.204 15.204-15.204h41.971c8.384 0 15.205 6.82 15.205 15.204s-6.82 15.204-15.205 15.204ZM24.014 31.793c-7.281 0-13.205 5.924-13.205 13.205s5.924 13.204 13.205 13.204h41.971c7.281 0 13.205-5.923 13.205-13.204s-5.924-13.205-13.205-13.205H24.014Z" />
                    <path d="M22.019 54.591c-1.265 0-2.329-.423-3.192-1.269-.863-.846-1.295-1.921-1.295-3.224 0-1.303.433-2.377 1.301-3.224.867-.846 1.931-1.269 3.192-1.269 1.261 0 2.323.423 3.186 1.269.863.846 1.295 1.918 1.295 3.217 0 .771-.162 1.475-.484 2.112-.323.637-.769 1.156-1.338 1.558l1.948 2.263h-2.187l-1.295-1.571c-.384.092-.761.138-1.131.138Zm0-7.365c-.796 0-1.443.262-1.942.786-.499.523-.748 1.218-.748 2.086 0 .867.249 1.563.748 2.086.498.523 1.146.785 1.942.785.796 0 1.441-.262 1.935-.785.494-.523.741-1.221.741-2.093 0-.871-.247-1.566-.741-2.086-.494-.519-1.139-.779-1.935-.779Z" />
                    <path d="M28.429 51.135V45.73h1.772v5.405c0 .603.153 1.06.459 1.37.306.31.743.465 1.313.465.57 0 1.01-.154 1.32-.465.31-.309.465-.766.465-1.37V45.73h1.76v5.405c0 1.106-.348 1.958-1.043 2.558-.696.598-1.542.898-2.539.898s-1.831-.297-2.501-.892c-.67-.595-1.006-1.45-1.006-2.564Z" />
                    <path d="m43.624 54.503-.565-1.646H39.64l-.565 1.646h-1.873l3.105-8.798h2.099l3.092 8.798h-1.874Zm-3.519-3.004h2.501l-1.257-3.657-1.244 3.657Z" />
                    <path d="M47.231 45.73h1.772v7.428h2.815v1.344h-4.587V45.73Z" />
                    <path d="M53.515 54.503V45.73h1.772v8.773h-1.772Z" />
                    <path d="M57.16 47.088V45.73h6.497v1.358h-2.375v7.415h-1.759v-7.415H57.16Z" />
                    <path d="M69.501 54.503h-1.772v-3.017l-2.966-5.756h1.986l1.872 4.136 1.861-4.136h1.986l-2.967 5.756v3.017Z" />
                    <path d="M29.941 34.102h3.557c.896 0 1.602.218 2.118.654.515.436.773.989.773 1.659 0 .98-.57 1.638-1.709 1.973.578.084 1.041.333 1.389.748.348.415.521.895.521 1.439 0 .687-.26 1.242-.779 1.666-.519.423-1.223.635-2.111.635h-3.758v-8.774Zm1.772 1.357v2.275h1.596c.394 0 .706-.098.937-.295.23-.197.346-.475.346-.836 0-.36-.116-.641-.346-.842-.231-.201-.543-.302-.937-.302h-1.596Zm0 6.058h1.785c.393 0 .71-.107.948-.32.238-.214.358-.509.358-.886 0-.377-.122-.675-.364-.893-.243-.218-.562-.327-.955-.327h-1.772v2.426Z" />
                    <path d="M43.678 34.077v1.358h-3.293v2.3h2.916v1.358h-2.916v2.426h3.293v1.358h-5.065v-8.798h5.065Z" />
                    <path d="M48.831 35.396c-.351 0-.639.09-.861.27-.222.18-.333.43-.333.748 0 .318.082.568.245.748.163.18.379.318.647.414.268.097.561.183.88.258.318.076.637.168.956.277.318.109.611.243.88.402.267.159.483.391.647.698.163.306.245.677.245 1.112 0 .721-.287 1.341-.861 1.86-.574.519-1.337.779-2.287.779s-1.72-.224-2.306-.672c-.587-.448-.88-1.079-.88-1.892h1.885c.067.771.508 1.156 1.32 1.156.402 0 .72-.105.956-.314.234-.209.351-.488.351-.836 0-.348-.155-.622-.465-.823-.31-.201-.685-.352-1.125-.453-.44-.101-.883-.222-1.327-.364-.444-.143-.821-.392-1.131-.748-.31-.356-.465-.827-.465-1.414 0-.796.289-1.433.867-1.911.578-.477 1.321-.716 2.231-.716.909 0 1.64.207 2.193.622.554.415.855 1.046.905 1.892h-1.935c-.034-.335-.16-.601-.378-.798-.218-.197-.503-.296-.855-.296Z" />
                    <path d="M53.821 35.459v-1.358h6.497v1.358h-2.375v7.415h-1.759v-7.415h-2.363Z" />
                </svg>
                <div><h3 class="font-semibold uppercase font-neue">Diseños de Moda</h3><p class="mt-1 text-sm font-semibold text-shop-dark/75">Diseños únicos y de alta calidad.</p></div>
            </div>
        </div>
    </section>

    {{-- Modal confirmar vaciado --}}
    <div id="cart-clear-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="cart-clear-title">
            <h3 id="cart-clear-title" class="font-neue text-xl font-black uppercase text-shop-dark">Vaciar carrito</h3>
            <p class="mt-2 text-sm leading-6 text-gray-600">¿Seguro que quieres eliminar todos los productos? Esta acción no se puede deshacer.</p>
            <div class="mt-5 grid grid-cols-2 gap-2">
                <button type="button" id="cart-clear-cancel" class="rounded-3xl border border-black bg-white px-4 py-2.5 text-xs font-bold text-black transition hover:bg-slate-50">Cancelar</button>
                <button type="button" id="cart-clear-confirm" class="rounded-3xl border border-black bg-red-500 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-red-600">Sí, vaciar</button>
            </div>
        </div>
    </div>
@endsection
