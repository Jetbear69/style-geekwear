@props(['product', 'bestSellerIds' => []])

@php
    $sizeOrder = ['S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4];
    $activeVariants = ($product->variants ?? collect())
        ->filter(fn ($variant) => $variant->size && ($variant->status ?? 'ACTIVE') === 'ACTIVE');
    $cardSizes = $activeVariants
        ->filter(fn ($variant) => (int) ($variant->stock ?? 0) > 0)
        ->map(fn ($variant) => ['id' => $variant->size->id, 'name' => $variant->size->name])
        ->unique('id')
        ->sortBy(fn ($row) => $sizeOrder[strtoupper($row['name'])] ?? 99)
        ->values();
    $totalStock = (int) $activeVariants->sum(fn ($variant) => max(0, (int) ($variant->stock ?? 0)));
    $isBestSeller = in_array($product->id, $bestSellerIds ?? [], true);
    $isSoldOut = $totalStock <= 0;
@endphp

<div class="product-card flex h-full flex-col bg-shop-card rounded-xl shadow-sm overflow-hidden hover:shadow-md transition" data-product-slug="{{ $product->slug }}" data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}" data-product-price="S/ {{ number_format($product->price, 2) }}" data-product-image="{{ $product->primary_image ? asset('storage/'.$product->primary_image) : '' }}" data-product-collection="{{ $product->collection?->name ?? 'General' }}">
    <div class="relative aspect-square bg-white overflow-hidden cursor-pointer product-card-image p-2 sm:p-3">
        <button type="button" class="card-wishlist-btn absolute left-3 top-3 z-10 rounded-full bg-gray-100 p-2 shadow-sm transition-colors hover:bg-gray-200" data-product-id="{{ $product->id }}" aria-label="Agregar {{ $product->name }} a favoritos" aria-pressed="false">
            <x-lucide-heart class="h-4 w-4 text-gray-700" />
        </button>
        <div class="pointer-events-none absolute right-3 top-3 z-10 flex flex-col items-end gap-1">
            @if($isBestSeller)
                <span class="rounded-full bg-shop-purple px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-white shadow-sm">Más vendido</span>
            @endif
            @if($isSoldOut)
                <span class="rounded-full bg-red-600 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-white shadow-sm">Agotado</span>
            @elseif($totalStock <= 3)
                <span class="rounded-full bg-orange-500 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-white shadow-sm">Últimas {{ $totalStock }}</span>
            @endif
        </div>
        @if($product->primary_image)
            <img src="{{ asset('storage/' . $product->primary_image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover rounded-xl">
        @else
            <div class="w-full h-full flex items-center justify-center text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-3 sm:p-4">
        <div class="cursor-pointer product-card-info">
            <h3 class="text-[13px] sm:text-sm font-semibold text-shop-dark mb-1 truncate">{{ $product->name }}</h3>
            <p class="text-xs text-gray-500 mb-2 truncate">{{ $product->collection?->name ?? 'General' }}</p>
            @if($cardSizes->isNotEmpty())
                @php $defaultCardSize = $cardSizes->first(); @endphp
                <div class="mb-2 flex flex-wrap items-center gap-1.5" role="group" aria-label="Tallas disponibles de {{ $product->name }}">
                    @foreach($cardSizes as $row)
                        @php $isDefault = $defaultCardSize && $row['id'] === $defaultCardSize['id']; @endphp
                        <button type="button" class="card-size-btn inline-flex h-7 min-w-7 items-center justify-center rounded-lg border px-1.5 text-[11px] font-bold transition {{ $isDefault ? 'border-shop-dark bg-shop-dark text-white' : 'border-slate-200 text-slate-600 hover:border-shop-dark hover:text-shop-dark' }}" data-size-id="{{ $row['id'] }}" data-size-name="{{ $row['name'] }}" aria-pressed="{{ $isDefault ? 'true' : 'false' }}" title="Talla {{ $row['name'] }}">{{ $row['name'] }}</button>
                    @endforeach
                </div>
            @else
                <p class="mb-2 text-[11px] font-semibold text-red-500">Agotado por el momento</p>
            @endif
        </div>
        <div class="mt-auto flex flex-col gap-2 pt-1 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm font-bold text-shop-dark sm:text-base">S/ {{ number_format($product->price, 2) }}</p>
            <form action="{{ route('cart.add', $product->slug) }}" method="POST" class="cart-add-form m-0">
                @csrf
                <input type="hidden" name="size" class="card-size-input" value="{{ $cardSizes->first()['id'] ?? '' }}">
                <button type="submit" @disabled($cardSizes->isEmpty()) class="relative inline-flex w-full items-center justify-center bg-teal-500 text-white px-3 py-1.5 rounded-2xl font-semibold text-xs overflow-hidden transition-colors duration-300 hover:text-white border border-black disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto sm:text-sm">
                    <span class="absolute inset-0 flex items-center justify-center overflow-hidden">
                        <span class="card-add-fill w-full aspect-square bg-shop-purple rounded-full transition-transform duration-300 ease-out translate-y-full"></span>
                    </span>
                    <span class="relative z-10 transition-colors duration-300">Agregar</span>
                </button>
            </form>
        </div>
        <p class="card-size-hint mt-1.5 hidden text-[11px] font-medium text-red-500">Elige una talla para agregar.</p>
    </div>
</div>
