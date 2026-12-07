<?php

namespace App\Http\Controllers\Admin;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    public function index(): View
    {
        $lastClosedMonth = $this->reportService->getLastClosedMonth();

        return view('reports.index', [
            'lastClosedMonth' => $lastClosedMonth,
        ]);
    }

    public function exportVentas(): StreamedResponse
    {
        $dateRange = $this->reportService->getLastClosedMonth();
        $data = $this->reportService->getVentasData($dateRange);

        $fileName = 'Reporte_Ventas_' . $dateRange['month_name'] . '_' . $dateRange['year'] . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () use ($data, $dateRange) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputs($handle, "\xEF\xBB\xBF");

            // === SECCIÓN 1: RESUMEN ===
            fputcsv($handle, ['REPORTE DE VENTAS — STYLE'], ';');
            fputcsv($handle, ['Período', $dateRange['month_name'] . ' ' . $dateRange['year']], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            fputcsv($handle, ['INDICADORES PRINCIPALES'], ';');
            fputcsv($handle, ['Ventas totales', 'S/ ' . number_format($data['summary']->total_sales ?? 0, 2)], ';');
            fputcsv($handle, ['Cantidad de pedidos', $data['summary']->total_orders ?? 0], ';');
            fputcsv($handle, ['Ticket promedio', 'S/ ' . number_format($data['summary']->average_ticket ?? 0, 2)], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            fputcsv($handle, ['VENTAS POR PERÍODO'], ';');
            fputcsv($handle, ['Fecha', 'Cantidad de pedidos', 'Ventas totales'], ';');

            foreach ($data['sales_by_day'] as $day) {
                fputcsv($handle, [
                    date('d/m/Y', strtotime($day->date)),
                    $day->order_count,
                    'S/ ' . number_format($day->daily_sales, 2),
                ], ';');
            }

            fputcsv($handle, [''], ';');
            fputcsv($handle, ['TOTALES DEL PERÍODO'], ';');
            fputcsv($handle, ['Total de pedidos', $data['summary']->total_orders ?? 0], ';');
            fputcsv($handle, ['Total de ventas', 'S/ ' . number_format($data['summary']->total_sales ?? 0, 2)], ';');
            fputcsv($handle, ['Ticket promedio', 'S/ ' . number_format($data['summary']->average_ticket ?? 0, 2)], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            // === SECCIÓN 2: DETALLE DE PEDIDOS ===
            fputcsv($handle, ['DETALLE DE PEDIDOS'], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, ['N° Pedido', 'Fecha', 'Cliente', 'Cantidad de productos', 'Total', 'Estado'], ';');

            foreach ($data['order_details'] as $order) {
                fputcsv($handle, [
                    $order->order_number,
                    date('d/m/Y H:i', strtotime($order->created_at)),
                    $order->customer_name,
                    $order->product_count,
                    'S/ ' . number_format($order->total, 2),
                    $order->status,
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPedidos(): StreamedResponse
    {
        $dateRange = $this->reportService->getLastClosedMonth();
        $data = $this->reportService->getPedidosData($dateRange);

        $fileName = 'Reporte_Pedidos_' . $dateRange['month_name'] . '_' . $dateRange['year'] . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () use ($data, $dateRange) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputs($handle, "\xEF\xBB\xBF");

            // === SECCIÓN 1: RESUMEN ===
            fputcsv($handle, ['REPORTE DE PEDIDOS — STYLE'], ';');
            fputcsv($handle, ['Período', $dateRange['month_name'] . ' ' . $dateRange['year']], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            fputcsv($handle, ['INDICADORES PRINCIPALES'], ';');
            fputcsv($handle, ['Total de pedidos', $data['summary']->total_orders ?? 0], ';');
            fputcsv($handle, ['Pedidos entregados', $data['summary']->delivered_orders ?? 0], ';');
            fputcsv($handle, ['Pedidos cancelados', $data['summary']->cancelled_orders ?? 0], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            fputcsv($handle, ['PEDIDOS POR ESTADO'], ';');
            fputcsv($handle, ['Estado', 'Cantidad de pedidos', 'Porcentaje'], ';');

            foreach ($data['orders_by_status'] as $status) {
                fputcsv($handle, [
                    $status->status,
                    $status->order_count,
                    $status->percentage . '%',
                ], ';');
            }

            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            // === SECCIÓN 2: DETALLE DE PEDIDOS ===
            fputcsv($handle, ['DETALLE DE PEDIDOS'], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, ['N° Pedido', 'Fecha', 'Cliente', 'Total', 'Estado del pedido', 'Estado del pago'], ';');

            foreach ($data['order_details'] as $order) {
                fputcsv($handle, [
                    $order->order_number,
                    date('d/m/Y H:i', strtotime($order->created_at)),
                    $order->customer_name,
                    'S/ ' . number_format($order->total, 2),
                    $order->status,
                    $order->payment_status ?? '-',
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportProductos(): StreamedResponse
    {
        $dateRange = $this->reportService->getLastClosedMonth();
        $data = $this->reportService->getProductosData($dateRange);

        $fileName = 'Reporte_Productos_' . $dateRange['month_name'] . '_' . $dateRange['year'] . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () use ($data, $dateRange) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputs($handle, "\xEF\xBB\xBF");

            // === SECCIÓN 1: RESUMEN ===
            fputcsv($handle, ['REPORTE DE PRODUCTOS — STYLE'], ';');
            fputcsv($handle, ['Período', $dateRange['month_name'] . ' ' . $dateRange['year']], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            fputcsv($handle, ['PRODUCTOS MÁS VENDIDOS'], ';');
            fputcsv($handle, ['Producto', 'SKU', 'Unidades vendidas', 'Ingresos generados'], ';');

            foreach ($data['products_sold'] as $product) {
                fputcsv($handle, [
                    $product->product_name,
                    $product->sku,
                    $product->units_sold,
                    'S/ ' . number_format($product->total_revenue, 2),
                ], ';');
            }

            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            // === SECCIÓN 2: DETALLE DE VENTAS ===
            fputcsv($handle, ['DETALLE DE VENTAS POR PRODUCTO'], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, ['Fecha', 'N° Pedido', 'Producto', 'SKU', 'Cantidad', 'Precio unitario', 'Subtotal'], ';');

            foreach ($data['product_details'] as $detail) {
                fputcsv($handle, [
                    date('d/m/Y H:i', strtotime($detail->created_at)),
                    $detail->order_number,
                    $detail->product_name,
                    $detail->sku,
                    $detail->quantity,
                    'S/ ' . number_format($detail->unit_price, 2),
                    'S/ ' . number_format($detail->subtotal, 2),
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportInventario(): StreamedResponse
    {
        $dateRange = $this->reportService->getLastClosedMonth();
        $data = $this->reportService->getInventarioData($dateRange);

        $fileName = 'Reporte_Inventario_' . $dateRange['month_name'] . '_' . $dateRange['year'] . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () use ($data, $dateRange) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputs($handle, "\xEF\xBB\xBF");

            // === SECCIÓN 1: RESUMEN ===
            fputcsv($handle, ['REPORTE DE INVENTARIO — STYLE'], ';');
            fputcsv($handle, ['Período', $dateRange['month_name'] . ' ' . $dateRange['year']], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            fputcsv($handle, ['INDICADORES PRINCIPALES'], ';');
            fputcsv($handle, ['Total de unidades ingresadas', $data['summary']->total_entries ?? 0], ';');
            fputcsv($handle, ['Total de unidades vendidas/salidas', $data['summary']->total_exits ?? 0], ';');
            fputcsv($handle, ['Total de ajustes', $data['summary']->total_adjustments ?? 0], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            fputcsv($handle, ['PRODUCTOS CON MAYOR MOVIMIENTO'], ';');
            fputcsv($handle, ['Producto', 'SKU', 'Entradas', 'Salidas', 'Ajustes', 'Movimiento total'], ';');

            foreach ($data['products_by_movement'] as $product) {
                fputcsv($handle, [
                    $product->product_name,
                    $product->sku,
                    $product->entries,
                    $product->exits,
                    $product->adjustments,
                    $product->total_movement,
                ], ';');
            }

            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            // === SECCIÓN 2: DETALLE DE MOVIMIENTOS ===
            fputcsv($handle, ['DETALLE DE MOVIMIENTOS'], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, ['Fecha', 'Producto', 'SKU', 'Tipo de movimiento', 'Cantidad', 'Observación'], ';');

            foreach ($data['movement_details'] as $movement) {
                fputcsv($handle, [
                    date('d/m/Y H:i', strtotime($movement->created_at)),
                    $movement->product_name,
                    $movement->sku,
                    $movement->movement_type,
                    $movement->quantity,
                    $movement->observation ?? '-',
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportGeneral(Request $request): StreamedResponse
    {
        $period = $request->get('period', 'current_month');
        $data = $this->reportService->getGeneralReportData($period);

        $fileName = 'Reporte_General_Style_' . str_replace(' ', '_', $data['period_label']) . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () use ($data) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputs($handle, "\xEF\xBB\xBF");

            // === SECCIÓN 1: RESUMEN EJECUTIVO ===
            fputcsv($handle, ['REPORTE GENERAL — STYLE'], ';');
            fputcsv($handle, ['Período', $data['period_label']], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            fputcsv($handle, ['INDICADORES PRINCIPALES'], ';');
            fputcsv($handle, ['Ventas totales', 'S/ ' . number_format($data['executive_summary']->total_sales ?? 0, 2)], ';');
            fputcsv($handle, ['Cantidad de pedidos', $data['executive_summary']->total_orders ?? 0], ';');
            fputcsv($handle, ['Ticket promedio', 'S/ ' . number_format($data['executive_summary']->average_ticket ?? 0, 2)], ';');
            fputcsv($handle, ['Unidades vendidas', $data['executive_summary']->total_units_sold ?? 0], ';');
            fputcsv($handle, ['Clientes con pedidos', $data['executive_summary']->total_customers ?? 0], ';');
            fputcsv($handle, ['Unidades ingresadas al inventario', $data['executive_summary']->total_inventory_entries ?? 0], ';');
            fputcsv($handle, ['Unidades salidas del inventario', $data['executive_summary']->total_inventory_exits ?? 0], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            // === SECCIÓN 2: VENTAS ===
            fputcsv($handle, ['VENTAS POR PERÍODO'], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, ['Período', 'Cantidad de pedidos', 'Ventas totales', 'Ticket promedio'], ';');

            foreach ($data['sales_by_period'] as $period) {
                fputcsv($handle, [
                    $period->period,
                    $period->order_count,
                    'S/ ' . number_format($period->total_sales, 2),
                    'S/ ' . number_format($period->average_ticket, 2),
                ], ';');
            }

            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            // === SECCIÓN 3: PEDIDOS ===
            fputcsv($handle, ['PEDIDOS POR PERÍODO Y ESTADO'], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, ['Período', 'Estado', 'Cantidad'], ';');

            foreach ($data['orders_by_period_status'] as $order) {
                fputcsv($handle, [
                    $order->period,
                    $order->status,
                    $order->order_count,
                ], ';');
            }

            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            // === SECCIÓN 4: PRODUCTOS ===
            fputcsv($handle, ['PRODUCTOS VENDIDOS'], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, ['Producto', 'SKU', 'Unidades vendidas', 'Ingresos'], ';');

            foreach ($data['products_sold'] as $product) {
                fputcsv($handle, [
                    $product->product_name,
                    $product->sku,
                    $product->units_sold,
                    'S/ ' . number_format($product->total_revenue, 2),
                ], ';');
            }

            fputcsv($handle, [''], ';');
            fputcsv($handle, [''], ';');

            // === SECCIÓN 5: INVENTARIO ===
            fputcsv($handle, ['MOVIMIENTOS DE INVENTARIO'], ';');
            fputcsv($handle, [''], ';');
            fputcsv($handle, ['Período', 'Entradas', 'Salidas', 'Ajustes'], ';');

            foreach ($data['inventory_by_period'] as $inventory) {
                fputcsv($handle, [
                    $inventory->period,
                    $inventory->entries,
                    $inventory->exits,
                    $inventory->adjustments,
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
