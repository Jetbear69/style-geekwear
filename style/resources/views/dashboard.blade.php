<x-app-layout>
@php
    $formatMoney = fn ($amount) => 'S/ ' . number_format((float) $amount, 2);
    $ordersData = $recentOrders->map(fn ($order) => [
        'id' => $order->id,
        'number' => $order->order_number ?? '#' . $order->id,
        'customer' => $order->customer?->full_name ?? 'Cliente',
        'date' => optional($order->created_at)->format('d/m/Y'),
        'total' => $formatMoney($order->total),
        'status' => $order->status_label,
        'status_color' => $order->status_color,
        'origin' => $order->origin === 'WEB' ? 'Web' : 'Manual',
    ])->values();
    $productsData = $trendingProducts->map(fn ($inventory) => [
        'name' => $inventory->product?->name ?? 'Producto',
        'collection' => $inventory->product?->collection?->name ?? 'General',
        'image' => $inventory->product?->primary_image ?? null,
        'sold_units' => $inventory->sold_units,
    ])->values();
@endphp

<div class="space-y-5">
    {{-- Encabezado: saludo + banner + fecha --}}
    <section class="grid grid-cols-1 items-center gap-4 xl:grid-cols-12">
        <div class="xl:col-span-5">
            <h1 class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">
                <span class="text-[#1F2937] font-semibold">¡Bienvenido</span>
                <span class="bg-gradient-to-r from-purple-900 via-purple-800 to-purple-700 bg-clip-text text-transparent font-normal italic">{{ $userFirstName }}</span>
                <span class="text-[#1F2937]">!</span>
            </h1>
            <p class="mt-2 text-sm text-[#6B7280]">Aquí tienes un resumen del estado de tu tienda.</p>
        </div>
        <div class="flex items-center gap-3 xl:col-span-7">
            <div class="relative flex-1 h-[84px] overflow-hidden rounded-2xl bg-[#F5F3FF] shadow-sm">
                <img src="{{ asset('images/banner.png') }}" alt="Banner Anime" class="h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-r from-[#4C1D95]/10 via-transparent to-[#7C3AED]/20"></div>
            </div>
            <div class="flex shrink-0 items-center gap-2 rounded-xl border border-[#E5E7EB] bg-white px-4 py-3 shadow-sm">
                <x-lucide-calendar class="h-4 w-4 text-[#7C3AED]" />
                <span class="text-xs font-medium text-[#1F2937]">{{ $todayDate }}</span>
            </div>
        </div>
    </section>

    {{-- KPIs --}}
    <section x-data="dashboardKpis(@js(collect($kpis)->map(fn($k) => [
        'title' => $k['title'], 'value' => $k['value'],
        'trend' => $k['trend'], 'hint' => $k['hint'],
        'icon' => $k['icon'], 'iconColor' => $k['iconColor'], 'iconBgStyle' => $k['iconBgStyle'],
        'isCount' => !empty($k['isCount']), 'invertTrend' => !empty($k['invertTrend']),
        'lineColor' => $k['lineColor'], 'lineFillColor' => $k['lineFillColor'],
        'sparkline' => $k['sparkline'] ?? [],
    ])->values()))" class="grid grid-cols-2 gap-4 xl:grid-cols-5">
        <template x-for="(kpi, idx) in kpis" :key="idx">
            <article class="relative min-h-[148px] rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-sm overflow-visible z-50">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="grid h-[52px] w-[52px] shrink-0 place-items-center rounded-2xl shadow-sm" :style="kpi.iconBgStyle">
                            <template x-if="kpi.icon === 'shopping-cart'">
                                <span x-html="getIconSvg('shopping-cart', kpi.iconColor)"></span>
                            </template>
                            <template x-if="kpi.icon === 'clipboard'">
                                <span x-html="getIconSvg('clipboard', kpi.iconColor)"></span>
                            </template>
                            <template x-if="kpi.icon === 'check-badge'">
                                <span x-html="getIconSvg('check-badge', kpi.iconColor)"></span>
                            </template>
                            <template x-if="kpi.icon === 'x-circle'">
                                <span x-html="getIconSvg('x-circle', kpi.iconColor)"></span>
                            </template>
                            <template x-if="kpi.icon === 'user-group'">
                                <span x-html="getIconSvg('user-group', kpi.iconColor)"></span>
                            </template>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-[#374151] whitespace-nowrap" x-text="kpi.title"></p>
                            <p class="mt-1 text-2xl font-semibold tracking-tight text-[#111827]" x-text="kpi.isCount ? kpi.value.toLocaleString() : formatMoney(kpi.value)"></p>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="flex items-center gap-2 text-[10px]">
                        <span class="rounded-full px-2 py-1 font-semibold"
                            :class="trendPositive(kpi) ? 'bg-[#ECFDF5] text-[#059669]' : 'bg-[#FEF2F2] text-[#DC2626]'"
                            x-text="(kpi.trend.direction === 'up' ? '↑ ' : '↓ ') + kpi.trend.value + '%'"></span>
                        <span class="text-[#6B7280]" x-text="kpi.hint"></span>
                    </div>
                    <div class="mt-2 h-9 w-full">
                        <div :id="'kpi-spark-' + idx" class="h-full w-full"></div>
                    </div>
                </div>
            </article>
        </template>
    </section>

    {{-- Segunda fila: Meta, Estadística, Productos, Stock --}}
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-12">
        <article x-data="dashboardTarget(@js($targetPeriods))" class="min-h-[340px] rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-sm xl:col-span-3 z-10 overflow-visible flex flex-col">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#111827]">Meta de ingresos</h2>
                    <p class="mt-1 text-[11px] text-[#6B7280]" x-text="current.subtitle"></p>
                </div>
                <div class="relative">
                    <button @click="open = !open" type="button" class="rounded-lg p-1.5 text-[#6B7280] hover:bg-[#F3F4F6]" title="Opciones de meta">
                        <x-lucide-ellipsis-vertical class="h-5 w-5" />
                    </button>
                    <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 z-20 mt-1 w-36 rounded-xl border border-[#E5E7EB] bg-white py-1 shadow-lg" style="display:none">
                        <template x-for="option in periodOptions" :key="option.key">
                            <button @click="changePeriod(option.key)" type="button" class="block w-full px-3 py-2 text-left text-xs text-[#374151] hover:bg-purple-100" x-text="option.label"></button>
                        </template>
                    </div>
                </div>
            </div>
            <template x-if="current.hasGoal">
                <div class="mt-3 flex flex-1 flex-col">
                    <div class="flex flex-1 items-center gap-4">
                        <div class="relative h-[170px] w-[170px] shrink-0 overflow-hidden">
                            <div id="incomeTargetChart" class="h-full w-full"></div>
                            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                                <p class="text-2xl font-semibold text-[#111827]" x-text="current.progress + '%'" ></p>
                                <p class="mt-1 text-[10px] text-[#111827]" x-text="formatMoney(current.sales)"></p>
                                <p class="text-[10px] text-[#6B7280]">de <span x-text="formatMoney(current.goal)"></span></p>
                            </div>
                        </div>
                        <div class="flex w-full flex-col justify-center rounded-lg border bg-white">
                            <div class="flex items-center gap-2 px-2.5 py-2">
                                <span class="h-2 w-2 rounded-full bg-[#7C3AED]"></span>
                                <div class="flex-1">
                                    <p class="text-[10px] font-medium text-[#6B7280]">Ingresos</p>
                                    <p class="text-sm font-semibold text-[#111827]" x-text="formatMoney(current.sales)"></p>
                                </div>
                            </div>
                            <div class="mx-auto w-4/5 h-px bg-[#E5E7EB]"></div>
                            <div class="flex items-center gap-2 px-2.5 py-2">
                                <span class="h-2 w-2 rounded-full bg-gray-300"></span>
                                <div class="flex-1">
                                    <p class="text-[10px] font-medium text-[#6B7280]">Pendiente</p>
                                    <p class="text-sm font-semibold text-[#111827]" x-text="formatMoney(Math.max(0, current.goal - current.sales))"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-auto flex items-center text-left border rounded-lg">
                        <div class="flex-1 px-2 py-2">
                            <p class="text-[10px] text-[#9CA3AF]">Meta diaria</p>
                            <div class="mt-1 flex items-center justify-between">
                                <p class="text-[11px] font-semibold text-[#111827]">{{ $formatMoney($dailyTarget) }}</p>
                            </div>
                        </div>
                        <div class="h-4 w-px bg-[#E5E7EB] mx-1"></div>
                        <div class="flex-1 px-2 py-2">
                            <p class="text-[10px] text-[#9CA3AF]">Hoy</p>
                            <div class="mt-1 flex items-center justify-between">
                                <p class="text-[11px] font-semibold text-[#111827]">{{ $formatMoney($todaySales) }}</p>
                                <span class="text-[9px] font-semibold {{ $todayTrend === 'up' ? 'text-[#059669]' : 'text-[#DC2626]' }}">
                                    {{ $todayTrend === 'up' ? '↑' : '↓' }} {{ $todayTrendValue }}%
                                </span>
                            </div>
                        </div>
                        <div class="h-4 w-px bg-[#E5E7EB] mx-1"></div>
                        <div class="flex-1 px-2 py-2">
                            <p class="text-[10px] text-[#9CA3AF]">Proyección mes</p>
                            <div class="mt-1 flex items-center justify-between">
                                <p class="text-[11px] font-semibold text-[#111827]">{{ $formatMoney($projectedMonthly) }}</p>
                                <span class="text-[9px] font-semibold {{ $projTrend === 'up' ? 'text-[#059669]' : 'text-[#DC2626]' }}">
                                    {{ $projTrend === 'up' ? '↑' : '↓' }} {{ $projTrendValue }}%
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            <template x-if="!current.hasGoal">
                <div class="flex flex-1 flex-col items-center justify-center text-center">
                    <x-lucide-target class="h-8 w-8 text-[#D1D5DB]" />
                    <p class="mt-3 text-xs font-medium text-[#4B5563]">No hay una meta de ingresos configurada.</p>
                </div>
            </template>
        </article>

        <article x-data="dashboardStatistics(@js($statistics))" x-init="$watch('period', () => {})" class="min-h-[360px] rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-sm xl:col-span-6 z-10 overflow-visible flex flex-col">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#111827]">Ventas y Pedidos</h2>
                    <div class="mt-1 flex items-center gap-2 text-[11px] text-[#6B7280]">
                        <span>Últimos 7 días</span>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-3 text-[10px] text-[#374151]">
                        <span class="flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full" :style="'background:' + currentDotColor"></span>
                            <span x-text="currentLabels.current"></span>
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full" :style="'background:' + previousDotColor"></span>
                            <span x-text="currentLabels.previous"></span>
                        </span>
                    </div>
                    <div class="relative">
                        <button @click="open = !open" type="button" class="rounded-lg p-1.5 text-[#6B7280] hover:bg-[#F3F4F6]" title="Cambiar período">
                            <x-lucide-ellipsis-vertical class="h-5 w-5" />
                        </button>
                        <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 z-20 mt-1 w-36 rounded-xl border border-[#E5E7EB] bg-white py-1 shadow-lg" style="display:none">
                            <template x-for="option in periodOptions" :key="option.key">
                                <button @click="changePeriod(option.key)" type="button" class="block w-full px-3 py-2 text-left text-xs text-[#374151] hover:bg-[#F3F4F6]" x-text="option.label"></button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
            <div x-show="hasData" class="mt-3 flex-1 min-h-0">
                <div id="statisticsChart" class="h-full"></div>
            </div>
            <div x-show="!hasData" class="flex flex-1 min-h-0 flex-col items-center justify-center text-center" style="display:none">
                <x-lucide-chart-no-axes-combined class="h-8 w-8 text-[#D1D5DB]" />
                <p class="mt-3 text-xs font-medium text-[#4B5563]">Aún no hay datos de ventas para mostrar.</p>
            </div>
        </article>

        <article class="min-h-[360px] rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-sm xl:col-span-3 z-10 overflow-visible">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#111827]">Más vendidos</h2>
                    <p class="mt-1 text-[11px] text-[#6B7280]">Por unidades</p>
                </div>
                <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-[#D1D5DB] px-3 py-1 text-[10px] font-medium text-[#374151] hover:bg-[#F9FAFB] inline-block">Ver todo</a>
            </div>
            @if ($productsData->isEmpty())
                <div class="flex h-[275px] flex-col items-center justify-center text-center">
                    <x-lucide-package class="h-8 w-8 text-[#D1D5DB]" />
                    <p class="mt-3 text-xs font-medium text-[#4B5563]">No hay productos para mostrar.</p>
                </div>
            @else
                <div class="mt-3 space-y-2.5">
                    @foreach ($productsData as $idx => $product)
                        <div class="flex items-center gap-2 rounded-xl border border-[#E5E7EB] pr-2.5">
                            <div class="grid h-12 w-12 shrink-0 place-items-center rounded-l-lg text-[11px] font-bold {{ $idx === 0 ? 'bg-[#FCDB8B] text-yellow-700' : ($idx === 1 ? 'bg-[#C7C1C1] text-gray-700' : ($idx === 2 ? 'bg-[#D5B9B3] text-[#9A3412]' : 'bg-[#F3F4F6] text-[#4B5563]')) }}">
                                {{ $idx + 1 }}
                            </div>
                            <div class="grid h-8 w-8 shrink-0 place-items-center overflow-hidden rounded-lg bg-[#F9FAFB] border border-[#F3F4F6]">
                                @if($product['image'])
                                    <img src="{{ asset('storage/' . $product['image']) }}" alt="{{ $product['name'] }}" class="h-full w-full object-cover">
                                @else
                                    <x-lucide-shirt class="h-3.5 w-3.5 text-[#9CA3AF]" />
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[11px] font-semibold leading-4 text-[#111827]">{{ $product['name'] }}</p>
                                <p class="mt-0.5 truncate text-[10px] leading-4 text-[#9CA3AF]">Colección: {{ $product['collection'] }}</p>
                            </div>
                            <span class="shrink-0 text-right">
                                <span class="block text-[11px] font-semibold leading-4 text-[#111827]">{{ $product['sold_units'] }}</span>
                                <span class="mt-0.5 block text-[10px] leading-4 text-[#9CA3AF]">unidades</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>

    </section>

    {{-- Tercera fila: Stock crítico, estados, últimos pedidos y actividades --}}
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-12">
        <article class="min-h-[360px] rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-sm xl:col-span-3 z-10 overflow-visible">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#111827]">Stock crítico</h2>
                    <p class="mt-1 text-[11px] text-[#6B7280]">Productos con poco stock</p>
                </div>
                <button @click="window.location='{{ route('admin.inventory.index') }}'" class="rounded-lg border border-[#D1D5DB] px-3 py-1 text-[10px] font-medium text-[#374151] hover:bg-[#F9FAFB]">Ver todo</button>
            </div>
            @if ($lowStockProducts->isEmpty())
                <div class="flex h-[275px] flex-col items-center justify-center text-center">
                    <x-lucide-circle-check class="h-8 w-8 text-[#10B981]" />
                    <p class="mt-3 text-xs font-medium text-[#4B5563]">Sin alertas de stock.</p>
                </div>
            @else
                <div class="mt-3 space-y-2.5">
                    @foreach ($lowStockProducts->take(5) as $variant)
                        @php
                            $stockNum = (int) $variant->stock;
                            $minNum = (int) $variant->minimum_stock;
                            $isCritical = $stockNum < 3;
                            $availability = $stockNum <= 0 ? 'Agotado' : ($isCritical ? 'Stock crítico' : ($stockNum <= $minNum ? 'Stock bajo' : 'En stock'));
                            $badgeClasses = match ($availability) {
                                'Agotado', 'Stock crítico' => 'bg-red-50 text-red-700',
                                'Stock bajo' => 'bg-amber-50 text-amber-700',
                                default => 'bg-emerald-50 text-emerald-700',
                            };
                            $barColor = $isCritical ? 'bg-[#EF4444]' : 'bg-[#F59E0B]';
                            $pctStock = $minNum > 0 ? min(100, round(($stockNum / $minNum) * 100, 0)) : 0;
                        @endphp
                        <div class="rounded-xl border border-[#E5E7EB] px-2.5 py-2">
                            <div class="flex items-start gap-2">
                                <div class="grid h-8 w-8 shrink-0 place-items-center overflow-hidden rounded-lg bg-[#F9FAFB] border border-[#F3F4F6]">
                                    @if($variant->product && $variant->product->primary_image)
                                        <img src="{{ asset('storage/' . $variant->product->primary_image) }}" alt="{{ $variant->product?->name ?? 'Producto' }}" class="h-full w-full object-cover">
                                    @else
                                        <x-lucide-shirt class="h-3.5 w-3.5 text-[#9CA3AF]" />
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="truncate text-[11px] font-semibold leading-4 text-[#111827]">{{ $variant->product?->name ?? 'Producto' }} <span class="font-medium text-[#6B7280]">· Talla {{ $variant->size?->name ?? '—' }}</span></p>
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold leading-4 {{ $badgeClasses }}">{{ $availability }}</span>
                                    </div>
                                    <p class="mt-0.5 truncate text-[10px] leading-4 text-[#6B7280]">Stock: {{ $variant->stock }} / Min: {{ $variant->minimum_stock }}</p>
                                </div>
                            </div>
                            <div class="mt-2 flex gap-1">
                                @for ($i = 1; $i <= 5; $i++)
                                    <div class="h-1 flex-1 rounded-full {{ $i <= max(1, round($pctStock / 20)) ? $barColor : 'bg-[#E5E7EB]' }}"></div>
                                @endfor
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>
        <article x-data="dashboardOrderStatus(@js($orderStatusData))" class="min-h-[360px] rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-sm xl:col-span-2 z-10 overflow-visible">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#111827]">Pedidos por Estado</h2>
                    <p class="mt-1 text-[11px] text-[#6B7280]">Distribución actual</p>
                </div>
            </div>
            <template x-if="total > 0">
                <div>
                    <div class="relative mx-auto mt-2 h-[190px] max-w-[210px]">
                        <div id="orderStatusChart" class="h-full"></div>
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-[22px] font-bold leading-none text-[#111827]" x-text="total"></span>
                            <span class="mt-1 text-[11px] leading-none text-[#6B7280]">Total pedidos</span>
                        </div>
                    </div>
                    <div class="mt-3 space-y-2 text-[11px]">
                        <template x-for="item in items" :key="item.key">
                            <div class="flex items-center gap-2">
                                <span class="flex min-w-0 flex-1 items-center gap-2 text-[#374151]">
                                    <i class="h-2.5 w-2.5 shrink-0 rounded-[4px]" :style="'background:' + item.color"></i>
                                    <span class="truncate" x-text="item.label"></span>
                                </span>
                                <strong class="shrink-0 tabular-nums text-[#111827] font-semibold" x-text="item.value"></strong>
                                <span class="w-12 shrink-0 text-right tabular-nums text-[#6B7280]" x-text="item.percentage + '%'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
            <template x-if="total === 0">
                <div class="flex h-[275px] flex-col items-center justify-center text-center">
                    <x-lucide-clipboard-list class="h-8 w-8 text-[#D1D5DB]" />
                    <p class="mt-3 text-xs font-medium text-[#4B5563]">No hay pedidos registrados.</p>
                </div>
            </template>
        </article>

        <article x-data="{ items: @js($ordersData), perPage: 8, get rows(){ return this.items.slice(0, this.perPage) } }" class="min-h-[360px] rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-sm xl:col-span-5 z-10 overflow-visible">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#111827]">Últimos pedidos</h2>
                    <p class="mt-1 text-[11px] text-[#6B7280]">Pedidos más recientes</p>
                </div>
                <button @click="window.location='{{ route('admin.orders.index') }}'" class="rounded-lg border border-[#D1D5DB] px-3 py-1 text-[10px] font-medium text-[#374151] hover:bg-[#F9FAFB]">Ver todos</button>
            </div>
            <div x-show="items.length === 0" class="flex h-[275px] flex-col items-center justify-center text-center">
                <x-lucide-shopping-cart class="h-8 w-8 text-[#D1D5DB]" />
                <p class="mt-3 text-xs font-medium text-[#4B5563]">No hay pedidos registrados.</p>
            </div>
            <div x-show="items.length > 0" class="mt-3 overflow-hidden rounded-xl border border-[#E5E7EB]">
                <table class="w-full text-[11px]">
                    <thead>
                        <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                            <th class="pb-2 pt-3 px-2 font-semibold border-r border-[#F3F4F6] w-[90px]">Nº Pedido</th>
                            <th class="pb-2 pt-3 px-2 font-semibold border-r border-[#F3F4F6]">Cliente</th>
                            <th class="pb-2 pt-3 px-2 font-semibold border-r border-[#F3F4F6] w-[90px]">Fecha</th>
                            <th class="pb-2 pt-3 px-2 font-semibold border-r border-[#F3F4F6] w-[80px]">Total</th>
                            <th class="pb-2 pt-3 px-2 font-semibold border-r border-[#F3F4F6] w-[100px]">Estado</th>
                            <th class="pb-2 pt-3 px-2 font-semibold w-[90px]">Origen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="order in rows" :key="order.id">
                            <tr class="border-b border-[#F9FAFB] last:border-0 hover:bg-[#FAFBFC] transition">
                                <td class="py-2 px-2 font-mono font-semibold text-[#111827] border-r border-[#F9FAFB] truncate" x-text="order.number"></td>
                                <td class="py-2 px-2 text-[#374151] border-r border-[#F9FAFB] truncate" x-text="order.customer"></td>
                                <td class="py-2 px-2 text-[#6B7280] border-r border-[#F9FAFB] truncate" x-text="order.date"></td>
                                <td class="py-2 px-2 font-semibold text-[#111827] border-r border-[#F9FAFB] truncate" x-text="order.total"></td>
                                <td class="py-2 px-2 border-r border-[#F9FAFB]">
                                    <span class="rounded-full px-1.5 py-0.5 text-[9px] font-medium" :class="order.status_color" x-text="order.status"></span>
                                </td>
                                <td class="py-2 px-2">
                                    <template x-if="order.origin === 'Web'">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-1.5 py-0.5 text-[9px] font-medium text-emerald-700">
                                            <x-lucide-globe class="h-3 w-3 shrink-0" />
                                            Web
                                        </span>
                                    </template>
                                    <template x-if="order.origin !== 'Web'">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-1.5 py-0.5 text-[9px] font-medium text-sky-700">
                                            <x-lucide-clipboard-pen class="h-3 w-3 shrink-0" />
                                            Manual
                                        </span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </article>

        <article x-data="{
            exportActivities() {
                const url = '{{ route('admin.activities.export') }}';
                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => {
                        if (!r.ok) throw new Error('Error al exportar');
                        return r.blob();
                    })
                    .then(blob => {
                        const a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = 'actividades_' + new Date().toISOString().slice(0,10) + '.csv';
                        a.click();
                        URL.revokeObjectURL(a.href);
                    })
                    .catch(e => showToast(e.message, 'error'));
            }
        }" class="min-h-[360px] rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-sm xl:col-span-2 z-10">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#111827]">Actividad reciente</h2>
                    <p class="mt-1 text-[11px] text-[#6B7280]">Últimos registros</p>
                </div>
                <button @click="exportActivities()" type="button" class="rounded-lg border border-[#D1D5DB] p-1 text-[#374151] hover:bg-[#F9FAFB] transition" title="Exportar log">
                    <x-lucide-download class="h-3.5 w-3.5" />
                </button>
            </div>
            @if (empty($recentActivities))
                <div class="flex h-[275px] flex-col items-center justify-center text-center">
                    <x-lucide-clock class="h-8 w-8 text-[#D1D5DB]" />
                    <p class="mt-3 text-xs font-medium text-[#4B5563]">Sin actividad reciente.</p>
                </div>
            @else
                <div class="mt-3 space-y-2.5">
                    @foreach (array_slice($recentActivities, 0, 5) as $activity)
                        <div class="flex items-center gap-1 rounded-xl border border-[#E5E7EB] px-1 py-1.5 hover:bg-[#FAFBFC] transition-colors">
                            <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-full {{ $activity['icon_bg'] }}">
                                @if (($activity['icon'] ?? '') === 'shopping-cart')
                                    <x-lucide-shopping-cart class="h-3.5 w-3.5" />
                                @elseif (($activity['icon'] ?? '') === 'credit-card')
                                    <x-lucide-credit-card class="h-3.5 w-3.5" />
                                @elseif (($activity['icon'] ?? '') === 'package')
                                    <x-lucide-package class="h-3.5 w-3.5" />
                                @elseif (($activity['icon'] ?? '') === 'x-circle')
                                    <x-lucide-x-circle class="h-3.5 w-3.5" />
                                @elseif (($activity['icon'] ?? '') === 'user')
                                    <x-lucide-user class="h-3.5 w-3.5" />
                                @else
                                    <x-lucide-clock-3 class="h-3.5 w-3.5" />
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[11px] font-semibold leading-snug text-[#111827]">{{ $activity['title'] }}</p>
                                <p class="line-clamp-2 break-words text-[10px] leading-snug text-[#6B7280]">{{ $activity['detail'] }}</p>
                            </div>
                            <span class="shrink-0 text-[9px] text-[#9CA3AF]">{{ $activity['timestamp']?->diffForHumans(short: true) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>
    </section>
</div>

<script>window.dashboardData = { statistics: @js($statistics), targetPeriods: @js($targetPeriods), orderStatusData: @js($orderStatusData) };</script>
@vite('resources/js/dashboard.js')
</x-app-layout>
