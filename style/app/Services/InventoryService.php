<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Build the base query for inventory listing with optional filters.
     */
    public function buildQuery(array $filters = []): Builder
    {
        $query = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('collections as col', 'col.id', '=', 'p.collection_id')
            ->leftJoin('colors as colr', 'colr.id', '=', 'p.color_id')
            ->leftJoin('inventories as inv', 'inv.product_id', '=', 'p.id')
            ->whereNull('p.deleted_at')
            ->select([
                'p.id',
                'p.sku',
                'p.name as product_name',
                'p.short_description',
                'p.price',
                'p.cost',
                'p.status',
                'c.name as category_name',
                'col.name as collection_name',
                'colr.name as color_name',
                'inv.current_stock',
                'inv.minimum_stock',
                'inv.availability',
            ])
            // Subconsulta para evitar duplicar filas si hay más de una
            // imagen primaria cargada por error.
            ->addSelect([
                'primary_image' => DB::table('product_images')
                    ->select('image_path')
                    ->whereColumn('product_images.product_id', 'p.id')
                    ->where('is_primary', 1)
                    ->orderBy('id')
                    ->limit(1),
            ]);

        $this->applyFilters($query, $filters);

        return $query->orderByDesc('p.id');
    }

    /**
     * Global availability counters for the stock chips.
     *
     * Availability itself is intentionally ignored so that selecting a chip
     * does not zero the counters for the other chips.
     */
    public function counts(array $filters = []): array
    {
        $filters['availability'] = null;

        $base = $this->buildQuery($filters);

        $total = (clone $base)->count('p.id');

        $lowStock = (clone $base)
            ->whereRaw('COALESCE(inv.current_stock, 0) > 0')
            ->whereRaw('COALESCE(inv.minimum_stock, 0) > 0')
            ->whereRaw('COALESCE(inv.current_stock, 0) <= COALESCE(inv.minimum_stock, 0)')
            ->count('p.id');

        $outOfStock = (clone $base)
            ->whereRaw('COALESCE(inv.current_stock, 0) <= 0')
            ->count('p.id');

        return [
            'total' => $total,
            'available' => max(0, $total - $lowStock - $outOfStock),
            'low_stock' => $lowStock,
            'out_of_stock' => $outOfStock,
        ];
    }

    /**
     * Extract filter values from a Request-like object into an array.
     */
    public function extractFilters($request): array
    {
        return [
            'search' => $request->filled('search') ? trim($request->search) : null,
            'category' => $request->filled('category') && $request->category !== 'Todas' ? $request->category : null,
            'collection' => $request->filled('collection') && $request->collection !== 'Todas' ? $request->collection : null,
            'color' => $request->filled('color') && $request->color !== 'Todos' ? $request->color : null,
            'size' => $request->filled('size') && $request->size !== 'Todas' ? $request->size : null,
            'availability' => $request->filled('availability') && $request->availability !== 'Todas' ? $request->availability : null,
            'status' => $request->filled('status') && $request->status !== 'Todos' ? $request->status : null,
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
     * Get filter options (categories, collections, colors, sizes).
     */
    public function getFilterOptions(): array
    {
        return [
            'categories' => DB::table('categories')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'sku_prefix', 'status', 'created_at']),
            'collections' => DB::table('collections')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'status', 'created_at']),
            'colors' => DB::table('colors')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'status', 'created_at']),
            'sizes' => DB::table('sizes')
                ->orderByRaw("CASE name WHEN 'S' THEN 1 WHEN 'M' THEN 2 WHEN 'L' THEN 3 WHEN 'XL' THEN 4 ELSE 5 END")
                ->get(),
        ];
    }

    /**
     * Get all non-deleted product SKUs for validation.
     */
    public function getAllProductSkus(): array
    {
        return DB::table('products')
            ->whereNull('deleted_at')
            ->pluck('sku')
            ->toArray();
    }

    /**
     * Enrich paginated products with images and sizes.
     */
    public function enrichProducts($productsPaginator): array
    {
        $productSizes = [];

        foreach ($productsPaginator as $product) {
            $product->collection_name = $product->collection_name ?: 'Sin Colección';

            $product->sizes = DB::table('product_sizes as ps')
                ->join('sizes as s', 's.id', '=', 'ps.size_id')
                ->where('ps.product_id', $product->id)
                ->select('s.id', 's.name as size_name', 's.status')
                ->get()
                ->map(fn ($size) => [
                    'id' => $size->id,
                    'name' => $size->size_name,
                    'size_name' => $size->size_name,
                    'status' => $size->status,
                ])
                ->all();

            $productSizes[$product->id] = collect($product->sizes);
        }

        return $productSizes;
    }

    /**
     * Build query for CSV export.
     */
    public function buildExportQuery(array $filters = []): Builder
    {
        $query = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('collections as col', 'col.id', '=', 'p.collection_id')
            ->leftJoin('colors as colr', 'colr.id', '=', 'p.color_id')
            ->leftJoin('inventories as inv', 'inv.product_id', '=', 'p.id')
            ->whereNull('p.deleted_at')
            ->select([
                'p.id',
                'p.sku',
                'p.name as product_name',
                'p.price',
                'p.cost',
                'p.status',
                'p.gender',
                'p.created_at',
                'p.updated_at',
                'c.name as category_name',
                'col.name as collection_name',
                'colr.name as color_name',
                'inv.current_stock',
                'inv.minimum_stock',
            ]);

        $this->applyFilters($query, $filters);

        return $query->orderByDesc('p.id');
    }

    /**
     * Get sizes with stock info for a product (used in export).
     */
    public function getProductSizesWithStock(int $productId): array
    {
        return DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $productId)
            ->select('s.name as size_name', 'ps.stock', 'ps.minimum_stock')
            ->get()
            ->all();
    }

    /**
     * Apply filters to a query builder.
     */
    private function applyFilters($query, array $filters): void
    {
        if ($filters['search'] ?? null) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('p.sku', 'like', "%{$search}%")
                    ->orWhere('p.name', 'like', "%{$search}%");
            });
        }

        if ($filters['category'] ?? null) {
            $query->where('c.name', $filters['category']);
        }

        if ($filters['collection'] ?? null) {
            $query->where('col.name', $filters['collection']);
        }

        if ($filters['color'] ?? null) {
            $query->where('colr.name', $filters['color']);
        }

        if ($filters['size'] ?? null) {
            $query->whereExists(function ($q) use ($filters) {
                $q->select(DB::raw(1))
                    ->from('product_sizes as ps')
                    ->join('sizes as s', 's.id', '=', 'ps.size_id')
                    ->whereColumn('ps.product_id', 'p.id')
                    ->where('s.name', $filters['size']);
            });
        }

        if ($filters['availability'] ?? null) {
            $availability = $filters['availability'];
            $query->where(function ($q) use ($availability) {
                if ($availability === 'Disponible') {
                    $q->whereRaw('COALESCE(inv.current_stock, 0) > 0')
                        ->where(function ($q2) {
                            $q2->whereRaw('COALESCE(inv.current_stock, 0) > COALESCE(inv.minimum_stock, 0)')
                                ->orWhereRaw('COALESCE(inv.minimum_stock, 0) <= 0');
                        });
                } elseif ($availability === 'Stock Bajo') {
                    $q->whereRaw('COALESCE(inv.current_stock, 0) > 0')
                        ->whereRaw('COALESCE(inv.current_stock, 0) <= COALESCE(inv.minimum_stock, 0)')
                        ->whereRaw('COALESCE(inv.minimum_stock, 0) > 0');
                } elseif ($availability === 'Agotado') {
                    $q->whereRaw('COALESCE(inv.current_stock, 0) <= 0');
                }
            });
        }

        if ($filters['status'] ?? null) {
            $query->where('p.status', $filters['status'] === 'Activo' ? 'ACTIVE' : 'INACTIVE');
        }
    }
}
