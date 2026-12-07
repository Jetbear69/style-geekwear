<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ProductService
{
    /**
     * Build the base query for product listing with optional filters.
     * Uses Eloquent with joins for inventory stock status.
     */
    public function buildQuery(array $filters = []): Builder
    {
        return Product::query()
            ->leftJoin('inventories', 'inventories.product_id', '=', 'products.id')
            ->select([
                'products.*',
                'products.name as product_name',
                'inventories.current_stock',
                'inventories.minimum_stock',
                'inventories.availability',
            ])
            // Subconsulta en lugar de un JOIN a product_images: si un producto
            // tuviera más de una imagen marcada como principal, el JOIN
            // duplicaba la fila del producto en el catálogo.
            ->addSelect([
                'primary_image' => DB::table('product_images')
                    ->select('image_path')
                    ->whereColumn('product_images.product_id', 'products.id')
                    ->where('is_primary', 1)
                    ->orderBy('id')
                    ->limit(1),
            ])
            ->with(['category', 'collection', 'color', 'sizes'])
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('products.name', 'like', "%{$s}%")
                    ->orWhere('products.sku', 'like', "%{$s}%");
            }))
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->whereHas('category', fn ($cq) => $cq->where('name', $c)))
            ->when($filters['collection'] ?? null, fn ($q, $c) => $q->whereHas('collection', fn ($cq) => $cq->where('name', $c)))
            ->when($filters['color'] ?? null, fn ($q, $c) => $q->whereHas('color', fn ($cq) => $cq->where('name', $c)))
            ->when($filters['price_min'] ?? null, fn ($q, $p) => $q->where('products.price', '>=', (float) $p))
            ->when($filters['price_max'] ?? null, fn ($q, $p) => $q->where('products.price', '<=', (float) $p))
            ->when($filters['availability'] ?? null, fn ($q, $a) => $q->where(function ($q) use ($a) {
                $enumMap = [
                    'available' => 'EN STOCK',
                    'low' => 'STOCK BAJO',
                    'out' => 'AGOTADO',
                ];
                $mapped = array_map(fn ($v) => $enumMap[$v] ?? $v, $a);
                $q->where(function ($q2) use ($mapped) {
                    $q2->whereIn('inventories.availability', $mapped);
                    if (in_array('AGOTADO', $mapped, true)) {
                        $q2->orWhereNull('inventories.availability');
                    }
                });
            }))
            ->orderByDesc('products.id');
    }

    /**
     * Extract filter values from a Request-like object into an array.
     */
    public function extractFilters($request): array
    {
        $availability = $request->input('availability', []);
        $availability = is_array($availability) ? $availability : [$availability];
        $availability = array_values(array_filter($availability));

        return [
            'search' => $request->filled('search') ? trim($request->search) : null,
            'category' => $request->filled('category') && $request->category !== 'Todos' ? $request->category : null,
            'collection' => $request->filled('collection') && $request->collection !== 'Todas' ? $request->collection : null,
            'color' => $request->filled('color') && $request->color !== 'Todos' ? $request->color : null,
            'price_min' => $request->filled('price_min') ? $request->price_min : null,
            'price_max' => $request->filled('price_max') ? $request->price_max : null,
            'availability' => ! empty($availability) ? $availability : null,
        ];
    }

    /**
     * Check if any filters are active.
     */
    public function hasActiveFilters(array $filters): bool
    {
        return collect($filters)->filter()->isNotEmpty();
    }

    /**
     * Get filter options (categories, collections, colors).
     */
    public function getFilterOptions(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
            'collections' => Collection::orderBy('name')->get(),
            'colors' => Color::orderBy('name')->get(),
        ];
    }

    /**
     * Get the top N selling product IDs for the current month.
     */
    public function topSellingProductIds(int $limit = 5): array
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();

        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
            ->where('orders.created_at', '>=', $startOfMonth)
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as sold_units'))
            ->groupBy('order_items.product_id')
            ->orderByDesc('sold_units')
            ->take($limit)
            ->pluck('product_id')
            ->all();
    }

    /**
     * Get the top N products by real sold units (paid/processing orders).
     * Used by the storefront "Más vendidos" section and its badges.
     */
    public function bestSellingProductIds(int $limit = 8, ?int $days = 180): array
    {
        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
            ->whereNotNull('order_items.product_id')
            ->when($days, fn ($q) => $q->where('orders.created_at', '>=', Carbon::now()->subDays($days)))
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as sold_units'))
            ->groupBy('order_items.product_id')
            ->orderByDesc('sold_units')
            ->take($limit);

        return $query->pluck('product_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Get product IDs with 10+ units sold in the last 30 days (featured).
     */
    public function featuredProductIds(int $threshold = 10): array
    {
        $cutoff = Carbon::now()->subDays(30)->startOfDay();

        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
            ->where('orders.created_at', '>=', $cutoff)
            ->having('total_units', '>=', $threshold)
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as total_units'))
            ->groupBy('order_items.product_id')
            ->pluck('product_id')
            ->all();
    }

    /**
     * Search products for autocomplete (API JSON).
     */
    public function search(string $query): array
    {
        return Product::query()
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('sku', 'like', "%{$query}%");
            })
            ->where('status', 'ACTIVE')
            ->with('sizes')
            ->select('id', 'name', 'sku', 'price')
            ->limit(10)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'price' => (float) $p->price,
                'sizes' => $p->sizes->sortBy(fn ($s) => match ($s->name) {
                    'S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4, default => 5,
                })->pluck('name')->toArray(),
            ])
            ->toArray();
    }
}
