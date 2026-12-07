<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportService
{
    /**
     * Get the last closed month (previous month)
     */
    public function getLastClosedMonth(): array
    {
        $now = Carbon::now();
        $lastMonth = $now->copy()->subMonth();

        return [
            'year' => $lastMonth->year,
            'month' => $lastMonth->month,
            'month_name' => $this->getSpanishMonthName($lastMonth->month),
            'start_date' => $lastMonth->copy()->startOfMonth(),
            'end_date' => $lastMonth->copy()->endOfMonth(),
        ];
    }

    /**
     * Get Spanish month name
     */
    private function getSpanishMonthName(int $month): string
    {
        $months = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        return $months[$month] ?? '';
    }

    /**
     * Get date range for a period selector
     */
    public function getDateRangeForPeriod(string $period): array
    {
        $now = Carbon::now();

        return match ($period) {
            'current_month' => [
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
                'label' => $this->getSpanishMonthName($now->month) . ' ' . $now->year,
            ],
            'last_month' => [
                'start' => $now->copy()->subMonth()->startOfMonth(),
                'end' => $now->copy()->subMonth()->endOfMonth(),
                'label' => $this->getSpanishMonthName($now->copy()->subMonth()->month) . ' ' . $now->copy()->subMonth()->year,
            ],
            'last_3_months' => [
                'start' => $now->copy()->subMonths(2)->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
                'label' => 'Últimos 3 meses',
            ],
            'last_6_months' => [
                'start' => $now->copy()->subMonths(5)->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
                'label' => 'Últimos 6 meses',
            ],
            'this_year' => [
                'start' => $now->copy()->startOfYear(),
                'end' => $now->copy()->endOfYear(),
                'label' => 'Este año',
            ],
            default => [
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
                'label' => 'Mes actual',
            ],
        };
    }

    /**
     * Get Ventas report data
     */
    public function getVentasData(array $dateRange): array
    {
        $startDate = $dateRange['start_date'];
        $endDate = $dateRange['end_date'];

        // Total sales, orders, and average ticket
        $summary = DB::table('orders as o')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.type', 'VENTA')
            ->selectRaw('
                COUNT(*) as total_orders,
                COALESCE(SUM(o.total), 0) as total_sales,
                COALESCE(AVG(o.total), 0) as average_ticket
            ')
            ->first();

        // Sales by day
        $salesByDay = DB::table('orders as o')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.type', 'VENTA')
            ->selectRaw('
                DATE(o.created_at) as date,
                COUNT(*) as order_count,
                COALESCE(SUM(o.total), 0) as daily_sales
            ')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Order details
        $orderDetails = DB::table('orders as o')
            ->leftJoin('customers as c', 'c.id', '=', 'o.customer_id')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.type', 'VENTA')
            ->select([
                'o.order_number',
                'o.created_at',
                DB::raw('CONCAT(COALESCE(c.first_name, \'\'), \' \', COALESCE(c.last_name, \'\')) as customer_name'),
                DB::raw('(SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as product_count'),
                'o.total',
                'o.status',
            ])
            ->orderBy('o.created_at')
            ->get();

        return [
            'summary' => $summary,
            'sales_by_day' => $salesByDay,
            'order_details' => $orderDetails,
        ];
    }

    /**
     * Get Pedidos report data
     */
    public function getPedidosData(array $dateRange): array
    {
        $startDate = $dateRange['start_date'];
        $endDate = $dateRange['end_date'];

        // Summary by status
        $summary = DB::table('orders as o')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as total_orders,
                SUM(CASE WHEN o.status = \'DELIVERED\' THEN 1 ELSE 0 END) as delivered_orders,
                SUM(CASE WHEN o.status = \'CANCEL\' THEN 1 ELSE 0 END) as cancelled_orders
            ')
            ->first();

        // Orders by status
        $totalOrders = DB::table('orders')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $ordersByStatus = DB::table('orders as o')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->selectRaw('
                o.status,
                COUNT(*) as order_count
            ')
            ->groupBy('o.status')
            ->orderByDesc('order_count')
            ->get()
            ->map(function ($order) use ($totalOrders) {
                $order->percentage = $totalOrders > 0 ? round(($order->order_count / $totalOrders) * 100, 2) : 0;
                return $order;
            });

        // Order details
        $orderDetails = DB::table('orders as o')
            ->leftJoin('customers as c', 'c.id', '=', 'o.customer_id')
            ->leftJoin('payments as p', 'p.order_id', '=', 'o.id')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->select([
                'o.order_number',
                'o.created_at',
                DB::raw('CONCAT(COALESCE(c.first_name, \'\'), \' \', COALESCE(c.last_name, \'\')) as customer_name'),
                'o.total',
                'o.status',
                'p.payment_status',
            ])
            ->orderBy('o.created_at')
            ->get();

        return [
            'summary' => $summary,
            'orders_by_status' => $ordersByStatus,
            'order_details' => $orderDetails,
        ];
    }

    /**
     * Get Productos report data
     */
    public function getProductosData(array $dateRange): array
    {
        $startDate = $dateRange['start_date'];
        $endDate = $dateRange['end_date'];

        // Products sold during period
        $productsSold = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.type', 'VENTA')
            ->selectRaw('
                p.name as product_name,
                p.sku,
                SUM(oi.quantity) as units_sold,
                SUM(oi.subtotal) as total_revenue
            ')
            ->groupBy('p.id', 'p.name', 'p.sku')
            ->orderByDesc('units_sold')
            ->get();

        // Product sales details
        $productDetails = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->leftJoin('sizes as s', 's.id', '=', 'oi.size_id')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.type', 'VENTA')
            ->select([
                'o.created_at',
                'o.order_number',
                'p.name as product_name',
                'p.sku',
                'oi.quantity',
                'oi.unit_price',
                'oi.subtotal',
            ])
            ->orderBy('o.created_at')
            ->get();

        return [
            'products_sold' => $productsSold,
            'product_details' => $productDetails,
        ];
    }

    /**
     * Get Inventario report data
     */
    public function getInventarioData(array $dateRange): array
    {
        $startDate = $dateRange['start_date'];
        $endDate = $dateRange['end_date'];

        // Summary by movement type
        $summary = DB::table('inventory_movements as im')
            ->whereBetween('im.created_at', [$startDate, $endDate])
            ->selectRaw('
                SUM(CASE WHEN im.movement_type = \'PURCHASE\' THEN im.quantity ELSE 0 END) as total_entries,
                SUM(CASE WHEN im.movement_type IN (\'SALE\', \'RETURN\') THEN ABS(im.quantity) ELSE 0 END) as total_exits,
                SUM(CASE WHEN im.movement_type = \'ADJUSTMENT\' THEN ABS(im.quantity) ELSE 0 END) as total_adjustments
            ')
            ->first();

        // Products with most movement
        $productsByMovement = DB::table('inventory_movements as im')
            ->join('inventories as inv', 'inv.id', '=', 'im.inventory_id')
            ->join('products as p', 'p.id', '=', 'inv.product_id')
            ->whereBetween('im.created_at', [$startDate, $endDate])
            ->selectRaw('
                p.name as product_name,
                p.sku,
                SUM(CASE WHEN im.movement_type = \'PURCHASE\' THEN im.quantity ELSE 0 END) as entries,
                SUM(CASE WHEN im.movement_type IN (\'SALE\', \'RETURN\') THEN ABS(im.quantity) ELSE 0 END) as exits,
                SUM(CASE WHEN im.movement_type = \'ADJUSTMENT\' THEN ABS(im.quantity) ELSE 0 END) as adjustments,
                SUM(ABS(im.quantity)) as total_movement
            ')
            ->groupBy('p.id', 'p.name', 'p.sku')
            ->orderByDesc('total_movement')
            ->get();

        // Movement details
        $movementDetails = DB::table('inventory_movements as im')
            ->join('inventories as inv', 'inv.id', '=', 'im.inventory_id')
            ->join('products as p', 'p.id', '=', 'inv.product_id')
            ->leftJoin('sizes as s', 's.id', '=', 'im.size_id')
            ->whereBetween('im.created_at', [$startDate, $endDate])
            ->select([
                'im.created_at',
                'p.name as product_name',
                'p.sku',
                'im.movement_type',
                'im.quantity',
                'im.observation',
            ])
            ->orderBy('im.created_at')
            ->get();

        return [
            'summary' => $summary,
            'products_by_movement' => $productsByMovement,
            'movement_details' => $movementDetails,
        ];
    }

    /**
     * Get General Report data
     */
    public function getGeneralReportData(string $period): array
    {
        $dateRange = $this->getDateRangeForPeriod($period);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        // Executive summary
        $totalUnitsSold = DB::table('order_items as oi')
            ->join('orders as ord', 'ord.id', '=', 'oi.order_id')
            ->whereBetween('ord.created_at', [$startDate, $endDate])
            ->where('ord.type', 'VENTA')
            ->sum('oi.quantity');

        $totalCustomers = DB::table('orders')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->distinct('customer_id')
            ->count('customer_id');

        $totalInventoryEntries = DB::table('inventory_movements')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('movement_type', 'PURCHASE')
            ->sum('quantity');

        $totalInventoryExits = DB::table('inventory_movements')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('movement_type', ['SALE', 'RETURN'])
            ->sum(DB::raw('ABS(quantity)'));

        $executiveSummary = DB::table('orders as o')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.type', 'VENTA')
            ->selectRaw('
                COALESCE(SUM(o.total), 0) as total_sales,
                COUNT(*) as total_orders,
                COALESCE(AVG(o.total), 0) as average_ticket
            ')
            ->first();

        $executiveSummary->total_units_sold = $totalUnitsSold ?? 0;
        $executiveSummary->total_customers = $totalCustomers ?? 0;
        $executiveSummary->total_inventory_entries = $totalInventoryEntries ?? 0;
        $executiveSummary->total_inventory_exits = $totalInventoryExits ?? 0;

        // Sales by period (monthly if multiple months)
        $salesByPeriod = DB::table('orders as o')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.type', 'VENTA')
            ->selectRaw('
                DATE_FORMAT(o.created_at, \'%Y-%m\') as period,
                COUNT(*) as order_count,
                COALESCE(SUM(o.total), 0) as total_sales,
                COALESCE(AVG(o.total), 0) as average_ticket
            ')
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        // Orders by period and status
        $ordersByPeriodStatus = DB::table('orders as o')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->selectRaw('
                DATE_FORMAT(o.created_at, \'%Y-%m\') as period,
                o.status,
                COUNT(*) as order_count
            ')
            ->groupBy('period', 'o.status')
            ->orderBy('period')
            ->orderBy('o.status')
            ->get();

        // Products sold during period
        $productsSold = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.type', 'VENTA')
            ->selectRaw('
                p.name as product_name,
                p.sku,
                SUM(oi.quantity) as units_sold,
                SUM(oi.subtotal) as total_revenue
            ')
            ->groupBy('p.id', 'p.name', 'p.sku')
            ->orderByDesc('units_sold')
            ->get();

        // Inventory movements by period
        $inventoryByPeriod = DB::table('inventory_movements as im')
            ->whereBetween('im.created_at', [$startDate, $endDate])
            ->selectRaw('
                DATE_FORMAT(im.created_at, \'%Y-%m\') as period,
                SUM(CASE WHEN im.movement_type = \'PURCHASE\' THEN im.quantity ELSE 0 END) as entries,
                SUM(CASE WHEN im.movement_type IN (\'SALE\', \'RETURN\') THEN ABS(im.quantity) ELSE 0 END) as exits,
                SUM(CASE WHEN im.movement_type = \'ADJUSTMENT\' THEN ABS(im.quantity) ELSE 0 END) as adjustments
            ')
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return [
            'period_label' => $dateRange['label'],
            'executive_summary' => $executiveSummary,
            'sales_by_period' => $salesByPeriod,
            'orders_by_period_status' => $ordersByPeriodStatus,
            'products_sold' => $productsSold,
            'inventory_by_period' => $inventoryByPeriod,
        ];
    }
}
