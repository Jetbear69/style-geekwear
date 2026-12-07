<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'availability' => ['nullable', 'in:Disponible,Stock Bajo,Agotado'],
            'status' => ['nullable', 'in:ACTIVE,INACTIVE'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $filters = [
            'search' => $data['search'] ?? null,
            'availability' => $data['availability'] ?? null,
            'status' => $data['status'] ?? null,
        ];

        $products = $this->inventory->buildQuery($filters)
            ->paginate($data['per_page'] ?? 15)
            ->through(fn ($product) => $this->productPayload($product));

        return response()->json([
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
            'counters' => $this->inventory->counts($filters),
        ]);
    }

    public function show(int $product): JsonResponse
    {
        $row = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('collections as col', 'col.id', '=', 'p.collection_id')
            ->leftJoin('colors as colr', 'colr.id', '=', 'p.color_id')
            ->leftJoin('inventories as inv', 'inv.product_id', '=', 'p.id')
            ->leftJoin('product_images as pi', function ($join) {
                $join->on('pi.product_id', '=', 'p.id')->where('pi.is_primary', 1);
            })
            ->where('p.id', $product)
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
                'pi.image_path as primary_image',
            ])
            ->first();

        if (! $row) {
            return response()->json(['message' => 'Producto no encontrado.'], 404);
        }

        $sizes = DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $product)
            ->where('ps.status', 'ACTIVE')
            ->orderBy('s.id')
            ->select('s.name', 'ps.stock', 'ps.minimum_stock')
            ->get()
            ->map(fn ($size) => [
                'name' => $size->name,
                'stock' => (int) $size->stock,
                'minimum_stock' => (int) $size->minimum_stock,
            ]);

        return response()->json([
            'product' => [
                ...$this->productPayload($row),
                'description' => $row->short_description,
                'sizes' => $sizes,
            ],
        ]);
    }

    private function productPayload($product): array
    {
        $sizes = DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $product->id)
            ->where('ps.status', 'ACTIVE')
            ->orderBy('s.id')
            ->select('s.name', 'ps.stock', 'ps.minimum_stock')
            ->get()
            ->map(fn ($size) => [
                'name' => $size->name,
                'stock' => (int) $size->stock,
                'minimum_stock' => (int) $size->minimum_stock,
            ]);

        $stock = (int) ($product->current_stock ?? 0);
        $minimum = (int) ($product->minimum_stock ?? 0);

        $availability = match (true) {
            $stock <= 0 => 'Agotado',
            $minimum > 0 && $stock <= $minimum => 'Stock bajo',
            default => 'En stock',
        };

        return [
            'id' => (int) $product->id,
            'sku' => $product->sku,
            'name' => $product->product_name,
            'category' => $product->category_name,
            'collection' => $product->collection_name,
            'color' => $product->color_name,
            'price' => (float) $product->price,
            'cost' => (float) $product->cost,
            'current_stock' => $stock,
            'minimum_stock' => $minimum,
            'availability' => $availability,
            'status' => $product->status,
            'image_path' => $product->primary_image,
            'sizes' => $sizes,
        ];
    }
}
