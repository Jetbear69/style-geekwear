<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Shipment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SummaryController extends Controller
{
    public function index(): JsonResponse
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $week = $now->copy()->startOfWeek();
        $month = $now->copy()->startOfMonth();

        $paid = Order::query()
            ->where('payment_status', 'PAID')
            ->where('status', '!=', 'CANCEL');

        $salesToday = (float) (clone $paid)->where('created_at', '>=', $today)->sum('total');
        $salesWeek = (float) (clone $paid)->where('created_at', '>=', $week)->sum('total');
        $salesMonth = (float) (clone $paid)->where('created_at', '>=', $month)->sum('total');

        $ordersToday = Order::where('created_at', '>=', $today)->count();

        $pendingOrders = Order::query()
            ->whereIn('status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP'])
            ->count();

        $pendingPayments = Order::query()
            ->where('payment_status', 'PENDING')
            ->where('status', '!=', 'CANCEL')
            ->count();

        $shipmentsInTransit = Shipment::where('shipment_status', 'SHIPPING')->count();

        $lowStock = Inventory::query()
            ->where('current_stock', '>', 0)
            ->where('minimum_stock', '>', 0)
            ->whereColumn('current_stock', '<=', 'minimum_stock')
            ->count();

        $outOfStock = Inventory::where('current_stock', '<=', 0)->count();

        $seriesStart = $now->copy()->subDays(6)->startOfDay();
        $dailyRows = Order::query()
            ->where('payment_status', 'PAID')
            ->where('status', '!=', 'CANCEL')
            ->where('created_at', '>=', $seriesStart)
            ->selectRaw('DATE(created_at) as day, SUM(total) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $daily = collect(range(6, 0))->map(function (int $offset) use ($now, $dailyRows) {
            $date = $now->copy()->subDays($offset);
            $key = $date->toDateString();

            return [
                'date' => $key,
                'label' => $date->isoFormat('ddd D'),
                'total' => (float) ($dailyRows[$key] ?? 0),
            ];
        })->values();

        $recentOrders = Order::with('customer')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer' => $order->customer?->full_name ?? 'Cliente',
                'total' => (float) $order->total,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'payment_status' => $order->payment_status,
                'payment_status_label' => $order->payment_status_label,
                'created_at' => $order->created_at?->toIso8601String(),
            ]);

        $lowStockItems = Inventory::with('product')
            ->where('current_stock', '>', 0)
            ->where('minimum_stock', '>', 0)
            ->whereColumn('current_stock', '<=', 'minimum_stock')
            ->orderBy('current_stock')
            ->take(5)
            ->get()
            ->map(fn (Inventory $inventory) => [
                'product_id' => $inventory->product_id,
                'name' => $inventory->product?->name ?? 'Producto',
                'sku' => $inventory->product?->sku,
                'current_stock' => (int) $inventory->current_stock,
                'minimum_stock' => (int) $inventory->minimum_stock,
            ]);

        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.payment_status', 'PAID')
            ->where('orders.status', '!=', 'CANCEL')
            ->where('orders.created_at', '>=', $month)
            ->selectRaw('products.id, products.name, products.sku, SUM(order_items.quantity) as units, SUM(order_items.subtotal) as revenue')
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('units')
            ->take(5)
            ->get()
            ->map(fn ($row) => [
                'product_id' => (int) $row->id,
                'name' => $row->name,
                'sku' => $row->sku,
                'units' => (int) $row->units,
                'revenue' => (float) $row->revenue,
            ]);

        return response()->json([
            'generated_at' => $now->toIso8601String(),
            'currency' => 'PEN',
            'sales' => [
                'today' => $salesToday,
                'week' => $salesWeek,
                'month' => $salesMonth,
            ],
            'counters' => [
                'orders_today' => $ordersToday,
                'pending_orders' => $pendingOrders,
                'pending_payments' => $pendingPayments,
                'shipments_in_transit' => $shipmentsInTransit,
                'low_stock' => $lowStock,
                'out_of_stock' => $outOfStock,
            ],
            'daily_sales' => $daily,
            'recent_orders' => $recentOrders,
            'low_stock_items' => $lowStockItems,
            'top_products' => $topProducts,
        ]);
    }
}
