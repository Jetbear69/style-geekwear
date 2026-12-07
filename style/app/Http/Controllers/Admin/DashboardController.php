<?php

namespace App\Http\Controllers\Admin;

use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\ProductSize;
use App\Models\User;
use App\Services\ActivityLogService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfPrevMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfPrevMonth = $now->copy()->subMonth()->endOfMonth();

        $monthlySales = $this->sumOrders($startOfMonth, $now, ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED']);
        $prevMonthSales = $this->sumOrders($startOfPrevMonth, $endOfPrevMonth, ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED']);

        $monthlyOrders = Order::where('created_at', '>=', $startOfMonth)->count();
        $prevMonthOrders = Order::whereBetween('created_at', [$startOfPrevMonth, $endOfPrevMonth])->count();

        $completedOrders = Order::where('created_at', '>=', $startOfMonth)->where('status', 'DELIVERED')->count();
        $prevMonthCompleted = Order::whereBetween('created_at', [$startOfPrevMonth, $endOfPrevMonth])->where('status', 'DELIVERED')->count();

        $cancelledOrders = Order::where('created_at', '>=', $startOfMonth)->where('status', 'CANCEL')->count();
        $prevMonthCancelled = Order::whereBetween('created_at', [$startOfPrevMonth, $endOfPrevMonth])->where('status', 'CANCEL')->count();

        $newCustomers = Customer::where('created_at', '>=', $startOfMonth)->count();
        $prevMonthCustomers = Customer::whereBetween('created_at', [$startOfPrevMonth, $endOfPrevMonth])->count();

        $completionRate = $monthlyOrders > 0 ? round(($completedOrders / $monthlyOrders) * 100, 1) : 0;
        $cancellationRate = $monthlyOrders > 0 ? round(($cancelledOrders / $monthlyOrders) * 100, 1) : 0;

        $sparklineStart = $now->copy()->subDays(13)->startOfDay();
        $sparklineSales = $this->buildDailySparkline($sparklineStart, 14, ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED']);
        $sparklineOrders = $this->buildDailyCountSparkline(Order::class, $sparklineStart, 14);
        $sparklineCompleted = $this->buildDailyCountSparkline(Order::class, $sparklineStart, 14, ['status' => 'DELIVERED']);
        $sparklineCancelled = $this->buildDailyCountSparkline(Order::class, $sparklineStart, 14, ['status' => 'CANCEL']);
        $sparklineCustomers = $this->buildDailyCountSparkline(Customer::class, $sparklineStart, 14);

        $statistics = $this->buildStatistics($now);
        $orderStatusData = [
            'preparing' => Order::where('status', 'PREPARING')->count(),
            'packed' => Order::where('status', 'PACKED')->count(),
            'shipped' => Order::where('status', 'SHIPPING')->count(),
            'ready_for_pickup' => Order::where('status', 'READY_FOR_PICKUP')->count(),
            'delivered' => Order::where('status', 'DELIVERED')->count(),
            'cancelled' => Order::where('status', 'CANCEL')->count(),
        ];

        $ordersQuery = Order::with('customer')->latest();
        $recentActivities = ActivityLogService::recent(5);

        $user = auth()->user();
        $fullUserName = collect([$user->first_name, strtok($user->full_name, ' '), $user->username, $user->email])
            ->first(fn ($value) => filled($value) && $value !== 'Usuario') ?? 'Administrador';
        $userFirstName = explode(' ', trim($fullUserName))[0] ?? $fullUserName;

        Carbon::setLocale('es');
        $todayDate = Carbon::now('America/Lima')->isoFormat('D [de] MMMM, YYYY');

        $monthlyTargetValue = DB::table('settings')->where('config_key', 'income_target_month')->value('config_value');
        $monthlyTarget = $monthlyTargetValue !== null ? (float) $monthlyTargetValue : null;

        $todaySales = $this->sumOrders($now->copy()->startOfDay(), $now, ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED']);
        $dailyTargetValue = DB::table('settings')->where('config_key', 'income_target_day')->value('config_value');
        $dailyTarget = $dailyTargetValue !== null ? (float) $dailyTargetValue : ($monthlyTarget !== null ? round($monthlyTarget / max($now->daysInMonth, 1), 2) : 0);
        $todayTrend = $dailyTarget > 0 ? ($todaySales >= $dailyTarget ? 'up' : 'down') : 'up';
        $todayTrendValue = $dailyTarget > 0 ? round(abs(($todaySales - $dailyTarget) / $dailyTarget * 100), 0) : 0;
        $daysPassed = $now->day;
        $projectedMonthly = $daysPassed > 0 ? round(($monthlySales / $daysPassed) * $now->daysInMonth, 2) : $monthlySales;
        $projTrend = $monthlyTarget > 0 && $projectedMonthly >= $monthlyTarget ? 'up' : 'down';
        $projTrendValue = $monthlyTarget > 0 ? round(abs(($projectedMonthly - $monthlyTarget) / $monthlyTarget * 100), 0) : 0;

        $topProductSales = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as sold_units'))
            ->groupBy('order_items.product_id')
            ->orderByDesc('sold_units')
            ->take(5)
            ->get();

        $trendingProducts = Inventory::with(['product.category', 'product.collection'])
            ->whereIn('product_id', $topProductSales->pluck('product_id'))
            ->get()
            ->sortBy(fn ($inventory) => $topProductSales->search(fn ($sale) => $sale->product_id === $inventory->product_id))
            ->values();

        // Enriquecer con imagen primaria desde product_images
        foreach ($trendingProducts as $inventory) {
            $inventory->product->primary_image = DB::table('product_images')
                ->where('product_id', $inventory->product_id)
                ->where('is_primary', 1)
                ->value('image_path');
            $inventory->sold_units = (int) ($topProductSales->firstWhere('product_id', $inventory->product_id)->sold_units ?? 0);
        }

        return view('dashboard', [
            'userName' => $fullUserName,
            'userFirstName' => $userFirstName,
            'todayDate' => $todayDate,
            'todaySales' => $todaySales,
            'dailyTarget' => $dailyTarget,
            'todayTrend' => $todayTrend,
            'todayTrendValue' => $todayTrendValue,
            'projectedMonthly' => $projectedMonthly,
            'projTrend' => $projTrend,
            'projTrendValue' => $projTrendValue,
            'currency' => DB::table('settings')->where('config_key', 'currency')->value('config_value') ?? 'PEN',

            'kpis' => [
                [
                    'title' => 'Ventas Totales',
                    'value' => $monthlySales,
                    'trend' => $this->calculateTrend($monthlySales, $prevMonthSales),
                    'hint' => 'vs. mes anterior',
                    'icon' => 'shopping-cart',
                    'iconColor' => '#7C3AED',
                    'iconBgStyle' => 'background-color: rgba(124, 58, 237, 0.1);',
                    'isMoney' => true,
                    'lineColor' => '#7C3AED',
                    'lineFillColor' => 'rgba(124, 58, 237, 0.15)',
                    'sparkline' => $sparklineSales,
                ],
                [
                    'title' => 'Pedidos Totales',
                    'value' => $monthlyOrders,
                    'trend' => $this->calculateTrend($monthlyOrders, $prevMonthOrders),
                    'hint' => 'vs. mes anterior',
                    'icon' => 'clipboard',
                    'iconColor' => '#3B82F6',
                    'iconBgStyle' => 'background-color: rgba(59, 130, 246, 0.1);',
                    'isCount' => true,
                    'lineColor' => '#3B82F6',
                    'lineFillColor' => 'rgba(59, 130, 246, 0.15)',
                    'sparkline' => $sparklineOrders,
                ],
                [
                    'title' => 'Pedidos Completados',
                    'value' => $completedOrders,
                    'trend' => $this->calculateTrend($completedOrders, $prevMonthCompleted),
                    'hint' => 'vs. mes anterior',
                    'icon' => 'check-badge',
                    'iconColor' => '#10B981',
                    'iconBgStyle' => 'background-color: rgba(16, 185, 129, 0.1);',
                    'isCount' => true,
                    'lineColor' => '#10B981',
                    'lineFillColor' => 'rgba(16, 185, 129, 0.15)',
                    'sparkline' => $sparklineCompleted,
                ],
                [
                    'title' => 'Pedidos Cancelados',
                    'value' => $cancelledOrders,
                    'trend' => [
                        'value' => $cancellationRate,
                        'direction' => $cancelledOrders <= $prevMonthCancelled ? 'up' : 'down',
                    ],
                    'hint' => 'vs. mes anterior',
                    'icon' => 'x-circle',
                    'iconColor' => '#EF4444',
                    'iconBgStyle' => 'background-color: rgba(239, 68, 68, 0.1);',
                    'isCount' => true,
                    'invertTrend' => true,
                    'lineColor' => '#EF4444',
                    'lineFillColor' => 'rgba(239, 68, 68, 0.15)',
                    'sparkline' => $sparklineCancelled,
                ],
                [
                    'title' => 'Nuevos Clientes',
                    'value' => $newCustomers,
                    'trend' => $this->calculateTrend($newCustomers, $prevMonthCustomers),
                    'hint' => 'vs. mes anterior',
                    'icon' => 'user-group',
                    'iconColor' => '#8B5CF6',
                    'iconBgStyle' => 'background-color: rgba(139, 92, 246, 0.1);',
                    'isCount' => true,
                    'lineColor' => '#8B5CF6',
                    'lineFillColor' => 'rgba(139, 92, 246, 0.15)',
                    'sparkline' => $sparklineCustomers,
                ],
            ],

            'targetPeriods' => $this->buildTargetPeriods($now, $monthlyTarget),
            'statistics' => $statistics,
            'orderStatusData' => $orderStatusData,

            'recentOrders' => $ordersQuery->take(25)->get(),
            'lowStockProducts' => ProductSize::with(['product.primaryImage', 'size'])
                ->critical()
                ->orderBy('stock')
                ->take(8)
                ->get(),
            'recentActivities' => $recentActivities,
            'newOrdersCount' => Order::where('created_at', '>=', $now->copy()->subDays(7))->count(),
            'trendingProducts' => $trendingProducts,
        ]);
    }

    private function buildStatistics(Carbon $now): array
    {
        $monthNames = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        return [
            'week' => $this->buildPeriodComparison(
                $now->copy()->startOfWeek(Carbon::MONDAY),
                7,
                'day',
                ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
                'week'
            ),
            'month' => $this->buildPeriodComparison(
                $now->copy()->startOfMonth(),
                $now->daysInMonth,
                'day',
                array_map(fn ($day) => str_pad((string) $day, 2, '0', STR_PAD_LEFT) . ' ' . $monthNames[$now->month - 1], range(1, $now->daysInMonth))
            ),
            'year' => $this->buildPeriodComparison(
                $now->copy()->startOfYear(),
                12,
                'month',
                ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic']
            ),
        ];
    }

    private function buildPeriodComparison(Carbon $currentStart, int $points, string $unit, array $labels, ?string $previousOffset = null): array
    {
        $previousStart = match ($previousOffset ?? $unit) {
            'month' => $currentStart->copy()->subYear(),
            'week' => $currentStart->copy()->subWeek(),
            default => $currentStart->copy()->subMonth(),
        };
        $current = [];
        $previous = [];

        for ($index = 0; $index < $points; $index++) {
            $currentPoint = $unit === 'month'
                ? $currentStart->copy()->addMonths($index)
                : $currentStart->copy()->addDays($index);
            $previousPoint = $unit === 'month'
                ? $previousStart->copy()->addMonths($index)
                : $previousStart->copy()->addDays($index);

            $currentEnd = $unit === 'month' ? $currentPoint->copy()->endOfMonth() : $currentPoint->copy()->endOfDay();
            $previousEnd = $unit === 'month' ? $previousPoint->copy()->endOfMonth() : $previousPoint->copy()->endOfDay();

            $current[] = $this->sumOrders($currentPoint, $currentEnd, ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED']);
            $previous[] = $this->sumOrders($previousPoint, $previousEnd, ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED']);
        }

        return [
            'labels' => array_values($labels),
            'current' => $current,
            'previous' => $previous,
            'hasData' => max(array_merge($current, $previous)) > 0,
        ];
    }

    private function buildTargetPeriods(Carbon $now, ?float $monthlyTarget): array
    {
        $dayTarget = (float) DB::table('settings')->where('config_key', 'income_target_day')->value('config_value');
        $weekTarget = (float) DB::table('settings')->where('config_key', 'income_target_week')->value('config_value');
        $monthTarget = (float) DB::table('settings')->where('config_key', 'income_target_month')->value('config_value');
        $yearTarget = (float) DB::table('settings')->where('config_key', 'income_target_year')->value('config_value');

        $periods = [
            'day' => [
                'label' => 'Hoy',
                'subtitle' => 'Meta de ingresos / hoy',
                'from' => $now->copy()->startOfDay(),
                'to' => $now,
                'goal' => $dayTarget > 0 ? $dayTarget : null,
            ],
            'week' => [
                'label' => 'Esta semana',
                'subtitle' => 'Meta de ingresos / semana',
                'from' => $now->copy()->startOfWeek(),
                'to' => $now,
                'goal' => $weekTarget > 0 ? $weekTarget : null,
            ],
            'month' => [
                'label' => 'Este mes',
                'subtitle' => 'Meta de ingresos / mes',
                'from' => $now->copy()->startOfMonth(),
                'to' => $now,
                'goal' => $monthTarget > 0 ? $monthTarget : null,
            ],
            'year' => [
                'label' => 'Este año',
                'subtitle' => 'Meta de ingresos / año',
                'from' => $now->copy()->startOfYear(),
                'to' => $now,
                'goal' => $yearTarget > 0 ? $yearTarget : null,
            ],
        ];

        $result = [];

        foreach ($periods as $key => $period) {
            $sales = $this->sumOrders($period['from'], $period['to'], ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED']);
            $revenue = $this->sumOrders($period['from'], $period['to'], ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED']);
            $goal = $period['goal'] !== null ? (float) $period['goal'] : null;
            $progress = $goal !== null && $goal > 0 ? min(100, round(($sales / $goal) * 100, 2)) : 0;
            $direction = $goal !== null && $sales >= $goal ? 'up' : 'down';
            $totalRaised = $sales;
            $salesPercentage = $progress;

            $result[$key] = [
                'label' => $period['label'],
                'subtitle' => $period['subtitle'],
                'progress' => $progress,
                'remaining' => round(max(0, 100 - $progress), 2),
                'goal' => $goal,
                'revenue' => $revenue,
                'sales' => $sales,
                'totalRaised' => $totalRaised,
                'salesPercentage' => $salesPercentage,
                'summary' => 'Los ingresos por ventas actuales son de ' . number_format($sales, 2) . '.',
                'direction' => $direction,
                'hasGoal' => $goal !== null && $goal > 0,
            ];
        }

        return $result;
    }

    private function sumOrders(Carbon $from, Carbon $to, array $statuses): float
    {
        return (float) Order::whereBetween('created_at', [$from, $to])
            ->whereIn('status', $statuses)
            ->sum('total');
    }

    private function calculateTrend(float|int $current, float|int $previous): array
    {
        if ($previous == 0) {
            return [
                'value' => $current > 0 ? 100 : 0,
                'direction' => $current >= $previous ? 'up' : 'down',
            ];
        }

        $change = (($current - $previous) / $previous) * 100;

        return [
            'value' => round(abs($change), 2),
            'direction' => $change >= 0 ? 'up' : 'down',
        ];
    }

    private function buildMonthlyChartData(int $year): array
    {
        $months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        $sales = array_fill(0, 12, 0.0);
        $revenue = array_fill(0, 12, 0.0);
        $cancelled = array_fill(0, 12, 0.0);

        $salesData = Order::selectRaw('MONTH(created_at) as month, SUM(total) as total')
            ->whereYear('created_at', $year)
            ->whereIn('status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
            ->groupBy('month')
            ->pluck('total', 'month');

        $revenueData = Order::selectRaw('MONTH(created_at) as month, SUM(total) as total')
            ->whereYear('created_at', $year)
            ->whereIn('status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
            ->groupBy('month')
            ->pluck('total', 'month');

        $cancelledData = Order::selectRaw('MONTH(created_at) as month, SUM(total) as total')
            ->whereYear('created_at', $year)
            ->where('status', 'CANCEL')
            ->groupBy('month')
            ->pluck('total', 'month');

        foreach (range(1, 12) as $month) {
            $index = $month - 1;
            $sales[$index] = (float) ($salesData[$month] ?? 0);
            $revenue[$index] = (float) ($revenueData[$month] ?? 0);
            $cancelled[$index] = (float) ($cancelledData[$month] ?? 0);
        }

        return [
            'labels' => $months,
            'sales' => $sales,
            'revenue' => $revenue,
            'cancelled' => $cancelled,
        ];
    }

    private function buildYearlyChartData(int $currentYear): array
    {
        $labels = [];
        $sales = [];
        $revenue = [];
        $cancelled = [];

        foreach (range($currentYear - 4, $currentYear) as $year) {
            $labels[] = (string) $year;
            $sales[] = (float) Order::whereYear('created_at', $year)
                ->whereIn('status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
                ->sum('total');
            $revenue[] = (float) Order::whereYear('created_at', $year)
                ->whereIn('status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
                ->sum('total');
            $cancelled[] = (float) Order::whereYear('created_at', $year)
                ->where('status', 'CANCEL')
                ->sum('total');
        }

        return compact('labels', 'sales', 'revenue', 'cancelled');
    }

    private function buildWeeklyChartData(Carbon $now): array
    {
        $labels = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
        $sales = array_fill(0, 7, 0.0);
        $revenue = array_fill(0, 7, 0.0);
        $cancelled = array_fill(0, 7, 0.0);

        $startOfWeek = $now->copy()->startOfWeek(Carbon::MONDAY);
        $endOfWeek = $now->copy()->endOfWeek(Carbon::SUNDAY);

        for ($day = 0; $day < 7; $day++) {
            $date = $startOfWeek->copy()->addDays($day);
            $nextDate = $date->copy()->endOfDay();

            $sales[$day] = (float) Order::whereBetween('created_at', [$date, $nextDate])
                ->whereIn('status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
                ->sum('total');
            $revenue[$day] = (float) Order::whereBetween('created_at', [$date, $nextDate])
                ->whereIn('status', ['PREPARING', 'PACKED', 'SHIPPING', 'READY_FOR_PICKUP', 'DELIVERED'])
                ->sum('total');
            $cancelled[$day] = (float) Order::whereBetween('created_at', [$date, $nextDate])
                ->where('status', 'CANCEL')
                ->sum('total');
        }

        return compact('labels', 'sales', 'revenue', 'cancelled');
    }

    /**
     * Exporta el log de auditoría a CSV.
     */
    public function exportActivities(): StreamedResponse
    {
        $fileName = 'actividades_' . now()->format('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $rows = ActivityLogService::exportRecentAsCsv(200);

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Fecha', 'Usuario', 'Acción', 'Módulo', 'Registro ID', 'Título', 'Detalle'], ';');

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['Fecha'],
                    $row['Usuario'],
                    $row['Acción'],
                    $row['Módulo'],
                    $row['Registro ID'],
                    $row['Título'],
                    $row['Detalle'],
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function buildDailySparkline(Carbon $start, int $days, array $statuses): array
    {
        $data = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $data[] = $this->sumOrders($day->copy()->startOfDay(), $day->copy()->endOfDay(), $statuses);
        }
        return $data;
    }

    private function buildDailyCountSparkline(string $model, Carbon $start, int $days, array $where = []): array
    {
        $data = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $query = $model::whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()]);
            foreach ($where as $col => $val) {
                $query->where($col, $val);
            }
            $data[] = $query->count();
        }
        return $data;
    }

}
