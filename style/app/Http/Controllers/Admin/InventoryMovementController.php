<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryMovementController extends Controller
{
    public function index()
    {
        return view('inventory_movements.index');
    }

    /**
     * Devuelve la información del producto y sus últimos movimientos
     * para el modal "Movimientos del Producto".
     */
    public function byProduct($productId, Request $request)
    {
        $product = $this->findProduct($productId);

        if (! $product) {
            abort(404);
        }

        $product->primary_image = DB::table('product_images')
            ->where('product_id', $productId)
            ->where('is_primary', 1)
            ->value('image_path');

        $totalSizes = DB::table('product_sizes')
            ->where('product_id', $productId)
            ->where('status', 'ACTIVE')
            ->count();

        $movementsQuery = DB::table('inventory_movements as im')
            ->leftJoin('sizes as s', 's.id', '=', 'im.size_id')
            ->leftJoin('users as u', 'u.id', '=', 'im.user_id')
            ->where('im.inventory_id', $product->inventory_id);

        $totalMovements = (clone $movementsQuery)->count();

        $lastMovement = (clone $movementsQuery)
            ->orderByDesc('im.created_at')
            ->value('im.created_at');

        $perPage = 10;
        $page = max(1, (int) $request->input('page', 1));

        $paginator = (clone $movementsQuery)
            ->select(
                'im.id',
                'im.movement_type',
                'im.motivo',
                'im.quantity',
                'im.current_stock',
                'im.created_at',
                's.name as size_name',
                DB::raw("CASE
                    WHEN u.id IS NULL OR u.username IS NULL OR u.username = '' THEN '-'
                    ELSE u.username
                END as user_name")
            )
            ->orderByDesc('im.created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        $movements = $paginator->map(function ($m) {
                $isEntrada = $m->quantity >= 0;
                $sizeLabel = $m->size_name ?: '-';

                return [
                    'id' => $m->id,
                    'size_name' => $sizeLabel,
                    'tipo' => $isEntrada ? 'Entrada' : 'Salida',
                    'motivo' => $m->motivo ?: $this->movementTypeLabel($m->movement_type),
                    'cantidad' => ($isEntrada ? '+' : '') . $m->quantity,
                    'current_stock' => $m->current_stock,
                    'created_at' => $m->created_at,
                    'user' => $m->user_name ?: '-',
                ];
            })
            ->all();

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->product_name,
                'sku' => $product->sku,
                'category' => $product->category_name ?: null,
                'collection' => $product->collection_name ?: 'Sin Colección',
                'color' => $product->color_name ?: null,
                'gender' => $product->gender,
                'status' => $product->status,
                'availability' => $this->availabilityLabel((int) ($product->current_stock ?? 0), (int) ($product->minimum_stock ?? 0)),
                'primary_image' => $product->primary_image ? '/storage/' . $product->primary_image : null,
            ],
            'stock_total' => (int) ($product->current_stock ?? 0),
            'total_sizes' => $totalSizes,
            'total_movements' => $totalMovements,
            'last_movement' => $lastMovement,
            'movements' => $movements,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $perPage,
                'total' => $totalMovements,
            ],
        ]);
    }

    /**
     * Exporta los movimientos del producto (todas sus tallas) dentro de un
     * rango de fechas opcional. Genera un archivo compatible con Excel.
     */
    public function export(Request $request, $productId): StreamedResponse
    {
        $product = $this->findProduct($productId);

        if (! $product) {
            abort(404);
        }

        $fromInput = trim((string) $request->input('from', ''));
        $toInput = trim((string) $request->input('to', ''));

        $movementsQuery = DB::table('inventory_movements as im')
            ->leftJoin('sizes as s', 's.id', '=', 'im.size_id')
            ->leftJoin('users as u', 'u.id', '=', 'im.user_id')
            ->where('im.inventory_id', $product->inventory_id);

        $periodLabel = 'Historial completo';

        if ($fromInput !== '' || $toInput !== '') {
            try {
                $from = $fromInput !== '' ? Carbon::createFromFormat('Y-m-d', $fromInput)->startOfDay() : null;
                $to = $toInput !== '' ? Carbon::createFromFormat('Y-m-d', $toInput)->endOfDay() : null;
            } catch (\Throwable $e) {
                abort(422, 'Rango de fechas inválido.');
            }

            if ($from && $to && $from->gt($to)) {
                [$from, $to] = [$to, $from];
                [$fromInput, $toInput] = [$toInput, $fromInput];
            }

            if ($from && $to) {
                $movementsQuery->whereBetween('im.created_at', [$from, $to]);
                $periodLabel = $from->format('d/m/Y') . ' - ' . $to->format('d/m/Y');
            } elseif ($from) {
                $movementsQuery->where('im.created_at', '>=', $from);
                $periodLabel = 'Desde ' . $from->format('d/m/Y');
            } elseif ($to) {
                $movementsQuery->where('im.created_at', '<=', $to);
                $periodLabel = 'Hasta ' . $to->format('d/m/Y');
            }
        }

        $movements = $movementsQuery
            ->select([
                'im.quantity',
                'im.motivo',
                'im.movement_type',
                'im.current_stock',
                'im.created_at',
                's.name as size_name',
                'u.username',
                'u.first_name',
                'u.last_name',
                'u.email',
            ])
            ->orderBy('im.created_at')
            ->get();

        $sizeLabels = DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $productId)
            ->where('ps.status', 'ACTIVE')
            ->orderBy('s.id')
            ->pluck('s.name')
            ->implode(', ');

        $fileName = 'movimientos_' . $product->sku . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () use ($product, $movements, $sizeLabels, $periodLabel) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputs($handle, "\xEF\xBB\xBF");

            // Encabezado con la información del producto
            fputcsv($handle, ["Producto: {$product->product_name}"], ';');
            fputcsv($handle, ["SKU: {$product->sku}"], ';');
            fputcsv($handle, ['Categoria: ' . ($product->category_name ?: '')], ';');
            fputcsv($handle, ['Colección: ' . ($product->collection_name ?: 'Sin Colección')], ';');
            fputcsv($handle, ['Color: ' . ($product->color_name ?: '')], ';');
            fputcsv($handle, ['Género: ' . $this->genderLabel($product->gender)], ';');
            fputcsv($handle, ["Talla(s): {$sizeLabels}"], ';');
            fputcsv($handle, ["Periodo: {$periodLabel}"], ';');
            fputcsv($handle, [], ';');

            // Cabecera de columnas
            fputcsv($handle, [
                'Talla', 'Tipo', 'Motivo', 'Cantidad', 'Stock Actual',
                'Usuario', 'Nombres', 'Apellidos', 'Correo', 'Último Movimiento',
            ], ';');

            foreach ($movements as $m) {
                $isEntrada = $m->quantity >= 0;

                fputcsv($handle, [
                    $m->size_name ?: '-',
                    $isEntrada ? 'Entrada' : 'Salida',
                    $m->motivo ?: $this->movementTypeLabel($m->movement_type),
                    ($isEntrada ? '+' : '') . $m->quantity,
                    $m->current_stock,
                    $m->username ?: '-',
                    $m->first_name ?? '',
                    $m->last_name ?? '',
                    $m->email ?? '',
                    $m->created_at ? date('d/m/Y, h:i a', strtotime($m->created_at)) : '',
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function findProduct($productId)
    {
        return DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('collections as col', 'col.id', '=', 'p.collection_id')
            ->leftJoin('colors as colr', 'colr.id', '=', 'p.color_id')
            ->leftJoin('inventories as inv', 'inv.product_id', '=', 'p.id')
            ->where('p.id', $productId)
            ->select([
                'p.id',
                'p.sku',
                'p.name as product_name',
                'p.gender',
                'p.status',
                'c.name as category_name',
                'col.name as collection_name',
                'colr.name as color_name',
                'inv.id as inventory_id',
                'inv.current_stock',
                'inv.minimum_stock',
            ])
            ->first();
    }

    private function availabilityLabel($stock, $minimumStock)
    {
        if ($stock <= 0) {
            return 'Agotado';
        }

        if ($stock <= $minimumStock) {
            return 'Stock bajo';
        }

        return 'En stock';
    }

    private function genderLabel($gender)
    {
        return match ($gender) {
            'WOMAN' => 'Mujer',
            'MAN' => 'Hombre',
            'KIDS' => 'Niños',
            'UNISEX' => 'Unisex',
            default => $gender ?? '',
        };
    }

    private function movementTypeLabel($type)
    {
        return match ($type) {
            'PURCHASE' => 'Compra',
            'SALE' => 'Venta web',
            'ADJUSTMENT' => 'Ajuste',
            'RETURN' => 'Devolución',
            'DAMAGED' => 'Defectuoso',
            'MANUFACTURE' => 'Fabricación',
            default => $type ?? 'Movimiento',
        };
    }
}
