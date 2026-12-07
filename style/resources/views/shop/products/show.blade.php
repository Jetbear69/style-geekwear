@extends('layouts.shop')

@section('content')
    {{-- Green Stripe (Marquee) - KEPT UNCHANGED --}}
    <div class="marquee bg-black text-white py-3 overflow-hidden uppercase font-bold">
        <div class="whitespace-nowrap">
            <span class="inline-block animate-marquee">Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;</span>
            <span class="inline-block animate-marquee">Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;</span>
            <span class="inline-block animate-marquee">Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;</span>
            <span class="inline-block animate-marquee">Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;Envíos a todo el Perú&nbsp;&nbsp;&nbsp;·&nbsp;&nbsp;&nbsp;</span>
        </div>
    </div>

    {{-- Product Section --}}
    <div class="bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-20">
            @php
                $allImages = $product->images->sortBy('sort_order')->values();
                $mainImage = $product->primary_image ?: ($allImages->first()?->image_path);
                $colorMap = [
                    'Negro' => '#1F2937',
                    'Blanco' => '#FFFFFF',
                ];
                $selectedColorName = $product->color?->name ?? 'Negro';
                $selectedColorHex = $colorMap[$selectedColorName] ?? '#1F2937';
                $colorOptions = collect([$selectedColorName])->map(fn ($name) => [
                    'name' => $name,
                    'hex' => $colorMap[$name] ?? '#1F2937',
                    'selected' => true,
                ]);
                $defaultVariant = $sizeVariants->firstWhere('stock', '>', 0) ?? $sizeVariants->first();
                $maxStock = max(1, (int) ($defaultVariant['stock'] ?? 1));
                $hasOffer = $product->cost && $product->cost > $product->price;
            @endphp
            <div
                id="product-detail"
                class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-start"
                data-max-stock="{{ $maxStock }}"
                data-min-stock="{{ (int) ($defaultVariant['minimum_stock'] ?? 0) }}"
                data-default-size-id="{{ $defaultVariant['size_id'] ?? '' }}"
                data-product-id="{{ $product->id }}"
                data-product-name="{{ $product->name }}"
                data-product-slug="{{ $product->slug }}"
                data-product-price="S/ {{ number_format($product->price, 2) }}"
                data-product-image="{{ $mainImage ? asset('storage/' . $mainImage) : '' }}"
                data-product-collection="{{ $product->collection?->name ?? 'General' }}"
            >
                {{-- Galería --}}
                <div>
                    <div class="flex gap-4">
                    @if($allImages->count() > 0)
                        <div class="hidden sm:flex flex-col gap-3" id="product-thumbnails">
                            @foreach($allImages as $index => $img)
                                <button type="button"
                                    class="thumbnail-btn h-20 w-20 overflow-hidden rounded-xl border bg-gray-50 transition-all {{ $index === 0 ? 'border-gray-500' : 'border-transparent hover:border-teal-500' }}"
                                    data-index="{{ $index }}"
                                    data-src="{{ asset('storage/' . $img->image_path) }}"
                                    aria-label="Ver imagen {{ $index + 1 }}">
                                    <img src="{{ asset('storage/' . $img->image_path) }}" alt="{{ $product->name }} {{ $index + 1 }}" class="h-full w-full object-contain">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="relative group flex-1">
                        <div class="flex min-h-[320px] lg:min-h-[520px] w-full items-center justify-center overflow-hidden rounded-2xl border border-gray-500 bg-white p-6">
                            @if($mainImage)
                                <img id="product-main-image" src="{{ asset('storage/' . $mainImage) }}" alt="{{ $product->name }}" class="max-h-[420px] lg:max-h-[520px] w-auto max-w-full object-contain">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-gray-400">
                                    Sin imagen
                                </div>
                            @endif
                        </div>

                        @if($allImages->count() > 1)
                            <button type="button" id="gallery-prev" class="absolute left-3 top-1/2 -translate-y-1/2 rounded-full bg-white/90 p-2 shadow-sm opacity-100 transition-opacity sm:opacity-0 sm:group-hover:opacity-100 hover:bg-white" aria-label="Imagen anterior">
                                <x-lucide-chevron-left class="h-5 w-5 text-gray-700" />
                            </button>
                            <button type="button" id="gallery-next" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full bg-white/90 p-2 shadow-sm opacity-100 transition-opacity sm:opacity-0 sm:group-hover:opacity-100 hover:bg-white" aria-label="Imagen siguiente">
                                <x-lucide-chevron-right class="h-5 w-5 text-gray-700" />
                            </button>
                        @endif

                        <button type="button" id="gallery-wishlist" data-product-id="{{ $product->id }}" class="absolute left-3 top-3 rounded-full bg-gray-100 p-2 shadow-sm transition-colors hover:bg-gray-200" aria-label="Agregar a lista de deseos" aria-pressed="false">
                            <x-lucide-heart class="h-5 w-5 text-gray-700" />
                        </button>
                        <button type="button" id="gallery-zoom" class="absolute right-3 top-3 rounded-full bg-gray-100 p-2 shadow-sm transition-colors hover:bg-gray-200" aria-label="Zoom">
                            <x-lucide-zoom-in class="h-5 w-5 text-gray-700" />
                        </button>
                    </div>
                    </div>
                </div>
                <div class="space-y-5">
                    <div class="flex items-center justify-between gap-3">
                        @if($product->collection)
                            <a href="{{ route('shop.products.index', ['collection' => $product->collection->slug]) }}"
                               class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3.5 py-1.5 text-xs font-semibold text-gray-700 transition-colors hover:bg-gray-200">
                                {{ $product->collection->name }}
                            </a>
                        @else
                            <span></span>
                        @endif
                        <div class="flex items-center gap-2">
                            @if($previousProduct)
                                <a href="{{ route('shop.products.show', $previousProduct->slug) }}" class="flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-600 transition-colors hover:border-shop-dark hover:text-shop-dark" aria-label="Producto anterior">
                                    <x-lucide-chevron-left class="h-4 w-4" />
                                </a>
                            @else
                                <span class="flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-full border border-gray-100 bg-gray-50 text-gray-300" aria-hidden="true">
                                    <x-lucide-chevron-left class="h-4 w-4" />
                                </span>
                            @endif
                            @if($nextProduct)
                                <a href="{{ route('shop.products.show', $nextProduct->slug) }}" class="flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-600 transition-colors hover:border-shop-dark hover:text-shop-dark" aria-label="Producto siguiente">
                                    <x-lucide-chevron-right class="h-4 w-4" />
                                </a>
                            @else
                                <span class="flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-full border border-gray-100 bg-gray-50 text-gray-300" aria-hidden="true">
                                    <x-lucide-chevron-right class="h-4 w-4" />
                                </span>
                            @endif
                        </div>
                    </div>

                    <h1 class="font-neue text-4xl font-black text-shop-dark lg:text-5xl">{{ $product->name }}</h1>

                    <div class="flex items-baseline gap-3">
                        <span class="font-semibold text-3xl text-shop-dark">S/. {{ number_format($product->price, 2) }}</span>
                        @if($hasOffer)
                            <span class="text-lg text-gray-400 line-through">S/. {{ number_format($product->cost, 2) }}</span>
                        @endif
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-shop-dark">Color: <span class="font-normal text-gray-600">{{ $selectedColorName }}</span></p>
                        <div class="mt-2 flex items-center gap-2">
                            @foreach($colorOptions as $colorOption)
                                <button type="button"
                                    class="color-btn flex h-9 w-9 items-center justify-center rounded-full border-2 transition-all {{ $colorOption['selected'] ? 'border-purple-500' : 'border-gray-300 hover:border-gray-500' }}"
                                    style="background-color: {{ $colorOption['hex'] }}"
                                    data-color="{{ $colorOption['name'] }}"
                                    aria-label="Color {{ $colorOption['name'] }}"
                                    aria-pressed="{{ $colorOption['selected'] ? 'true' : 'false' }}">
                                    @if($colorOption['selected'])
                                        <x-lucide-check class="h-4 w-4 {{ $colorOption['name'] === 'Blanco' ? 'text-gray-700' : 'text-white' }}" />
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-shop-dark">Talla</p>
                            <button type="button" data-open-size-guide class="text-xs font-medium text-gray-500 underline underline-offset-2 hover:text-shop-dark">Guía de tallas</button>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @forelse($sizeVariants as $variant)
                                <button type="button"
                                    class="size-btn h-10 min-w-12 rounded-2xl border px-4 text-sm font-semibold transition-all {{ ($defaultVariant['size_id'] ?? null) === $variant['size_id'] ? 'border-black bg-black text-white' : 'border-gray-800 bg-white text-gray-800 hover:border-black' }} {{ $variant['stock'] <= 0 ? 'cursor-not-allowed opacity-40' : '' }}"
                                    data-size-id="{{ $variant['size_id'] }}"
                                    data-stock="{{ $variant['stock'] }}"
                                    data-min-stock="{{ $variant['minimum_stock'] }}"
                                    @disabled($variant['stock'] <= 0)>
                                    {{ $variant['name'] }}
                                </button>
                            @empty
                                <span class="text-sm text-gray-400">Sin tallas disponibles</span>
                            @endforelse
                        </div>
                        <p id="size-stock-message" class="mt-2 text-xs text-gray-500"></p>
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-shop-dark">Cantidad</p>
                        <div class="mt-2 inline-flex items-center rounded-full border border-slate-200">
                            <button type="button" id="qty-decrease" class="flex h-10 w-10 items-center justify-center rounded-l-full text-shop-dark transition hover:bg-slate-50" aria-label="Disminuir cantidad">
                                <x-lucide-minus class="h-4 w-4" />
                            </button>
                            <span id="qty-display" class="flex h-10 w-12 items-center justify-center text-xs font-bold text-shop-dark">1</span>
                            <button type="button" id="qty-increase" class="flex h-10 w-10 items-center justify-center rounded-r-full text-shop-dark transition hover:bg-slate-50" aria-label="Aumentar cantidad">
                                <x-lucide-plus class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div class="space-y-3 pt-1">
                        <form action="{{ route('cart.add', $product->slug) }}" method="POST" class="cart-add-form m-0" id="product-add-form">
                            @csrf
                            <input type="hidden" name="size" id="product-size-input" value="{{ $defaultVariant['size_id'] ?? '' }}">
                            <input type="hidden" name="quantity" id="product-qty-input" value="1">
                            <button type="submit" class="product-fill-btn relative flex w-full items-center justify-center gap-2 overflow-hidden rounded-3xl border border-black bg-white px-4 py-3 text-sm font-semibold text-black transition-colors duration-300 hover:text-white" data-fill-class="bg-shop-purple" @disabled(empty($sizeVariants) || $maxStock <= 0)>
                                <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                                    <span class="product-fill-circle aspect-square w-full rounded-full bg-shop-purple transition-transform duration-300 ease-out translate-y-full"></span>
                                </span>
                                <x-lucide-shopping-cart class="relative z-10 h-4 w-4 transition-colors duration-300" />
                                <span class="relative z-10 transition-colors duration-300">Agregar al carrito</span>
                            </button>
                        </form>
                        <form action="{{ route('cart.add', $product->slug) }}" method="POST" class="cart-buy-now-form m-0">
                            @csrf
                            <input type="hidden" name="buy_now" value="1">
                            <input type="hidden" name="size" class="buy-now-size-input" value="{{ $defaultVariant['size_id'] ?? '' }}">
                            <input type="hidden" name="quantity" class="buy-now-qty-input" value="1">
                            <button type="submit" class="product-fill-btn relative flex w-full items-center justify-center gap-2 overflow-hidden rounded-3xl border border-black bg-black px-4 py-3 text-sm font-semibold text-white transition-colors duration-300 hover:text-white" data-fill-class="bg-teal-500" @disabled(empty($sizeVariants) || $maxStock <= 0)>
                                <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                                    <span class="product-fill-circle aspect-square w-full rounded-full bg-teal-500 transition-transform duration-300 ease-out translate-y-full"></span>
                                </span>
                                <x-lucide-zap class="relative z-10 h-4 w-4 transition-colors duration-300" />
                                <span class="relative z-10 transition-colors duration-300">Comprar ahora</span>
                            </button>
                        </form>
                    </div>

                    <div class="space-y-3 border-t border-gray-100 pt-5 text-sm text-gray-700">
                        <div class="flex items-start gap-3">
                            <x-lucide-truck class="mt-0.5 h-5 w-5 shrink-0 text-gray-800" />
                            <p>Entregas por courier a Lima en 3 días hábiles y a provincia en 7 días hábiles.</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <x-lucide-send class="mt-0.5 h-5 w-5 shrink-0 text-gray-800" />
                            <p>Envío express desde S/.15 soles. Gratis en pedidos desde S/.120 soles.</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <x-lucide-shield-check class="mt-0.5 h-5 w-5 shrink-0 text-gray-800" />
                            <p>Pago 100% seguro y verificado.</p>
                        </div>
                        @php
                            $shareUrl = urlencode(url()->current());
                            $shareText = urlencode($product->name);
                        @endphp
                        <div class="flex items-center gap-3 pt-1">
                            <span class="inline-flex items-center gap-2 text-sm font-semibold text-shop-dark">
                                <x-lucide-share-2 class="h-4 w-4" />
                                Compartir:
                            </span>
                            <span class="inline-flex items-center gap-2 text-gray-700">
                                <a href="https://x.com/share?url={{ $shareUrl }}&text={{ $shareText }}" target="_blank" rel="noopener" aria-label="Compartir en X" class="transition-colors hover:text-shop-dark">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path></svg>
                                </a>
                                <a href="https://www.facebook.com/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener" aria-label="Compartir en Facebook" class="transition-colors hover:text-shop-dark">
                                    <svg viewBox="0 0 32 32" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M 19.253906 2 C 15.311906 2 13 4.0821719 13 8.8261719 L 13 13 L 8 13 L 8 18 L 13 18 L 13 30 L 18 30 L 18 18 L 22 18 L 23 13 L 18 13 L 18 9.671875 C 18 7.884875 18.582766 7 20.259766 7 L 23 7 L 23 2.2050781 C 22.526 2.1410781 21.144906 2 19.253906 2 z"></path></svg>
                                </a>
                                <a href="https://telegram.me/share/?url={{ $shareUrl }}&text={{ $shareText }}" target="_blank" rel="noopener" aria-label="Compartir en Telegram" class="transition-colors hover:text-shop-dark">
                                    <svg viewBox="0 0 50 50" width="17" height="17" fill="currentColor" aria-hidden="true"><path d="M25,2c12.703,0,23,10.297,23,23S37.703,48,25,48S2,37.703,2,25S12.297,2,25,2z M32.934,34.375 c0.423-1.298,2.405-14.234,2.65-16.783c0.074-0.772-0.17-1.285-0.648-1.514c-0.578-0.278-1.434-0.139-2.427,0.219 c-1.362,0.491-18.774,7.884-19.78,8.312c-0.954,0.405-1.856,0.847-1.856,1.487c0,0.45,0.267,0.703,1.003,0.966 c0.766,0.273,2.695,0.858,3.834,1.172c1.097,0.303,2.346,0.04,3.046-0.395c0.742-0.461,9.305-6.191,9.92-6.693 c0.614-0.502,1.104,0.141,0.602,0.644c-0.502,0.502-6.38,6.207-7.155,6.997c-0.941,0.959-0.273,1.953,0.358,2.351 c0.721,0.454,5.906,3.932,6.687,4.49c0.781,0.558,1.573,0.811,2.298,0.811C32.191,36.439,32.573,35.484,32.934,34.375z"></path></svg>
                                </a>
                                <a href="https://api.whatsapp.com/send?text={{ $shareText }}%20{{ $shareUrl }}" target="_blank" rel="noopener" aria-label="Compartir en WhatsApp" class="transition-colors hover:text-shop-dark">
                                    <svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor" aria-hidden="true"><path d="M 12.011719 2 C 6.5057187 2 2.0234844 6.478375 2.0214844 11.984375 C 2.0204844 13.744375 2.4814687 15.462563 3.3554688 16.976562 L 2 22 L 7.2324219 20.763672 C 8.6914219 21.559672 10.333859 21.977516 12.005859 21.978516 L 12.009766 21.978516 C 17.514766 21.978516 21.995047 17.499141 21.998047 11.994141 C 22.000047 9.3251406 20.962172 6.8157344 19.076172 4.9277344 C 17.190172 3.0407344 14.683719 2.001 12.011719 2 z M 12.009766 4 C 14.145766 4.001 16.153109 4.8337969 17.662109 6.3417969 C 19.171109 7.8517969 20.000047 9.8581875 19.998047 11.992188 C 19.996047 16.396187 16.413812 19.978516 12.007812 19.978516 C 10.674812 19.977516 9.3544062 19.642812 8.1914062 19.007812 L 7.5175781 18.640625 L 6.7734375 18.816406 L 4.8046875 19.28125 L 5.2851562 17.496094 L 5.5019531 16.695312 L 5.0878906 15.976562 C 4.3898906 14.768562 4.0204844 13.387375 4.0214844 11.984375 C 4.0234844 7.582375 7.6067656 4 12.009766 4 z M 8.4765625 7.375 C 8.3095625 7.375 8.0395469 7.4375 7.8105469 7.6875 C 7.5815469 7.9365 6.9355469 8.5395781 6.9355469 9.7675781 C 6.9355469 10.995578 7.8300781 12.182609 7.9550781 12.349609 C 8.0790781 12.515609 9.68175 15.115234 12.21875 16.115234 C 14.32675 16.946234 14.754891 16.782234 15.212891 16.740234 C 15.670891 16.699234 16.690438 16.137687 16.898438 15.554688 C 17.106437 14.971687 17.106922 14.470187 17.044922 14.367188 C 16.982922 14.263188 16.816406 14.201172 16.566406 14.076172 C 16.317406 13.951172 15.090328 13.348625 14.861328 13.265625 C 14.632328 13.182625 14.464828 13.140625 14.298828 13.390625 C 14.132828 13.640625 13.655766 14.201187 13.509766 14.367188 C 13.363766 14.534188 13.21875 14.556641 12.96875 14.431641 C 12.71875 14.305641 11.914938 14.041406 10.960938 13.191406 C 10.218937 12.530406 9.7182656 11.714844 9.5722656 11.464844 C 9.4272656 11.215844 9.5585938 11.079078 9.6835938 10.955078 C 9.7955938 10.843078 9.9316406 10.663578 10.056641 10.517578 C 10.180641 10.371578 10.223641 10.267562 10.306641 10.101562 C 10.389641 9.9355625 10.347156 9.7890625 10.285156 9.6640625 C 10.223156 9.5390625 9.737625 8.3065 9.515625 7.8125 C 9.328625 7.3975 9.131125 7.3878594 8.953125 7.3808594 C 8.808125 7.3748594 8.6425625 7.375 8.4765625 7.375 z"></path></svg>
                                </a>
                                <a href="mailto:?subject={{ $shareText }}&body={{ $shareText }}%20{{ $shareUrl }}" aria-label="Compartir por correo" class="transition-colors hover:text-shop-dark">
                                    <svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor" aria-hidden="true"><path d="M19,4H5A3,3,0,0,0,2,7V17a3,3,0,0,0,3,3H19a3,3,0,0,0,3-3V7A3,3,0,0,0,19,4ZM5,6H19a1,1,0,0,1,1,1l-8,4.88L4,7A1,1,0,0,1,5,6ZM20,17a1,1,0,0,1-1,1H5a1,1,0,0,1-1-1V9.28l7.48,4.57a1,1,0,0,0,1,0L20,9.28Z"></path></svg>
                                </a>
                            </span>
                        </div>
                    </div>
                </div>
                {{-- Tabs (debajo de la info en móvil) --}}
                <div class="pt-8 lg:col-span-2">
                    <div class="flex gap-8 border-b border-gray-200">
                        <button type="button" class="tab-btn border-b-2 border-teal-500 pb-4 text-sm font-semibold" data-tab="descripcion">
                            Descripción
                        </button>
                        <button type="button" class="tab-btn pb-4 text-sm font-medium text-gray-500 transition-colors hover:text-shop-dark" data-tab="detalles">
                            Detalles
                        </button>
                        <button type="button" class="tab-btn pb-4 text-sm font-medium text-gray-500 transition-colors hover:text-shop-dark" data-tab="cuidados">
                            Cuidados
                        </button>
                    </div>

                    <div class="min-h-[240px] py-6 pb-10">
                        <div class="tab-panel" data-panel="descripcion">
                            @if($product->short_description)
                                <p class="text-sm leading-relaxed text-gray-700">{{ $product->short_description }}</p>
                            @else
                                <p class="text-sm text-gray-400">No hay descripción disponible para este producto.</p>
                            @endif
                            @if($product->collection)
                                <p class="mt-3 text-sm leading-relaxed text-gray-700">Pertenece a la colección {{ $product->collection->name }}.</p>
                            @endif
                        </div>

                        <div class="tab-panel hidden" data-panel="detalles">
                            <ul class="space-y-3">
                                <li class="flex items-start gap-2 text-sm text-gray-700">
                                    <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" />
                                    <span>SKU: {{ $product->sku }}</span>
                                </li>
                                <li class="flex items-start gap-2 text-sm text-gray-700">
                                    <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" />
                                    <span>Color disponible: {{ $selectedColorName }}</span>
                                </li>
                                <li class="flex items-start gap-2 text-sm text-gray-700">
                                    <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" />
                                    <span>Tallas disponibles: {{ $sizeVariants->where('stock', '>', 0)->pluck('name')->implode(', ') ?: 'Sin stock disponible' }}</span>
                                </li>
                                <li class="flex items-start gap-2 text-sm text-gray-700">
                                    <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0 text-teal-500" />
                                    <span>Envíos a todo Perú</span>
                                </li>
                            </ul>
                        </div>

                        <div class="tab-panel hidden" data-panel="cuidados">
                            <ul class="space-y-3">
                                <li class="flex items-start gap-2 text-sm text-gray-700">
                                    <x-lucide-circle-alert class="mt-0.5 h-4 w-4 shrink-0 text-purple-500" />
                                    <span>Lavar del revés con agua fría para proteger el estampado.</span>
                                </li>
                                <li class="flex items-start gap-2 text-sm text-gray-700">
                                    <x-lucide-circle-alert class="mt-0.5 h-4 w-4 shrink-0 text-purple-500" />
                                    <span>No usar blanqueador ni suavizante sobre la prenda.</span>
                                </li>
                                <li class="flex items-start gap-2 text-sm text-gray-700">
                                    <x-lucide-circle-alert class="mt-0.5 h-4 w-4 shrink-0 text-purple-500" />
                                    <span>Planchar a baja temperatura y sin pasar directamente sobre el estampado.</span>
                                </li>
                                <li class="flex items-start gap-2 text-sm text-gray-700">
                                    <x-lucide-circle-alert class="mt-0.5 h-4 w-4 shrink-0 text-purple-500" />
                                    <span>Secar en sombra y evitar la secadora.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Sección Productos Relacionados --}}
    <section class="mx-auto max-w-7xl px-4 pt-16 pb-16 sm:px-6 lg:px-8">
        <div class="mb-7 flex items-center justify-between gap-4">
            <h2 class="font-neue text-3xl font-black text-shop-dark sm:text-4xl md:text-5xl lg:text-6xl">OTROS DISEÑOS PARA TI</h2>
            @if($relatedProducts->isNotEmpty())
                <a href="{{ route('shop.products.index') }}" class="font-neue text-md font-extrabold text-black transition-colors inline-flex items-center gap-1 group">
                    VER MÁS
                    <span class="relative inline-flex items-center">
                        <x-lucide-arrow-right class="w-6 h-6 text-teal-500 transition-transform duration-500 ease-out group-hover:-rotate-45" />
                    </span>
                </a>
            @endif
        </div>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
            @forelse($relatedProducts as $related)
                @include('shop.partials.product-card', ['product' => $related])
            @empty
                <p class="col-span-full text-center text-sm text-gray-500">No hay productos relacionados.</p>
            @endforelse
        </div>
    </section>

    <section id="recently-viewed-section" class="mx-auto hidden max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <div class="mb-7 flex items-center justify-between gap-4">
            <h2 class="font-neue text-3xl font-black text-shop-dark md:text-5xl">Recién vistos</h2>
        </div>
        <div id="recently-viewed-grid" class="grid grid-cols-2 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4"></div>
    </section>

    <div id="product-sticky-bar" class="pointer-events-none fixed inset-x-0 bottom-4 z-40 hidden justify-center px-4 opacity-0 transition-all duration-300 translate-y-4">
        <div class="pointer-events-auto flex w-full max-w-2xl items-center gap-3 rounded-3xl border border-gray-200 bg-white/95 px-4 py-3 shadow-lg backdrop-blur">
            @if($mainImage)
                <img src="{{ asset('storage/' . $mainImage) }}" alt="{{ $product->name }}" class="h-16 w-16 shrink-0 rounded-xl border border-gray-200 bg-white object-contain p-1">
            @endif
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-shop-dark">{{ $product->name }}</p>
                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-gray-500">
                    <span id="sticky-size-label">Talla {{ $defaultVariant['name'] ?? '—' }}</span>
                    <span aria-hidden="true">·</span>
                    <span class="font-bold text-shop-dark">S/ {{ number_format($product->price, 2) }}</span>
                </p>
                <div class="mt-1.5 inline-flex items-center rounded-full border border-slate-200">
                    <button type="button" id="sticky-qty-decrease" class="flex h-7 w-7 items-center justify-center rounded-l-full text-shop-dark transition hover:bg-slate-50" aria-label="Disminuir cantidad">
                        <x-lucide-minus class="h-3.5 w-3.5" />
                    </button>
                    <span id="sticky-qty-display" class="flex h-7 w-9 items-center justify-center text-xs font-bold text-shop-dark">1</span>
                    <button type="button" id="sticky-qty-increase" class="flex h-7 w-7 items-center justify-center rounded-r-full text-shop-dark transition hover:bg-slate-50" aria-label="Aumentar cantidad">
                        <x-lucide-plus class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
            <form action="{{ route('cart.add', $product->slug) }}" method="POST" class="cart-add-form m-0 hidden sm:block">
                @csrf
                <input type="hidden" name="size" class="sticky-size-input" value="{{ $defaultVariant['size_id'] ?? '' }}">
                <input type="hidden" name="quantity" class="sticky-qty-input" value="1">
                <button type="submit" class="product-fill-btn relative inline-flex items-center justify-center gap-2 overflow-hidden rounded-3xl border border-black bg-white px-5 py-2.5 text-sm font-semibold text-black transition-colors duration-300 hover:text-white" @disabled(empty($sizeVariants) || $maxStock <= 0)>
                    <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                        <span class="product-fill-circle aspect-square w-full rounded-full bg-shop-purple transition-transform duration-300 ease-out translate-y-full"></span>
                    </span>
                    <x-lucide-shopping-cart class="relative z-10 h-4 w-4 transition-colors duration-300" />
                    <span class="relative z-10 transition-colors duration-300">Agregar</span>
                </button>
            </form>
            <form action="{{ route('cart.add', $product->slug) }}" method="POST" class="cart-buy-now-form m-0">
                @csrf
                <input type="hidden" name="buy_now" value="1">
                <input type="hidden" name="size" class="sticky-size-input buy-now-size-input" value="{{ $defaultVariant['size_id'] ?? '' }}">
                <input type="hidden" name="quantity" class="sticky-qty-input buy-now-qty-input" value="1">
                <button type="submit" class="product-fill-btn relative inline-flex items-center justify-center gap-2 overflow-hidden rounded-3xl border border-black bg-black px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-300 hover:text-white" @disabled(empty($sizeVariants) || $maxStock <= 0)>
                    <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                        <span class="product-fill-circle aspect-square w-full rounded-full bg-teal-500 transition-transform duration-300 ease-out translate-y-full"></span>
                    </span>
                    <x-lucide-zap class="relative z-10 h-3.5 w-3.5 transition-colors duration-300" />
                    <span class="relative z-10 transition-colors duration-300">Comprar</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Sección de Beneficios --}}
   <section class="bg-teal-500 text-shop-dark rounded-t-3xl">
        <div class="max-w-7xl mx-auto grid grid-cols-1 items-stretch md:grid-cols-3">
            <div class="relative flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-24 w-24 shrink-0" fill="currentColor" aria-hidden="true">
                    <path d="M89.334 47.69 79.145 36.229a2.963 2.963 0 0 0-1.97-.885h-9.356v-6.467c0-3.053-2.1-5.537-4.681-5.537H31.866c-2.581 0-4.681 2.484-4.681 5.537v30.23c0 1.758 1.245 3.188 2.774 3.188h7.277c.563 2.495 2.794 4.365 5.457 4.365s4.893-1.87 5.457-4.365h17.669v-1h2v1h7.542c.563 2.495 2.794 4.365 5.457 4.365s4.894-1.87 5.457-4.365h1.089c1.453 0 2.636-1.183 2.636-2.636V49.441c0-.644-.236-1.266-.666-1.751ZM86.773 47.819H74.619a.463.463 0 0 1-.463-.462v-5.44c0-.255.208-.463.463-.463h6.495l5.659 6.365ZM42.693 64.66a3.598 3.598 0 1 1 0-7.197 3.598 3.598 0 0 1 0 7.197ZM48.232 60.295c-.376-2.724-2.713-4.831-5.539-4.831s-5.163 2.107-5.539 4.831h-7.195c-.366 0-.774-.487-.774-1.188v-30.23c0-1.95 1.203-3.537 2.681-3.537h31.272c1.479 0 2.681 1.587 2.681 3.537v22.065H38.095a1 1 0 1 0 0 2h27.724v7.353H48.232ZM80.817 64.66a3.598 3.598 0 1 1 0-7.197 3.598 3.598 0 0 1 0 7.197ZM87.364 60.295h-1.007c-.376-2.724-2.714-4.831-5.54-4.831s-5.163 2.107-5.539 4.831h-7.46V37.344h9.356c.182 0 .354.078.476.214l1.686 1.896h-4.717a2.463 2.463 0 0 0-2.463 2.463v5.44a2.462 2.462 0 0 0 2.463 2.462H88v9.84c0 .351-.285.636-.636.636Z" />
                    <path d="M21.207 52.942H8.615a1 1 0 1 1 0-2h12.592a1 1 0 1 1 0 2ZM21.207 46.031H4.617a1 1 0 1 1 0-2h16.59a1 1 0 1 1 0 2ZM21.207 39.121H1a1 1 0 1 1 0-2h20.207a1 1 0 1 1 0 2Z" />
                </svg>
                <div>
                    <h4 class="font-semibold uppercase font-neue">Envíos a todo el Perú</h4>
                    <p class="mt-1 text-sm text-shop-dark/75 font-semibold">Recibe tu pedido en tu ciudad.</p>
                </div>
                <span class="absolute bottom-0 left-1/2 h-px w-10 -translate-x-1/2 bg-shop-dark/15 md:bottom-auto md:left-auto md:right-0 md:top-1/2 md:h-8 md:w-px md:-translate-y-1/2 md:translate-x-0"></span>
            </div>
            <div class="relative flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-12 w-12 shrink-0" fill="currentColor" aria-hidden="true">
                    <path d="M45 89.998c-.867 0-1.734-.137-2.559-.41C22.855 83.082 10.2 67.552 10.2 50.022V18.234c0-2.718 1.936-5.043 4.603-5.529 10.332-1.879 19.341-5.76 26.775-11.534 2.014-1.564 4.828-1.564 6.843 0 7.435 5.774 16.442 9.655 26.775 11.534 2.666.485 4.602 2.811 4.602 5.529v31.788c0 17.53-12.654 33.061-32.238 39.566-.826.273-1.693.41-2.56.41ZM15.519 16.641c-.764.139-1.318.809-1.318 1.593v31.788c0 15.776 11.58 29.817 29.5 35.77.837.279 1.76.277 2.6 0 17.919-5.952 29.498-19.993 29.498-35.77V18.234c0-.784-.555-1.455-1.318-1.593-10.972-1.996-20.564-6.138-28.512-12.31-.57-.441-1.366-.442-1.937 0-7.948 6.172-17.541 10.314-28.513 12.31Z" />
                    <path d="M40.439 58.572c-.613 0-1.191-.281-1.571-.762l-9.121-11.572a2 2 0 1 1 3.142-2.476l7.55 9.58 16.672-21.152a2 2 0 1 1 3.141 2.476L42.01 57.811c-.379.48-.958.761-1.571.761Z" />
                </svg>
                <div>
                    <h4 class="font-semibold uppercase font-neue">Pagos 100% seguros</h4>
                    <p class="mt-1 text-sm text-shop-dark/75 font-semibold">Compra con confianza y protección.</p>
                </div>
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
                <div>
                    <h4 class="font-semibold uppercase font-neue">Diseños de Moda</h4>
                    <p class="mt-1 text-sm text-shop-dark/75 font-semibold">Diseños únicos y de alta calidad.</p>
                </div>
            </div>
        </div>
    </section>

    @include('shop.partials.size-guide-modal')
@endsection
