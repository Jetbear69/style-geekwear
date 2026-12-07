<?php

namespace App\Http\Controllers\Admin;

use App\Services\ActivityLogService;
use App\Services\Inventory\NotificationService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(Request $request): View|Response|JsonResponse
    {
        $filters = $this->inventoryService->extractFilters($request);
        $hasActiveFilters = $this->inventoryService->hasActiveFilters($filters);

        $productsPaginator = $this->inventoryService->buildQuery($filters)
            ->paginate(9)
            ->withQueryString();

        $productSizes = $this->inventoryService->enrichProducts($productsPaginator);

        $options = $this->inventoryService->getFilterOptions();
        $productSkus = $this->inventoryService->getAllProductSkus();

        if ($request->ajax()) {
            return response()->view('inventory._table', compact('productsPaginator', 'productSizes', 'hasActiveFilters'));
        }

        return view('inventory.index', [
            'categories' => $options['categories'],
            'collections' => $options['collections'],
            'colors' => $options['colors'],
            'sizes' => $options['sizes'],
            'productsPaginator' => $productsPaginator,
            'productSizes' => $productSizes,
            'productSkus' => $productSkus,
            'hasActiveFilters' => $hasActiveFilters,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $fileName = 'inventario_'.date('Y-m-d_H-i-s').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ];

        $filters = $request->boolean('all')
            ? []
            : $this->inventoryService->extractFilters($request);

        $query = $this->inventoryService->buildExportQuery($filters);

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'SKU', 'Producto', 'Categoría', 'Colección', 'Color', 'Tallas',
                'Género', 'Precio', 'Costo', 'Stock Total', 'Stock Mínimo',
                'Disponibilidad', 'Estado', 'Fecha de creación', 'Última actualización',
            ], ';');

            foreach ($query->orderByDesc('p.id')->get() as $product) {
                $sizes = DB::table('product_sizes as ps')
                    ->join('sizes as s', 's.id', '=', 'ps.size_id')
                    ->where('ps.product_id', $product->id)
                    ->select('s.name as size_name', 'ps.stock', 'ps.minimum_stock')
                    ->get();

                $stockTotal = (int) ($product->current_stock ?? 0);
                $minimumStock = (int) ($product->minimum_stock ?? 0);

                $availability = match (true) {
                    $stockTotal <= 0 => 'Agotado',
                    $stockTotal <= $minimumStock && $minimumStock > 0 => 'Stock bajo',
                    default => 'En stock',
                };

                $statusLabel = $product->status === 'ACTIVE' ? 'Activo' : 'Inactivo';

                $gender = match ($product->gender) {
                    'WOMAN' => 'Mujer',
                    'MAN' => 'Hombre',
                    'KIDS' => 'Niños',
                    default => $product->gender ?? '',
                };

                // Si el producto tiene varias tallas, una fila por talla (con su propio stock)
                $rows = [];
                if ($sizes->count() > 1) {
                    foreach ($sizes as $size) {
                        $rows[] = [
                            'talla' => $size->size_name,
                            'stock' => $size->stock,
                            'min' => $size->minimum_stock,
                        ];
                    }
                } else {
                    $single = $sizes->first();
                    $rows[] = [
                        'talla' => $single ? $single->size_name : '-',
                        'stock' => $stockTotal,
                        'min' => $minimumStock,
                    ];
                }

                foreach ($rows as $r) {
                    fputcsv($handle, [
                        $product->sku,
                        $product->product_name,
                        $product->category_name ?? '',
                        $product->collection_name ?: 'Sin Colección',
                        $product->color_name ?? '',
                        $r['talla'],
                        $gender,
                        number_format((float) $product->price, 2, '.', ''),
                        number_format((float) $product->cost, 2, '.', ''),
                        $r['stock'],
                        $r['min'],
                        $availability,
                        $statusLabel,
                        $product->created_at ? date('d/m/Y H:i', strtotime($product->created_at)) : '',
                        $product->updated_at ? date('d/m/Y H:i', strtotime($product->updated_at)) : '',
                    ], ';');
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function show($id): JsonResponse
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
                'p.created_at',
                'p.updated_at',
                'c.id as category_id',
                'c.name as category_name',
                'col.id as collection_id',
                'col.name as collection_name',
                'colr.id as color_id',
                'colr.name as color_name',
                'inv.current_stock',
                'inv.minimum_stock',
                'inv.availability',
            ])
            ->first();

        if (! $product) {
            abort(404);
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

        $product->additional_images = DB::table('product_images')
            ->where('product_id', $id)
            ->where('is_primary', 0)
            ->orderBy('sort_order')
            ->pluck('image_path')
            ->all();

        $product->sizes = DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $id)
            ->select('s.id', 's.name as size_name', 's.status', 'ps.stock', 'ps.minimum_stock', 'ps.status as pivot_status', 'ps.created_at')
            ->get()
            ->map(function ($size) {
                $label = $size->size_name;

                return [
                    'id' => $size->id,
                    'name' => $label,
                    'size_name' => $label,
                    'status' => $size->status,
                    'pivot' => [
                        'stock' => $size->stock,
                        'minimum_stock' => $size->minimum_stock,
                        'status' => $size->pivot_status,
                        'created_at' => $size->created_at,
                    ],
                ];
            })
            ->all();

        $product->additional_images_ids = [];

        return response()->json($product);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'sku' => 'required|string|max:50|unique:products,sku',
            'category_id' => 'required|exists:categories,id',
            'collection_id' => 'nullable|exists:collections,id',
            'color_id' => 'nullable|exists:colors,id',
            'short_description' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'gender' => 'nullable|string|max:20',
            'status' => 'required|in:ACTIVE,INACTIVE',
            'main_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
            'additional_images.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
        ]);

        // Validar variantes (stock y stock mínimo deben ser numéricos)
        $variants = json_decode($request->input('variants', '[]'), true);
        foreach ($variants as $index => $variant) {
            if (empty($variant['size_id'])) {
                continue;
            }
            $num = $index + 1;
            if (isset($variant['stock']) && ! ctype_digit((string) $variant['stock']) && ! ((int) $variant['stock'] === (float) $variant['stock'] && (int) $variant['stock'] >= 0)) {
                return response()->json(['message' => "El stock inicial de la talla #{$num} debe ser un número entero sin decimales."], 422);
            }
            if (isset($variant['minimum_stock']) && ! ctype_digit((string) $variant['minimum_stock']) && ! ((int) $variant['minimum_stock'] === (float) $variant['minimum_stock'] && (int) $variant['minimum_stock'] >= 0)) {
                return response()->json(['message' => "El stock mínimo de la talla #{$num} debe ser un número entero sin decimales."], 422);
            }
        }

        DB::beginTransaction();
        try {
            $slug = Str::slug($validated['name']);
            $baseSlug = $slug;
            $counter = 1;
            while (DB::table('products')->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$counter++;
            }

            $product = DB::table('products')->insertGetId([
                'category_id' => $validated['category_id'],
                'collection_id' => $validated['collection_id'] ?? null,
                'color_id' => $validated['color_id'] ?? null,
                'sku' => $validated['sku'],
                'name' => $validated['name'],
                'slug' => $slug,
                'short_description' => $validated['short_description'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'price' => $validated['price'],
                'cost' => $validated['cost'],
                'status' => $validated['status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($request->hasFile('main_image')) {
                $this->storeImage($request->file('main_image'), $product, true);
            }

            $additionalFiles = $request->file('additional_images', []);
            $additionalFiles = is_array($additionalFiles) ? array_values($additionalFiles) : [];
            foreach ($additionalFiles as $index => $file) {
                $this->storeImage($file, $product, false, $index + 1);
            }

            $variants = json_decode($request->input('variants', '[]'), true);
            $totalStock = 0;
            $totalMin = 0;
            $hasActiveVariant = false;
            $hasAnyVariant = false;
            $initialMovements = [];

            foreach ($variants as $variant) {
                if (empty($variant['size_id'])) {
                    continue;
                }

                $variantStock = (int) ($variant['stock'] ?? 0);

                DB::table('product_sizes')->insert([
                    'product_id' => $product,
                    'size_id' => $variant['size_id'],
                    'stock' => $variantStock,
                    'minimum_stock' => (int) ($variant['minimum_stock'] ?? 0),
                    'status' => $variant['status'] ?? 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Track variant statuses for product-level status derivation
                $hasAnyVariant = true;
                if (($variant['status'] ?? 'ACTIVE') === 'ACTIVE') {
                    $hasActiveVariant = true;
                }

                // Primera entrada de mercadería por talla — stock es por talla, no acumulado
                if ($variantStock > 0) {
                    $initialMovements[] = [
                        'size_id' => $variant['size_id'],
                        'quantity' => $variantStock,
                        'previous_stock' => 0,
                        'current_stock' => $variantStock,
                    ];
                }

                $totalStock += $variantStock;
                $totalMin += (int) ($variant['minimum_stock'] ?? 0);
            }

            // Derive product status: ACTIVE if at least one variant is ACTIVE, INACTIVE if all are INACTIVE or no variants
            $derivedProductStatus = ($hasActiveVariant || ! $hasAnyVariant) ? 'ACTIVE' : 'INACTIVE';

            // Update product status based on variant statuses
            DB::table('products')->where('id', $product)->update([
                'status' => $derivedProductStatus,
                'updated_at' => now(),
            ]);

            $availability = $totalStock <= 0
                ? 'AGOTADO'
                : ($totalStock <= $totalMin ? 'STOCK BAJO' : 'EN STOCK');

            $inventoryId = DB::table('inventories')->insertGetId([
                'product_id' => $product,
                'current_stock' => $totalStock,
                'minimum_stock' => $totalMin,
                'maximum_stock' => null,
                'availability' => $availability,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Registra automáticamente el movimiento "Stock Inicial" por cada talla con stock
            foreach ($initialMovements as $movement) {
                DB::table('inventory_movements')->insert([
                    'inventory_id' => $inventoryId,
                    'size_id' => $movement['size_id'],
                    'user_id' => auth()->id(),
                    'movement_type' => 'PURCHASE',
                    'motivo' => 'Stock Inicial',
                    'quantity' => $movement['quantity'],
                    'previous_stock' => $movement['previous_stock'],
                    'current_stock' => $movement['current_stock'],
                    'observation' => null,
                    'reference_type' => 'PRODUCT_CREATION',
                    'reference_id' => $product,
                    'created_at' => now(),
                ]);
            }

            DB::commit();

            // Evaluar estado de stock y generar alertas si corresponde
            NotificationService::evaluate($product);

            // Registrar actividad (no rompe el flujo si falla)
            ActivityLogService::log('CREATE', 'products', $product, [
                'name' => $validated['name'],
                'sku' => $validated['sku'],
            ]);

            return response()->json(['message' => 'Producto registrado', 'product_id' => $product, 'sku' => $validated['sku']]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        // El SKU es la identidad del producto: se genera al crearlo y no debe
        // cambiar nunca. Los reportes y el historial lo referencian, por eso
        // aunque llegue otro valor en la petición se ignora.
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'collection_id' => 'nullable|exists:collections,id',
            'color_id' => 'nullable|exists:colors,id',
            'short_description' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'gender' => 'nullable|string|max:20',
            'status' => 'required|in:ACTIVE,INACTIVE',
            'main_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
            'additional_images.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
        ]);

        // Validar variantes (stock y stock mínimo deben ser numéricos)
        $variants = json_decode($request->input('variants', '[]'), true);
        foreach ($variants as $index => $variant) {
            if (empty($variant['size_id'])) {
                continue;
            }
            $num = $index + 1;
            $stockVal = $variant['new_stock'] ?? $variant['stock'] ?? null;
            if ($stockVal !== null && ! ctype_digit((string) $stockVal) && ! ((int) $stockVal === (float) $stockVal && (int) $stockVal >= 0)) {
                return response()->json(['message' => "El stock de la talla #{$num} debe ser un número entero sin decimales."], 422);
            }
            if (isset($variant['minimum_stock']) && ! ctype_digit((string) $variant['minimum_stock']) && ! ((int) $variant['minimum_stock'] === (float) $variant['minimum_stock'] && (int) $variant['minimum_stock'] >= 0)) {
                return response()->json(['message' => "El stock mínimo de la talla #{$num} debe ser un número entero sin decimales."], 422);
            }
        }

        $product = DB::table('products')->where('id', $id)->first();
        if (! $product) {
            abort(404);
        }

        DB::beginTransaction();
        try {
            $slug = Str::slug($validated['name']);
            $baseSlug = $slug;
            $counter = 1;
            while (DB::table('products')->where('slug', $slug)->where('id', '!=', $id)->exists()) {
                $slug = $baseSlug.'-'.$counter++;
            }

            DB::table('products')->where('id', $id)->update([
                'category_id' => $validated['category_id'],
                'collection_id' => $validated['collection_id'] ?? null,
                'color_id' => $validated['color_id'] ?? null,
                'sku' => $product->sku,
                'name' => $validated['name'],
                'slug' => $slug,
                'short_description' => $validated['short_description'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'price' => $validated['price'],
                'cost' => $validated['cost'],
                'updated_at' => now(),
            ]);

            if ($request->boolean('remove_main_image')) {
                $this->deleteProductImages($id, true);
            }

            if ($request->hasFile('main_image')) {
                $this->deleteProductImages($id, true);
                $this->storeImage($request->file('main_image'), $id, true);
            }

            $additionalRemovals = $request->input('remove_additional', []);
            $existingAdditional = DB::table('product_images')
                ->where('product_id', $id)
                ->where('is_primary', 0)
                ->orderBy('sort_order')
                ->get();

            foreach ($existingAdditional as $index => $image) {
                if (! empty($additionalRemovals[$index])) {
                    Storage::disk('public')->delete($image->image_path);
                    DB::table('product_images')->where('id', $image->id)->delete();
                }
            }

            $additionalFiles = $request->file('additional_images', []);
            $additionalFiles = is_array($additionalFiles) ? array_values($additionalFiles) : [];
            foreach ($additionalFiles as $index => $file) {
                $this->storeImage($file, $id, false, $index + 1);
            }

            // Captura el stock actual por talla ANTES de reemplazarlas (para calcular deltas)
            $oldStocks = DB::table('product_sizes')
                ->where('product_id', $id)
                ->pluck('stock', 'size_id');
            $inventoryId = DB::table('inventories')->where('product_id', $id)->value('id');

            DB::table('product_sizes')->where('product_id', $id)->delete();
            $variants = json_decode($request->input('variants', '[]'), true);
            $totalStock = 0;
            $totalMin = 0;
            $hasActiveVariant = false;
            $hasAnyVariant = false;
            $movementsToRegister = [];
            $submittedSizeIds = [];

            foreach ($variants as $variant) {
                if (empty($variant['size_id'])) {
                    continue;
                }

                $newStock = (int) ($variant['new_stock'] ?? $variant['stock'] ?? 0);
                $oldStock = (int) ($oldStocks[$variant['size_id']] ?? 0);
                $isnewSize = ! $oldStocks->has($variant['size_id']);
                $delta = $newStock - $oldStock;

                DB::table('product_sizes')->insert([
                    'product_id' => $id,
                    'size_id' => $variant['size_id'],
                    'stock' => $newStock,
                    'minimum_stock' => (int) ($variant['minimum_stock'] ?? 0),
                    'status' => $variant['status'] ?? 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Solo registra movimiento si el stock de la talla cambió
                if ($delta !== 0) {
                    // Tallas nuevas se registran como Stock Inicial; existentes usan su motivo
                    if ($isnewSize) {
                        $motivo = 'Stock Inicial';
                    } else {
                        $motivo = in_array($variant['motivo'] ?? null, ['Reposición', 'Defectuoso', 'Devolución'], true)
                            ? $variant['motivo']
                            : 'Reposición';
                    }

                    $movementsToRegister[] = [
                        'size_id' => $variant['size_id'],
                        'movement_type' => match ($motivo) {
                            'Defectuoso' => 'DAMAGED',
                            'Devolución' => 'RETURN',
                            default => 'PURCHASE',
                        },
                        'motivo' => $motivo,
                        'quantity' => $delta,
                        'previous_stock' => $oldStock,
                        'current_stock' => $newStock,
                    ];
                }

                $submittedSizeIds[] = $variant['size_id'];
                $totalStock += $newStock;
                $totalMin += (int) ($variant['minimum_stock'] ?? 0);

                // Track variant statuses for product-level status derivation
                $hasAnyVariant = true;
                if (($variant['status'] ?? 'ACTIVE') === 'ACTIVE') {
                    $hasActiveVariant = true;
                }
            }

            // Derive product status: ACTIVE if at least one variant is ACTIVE, INACTIVE if all are INACTIVE or no variants
            $derivedProductStatus = ($hasActiveVariant || ! $hasAnyVariant) ? 'ACTIVE' : 'INACTIVE';

            // Update product status based on variant statuses
            DB::table('products')->where('id', $id)->update([
                'status' => $derivedProductStatus,
                'updated_at' => now(),
            ]);

            // Tallas eliminadas en la edición: su stock sale como ajuste
            foreach ($oldStocks as $oldSizeId => $oldSizeStock) {
                if (! in_array($oldSizeId, $submittedSizeIds) && (int) $oldSizeStock !== 0) {
                    $movementsToRegister[] = [
                        'size_id' => $oldSizeId,
                        'movement_type' => 'ADJUSTMENT',
                        'motivo' => 'Ajuste de inventario',
                        'quantity' => -(int) $oldSizeStock,
                        'previous_stock' => (int) $oldSizeStock,
                        'current_stock' => 0,
                    ];
                }
            }

            $availability = $totalStock <= 0
                ? 'AGOTADO'
                : ($totalStock <= $totalMin ? 'STOCK BAJO' : 'EN STOCK');

            DB::table('inventories')->where('product_id', $id)->update([
                'current_stock' => $totalStock,
                'minimum_stock' => $totalMin,
                'availability' => $availability,
                'updated_at' => now(),
            ]);

            // Registra los movimientos generados por la edición
            if ($inventoryId && count($movementsToRegister) > 0) {
                foreach ($movementsToRegister as $movement) {
                    DB::table('inventory_movements')->insert([
                        'inventory_id' => $inventoryId,
                        'size_id' => $movement['size_id'],
                        'user_id' => auth()->id(),
                        'movement_type' => $movement['movement_type'],
                        'motivo' => $movement['motivo'],
                        'quantity' => $movement['quantity'],
                        'previous_stock' => $movement['previous_stock'],
                        'current_stock' => $movement['current_stock'],
                        'observation' => null,
                        'reference_type' => 'PRODUCT_UPDATE',
                        'reference_id' => $id,
                        'created_at' => now(),
                    ]);
                }
            }

            DB::commit();

            // Evaluar estado de stock y generar alertas si corresponde
            NotificationService::evaluate($id);

            // Registrar actividad (no rompe el flujo si falla)
            ActivityLogService::log('UPDATE', 'products', (int) $id, [
                'name' => $validated['name'] ?? ('Producto #'.$id),
            ]);

            return response()->json(['message' => 'Producto actualizado correctamente']);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    private function deleteProductImages($productId, $isPrimary)
    {
        $images = DB::table('product_images')
            ->where('product_id', $productId)
            ->where('is_primary', $isPrimary ? 1 : 0)
            ->get();

        foreach ($images as $image) {
            Storage::disk('public')->delete($image->image_path);
            DB::table('product_images')->where('id', $image->id)->delete();
        }
    }

    private function storeImage($file, $productId, $isPrimary, $sortOrder = 1)
    {
        // Un producto solo puede tener una imagen principal. Si se sube una
        // nueva, se desmarca cualquier otra que hubiera quedado marcada.
        if ($isPrimary) {
            DB::table('product_images')
                ->where('product_id', $productId)
                ->where('is_primary', 1)
                ->update(['is_primary' => 0]);
        }

        $extension = strtolower($file->extension() ?: 'jpg');
        $filename = 'products-photos/'.time().'_'.uniqid().'.'.$extension;
        $path = $file->storeAs('products-photos', basename($filename), 'public');
        DB::table('product_images')->insert([
            'product_id' => $productId,
            'image_path' => $path,
            'sort_order' => $sortOrder,
            'is_primary' => $isPrimary ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
