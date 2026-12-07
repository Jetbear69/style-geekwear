<?php

namespace App\Http\Controllers\Admin;

use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $filters = $this->productService->extractFilters($request);
        $hasActiveFilters = $this->productService->hasActiveFilters($filters);

        $products = $this->productService->buildQuery($filters)
            ->paginate(12)
            ->withQueryString();

        $options = $this->productService->getFilterOptions();

        // Badges: top 5 del mes actual + productos destacados (10+ unidades en 30 días)
        $topSellingIds = $this->productService->topSellingProductIds(5);
        $featuredIds = $this->productService->featuredProductIds(10);

        if ($request->ajax()) {
            return view('products._grid', compact('products', 'hasActiveFilters', 'topSellingIds', 'featuredIds'));
        }

        return view('products.index', [
            'products' => $products,
            'categories' => $options['categories'],
            'collections' => $options['collections'],
            'colors' => $options['colors'],
            'hasActiveFilters' => $hasActiveFilters,
            'topSellingIds' => $topSellingIds,
            'featuredIds' => $featuredIds,
        ]);
    }

    /**
     * Detalle del producto para el modal de Catálogo.
     * Reutiliza la misma fuente que el detalle de inventario.
     */
    public function show(int $id): JsonResponse
    {
        $product = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('collections as col', 'col.id', '=', 'p.collection_id')
            ->leftJoin('colors as colr', 'colr.id', '=', 'p.color_id')
            ->leftJoin('inventories as inv', 'inv.product_id', '=', 'p.id')
            ->where('p.id', $id)
            ->select([
                'p.id',
                'p.sku',
                'p.name as product_name',
                'p.short_description',
                'p.gender',
                'p.price',
                'p.cost',
                'p.status',
                'p.updated_at',
                'c.name as category_name',
                'col.name as collection_name',
                'colr.name as color_name',
                'inv.current_stock',
                'inv.minimum_stock',
                'inv.availability',
            ])
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Producto no encontrado.'], 404);
        }

        $product->availability = match (true) {
            ($product->current_stock ?? 0) <= 0 => 'Agotado',
            ($product->current_stock ?? 0) <= ($product->minimum_stock ?? 0) && ($product->minimum_stock ?? 0) > 0 => 'Stock bajo',
            default => 'En stock',
        };

        $product->collection_name = $product->collection_name ?: 'Sin Colección';

        // Se ordena por id para que, si existieran varias imágenes primarias
        // por error, siempre se muestre la misma (la más antigua).
        $product->primary_image = DB::table('product_images')
            ->where('product_id', $id)
            ->where('is_primary', 1)
            ->orderBy('id')
            ->value('image_path');

        $product->sizes = DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $id)
            ->select('s.id', 's.name as size_name', 'ps.stock', 'ps.minimum_stock', 'ps.status as pivot_status', 'ps.updated_at')
            ->get()
            ->map(fn ($size) => [
                'id' => $size->id,
                'name' => $size->size_name,
                'size_name' => $size->size_name,
                'updated_at' => $size->updated_at,
                'pivot' => [
                    'stock' => $size->stock,
                    'minimum_stock' => $size->minimum_stock,
                    'status' => $size->pivot_status,
                    'updated_at' => $size->updated_at,
                ],
            ])
            ->all();

        return response()->json($product);
    }

    /**
     * Buscar productos para autocompletado (API JSON).
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json(['products' => []]);
        }

        return response()->json([
            'products' => $this->productService->search($query),
        ]);
    }
}
