<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'period' => ['nullable', 'in:today,week,month,all'],
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $query = Order::with('customer')
            ->where('payment_status', 'PAID')
            ->where('status', '!=', 'CANCEL');

        $this->applyPeriod($query, $data['period'] ?? 'month', $data['date_from'] ?? null, $data['date_to'] ?? null);

        if (! empty($data['search'])) {
            $search = trim($data['search']);
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function (Builder $customer) use ($search) {
                        $customer->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('dni', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $totals = (clone $query)
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total), 0) as total')
            ->first();

        $orders = $query->latest()
            ->paginate($data['per_page'] ?? 15)
            ->through(fn (Order $order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer' => $order->customer?->full_name ?? 'Cliente',
                'total' => (float) $order->total,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'payment_method' => $order->payment_method,
                'payment_method_label' => $this->paymentMethodLabel($order->payment_method),
                'origin' => $order->origin,
                'created_at' => $order->created_at?->toIso8601String(),
            ]);

        $count = (int) ($totals->orders ?? 0);
        $total = (float) ($totals->total ?? 0);

        return response()->json([
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'orders' => $count,
                'amount' => $total,
                'average' => $count > 0 ? round($total / $count, 2) : 0,
                'period' => $data['period'] ?? 'month',
            ],
        ]);
    }

    private function applyPeriod(Builder $query, string $period, ?string $from, ?string $to): void
    {
        $now = Carbon::now();

        if ($from || $to) {
            if ($from) {
                $query->where('created_at', '>=', Carbon::parse($from)->startOfDay());
            }

            if ($to) {
                $query->where('created_at', '<=', Carbon::parse($to)->endOfDay());
            }

            return;
        }

        match ($period) {
            'today' => $query->where('created_at', '>=', $now->copy()->startOfDay()),
            'week' => $query->where('created_at', '>=', $now->copy()->startOfWeek()),
            'month' => $query->where('created_at', '>=', $now->copy()->startOfMonth()),
            default => null,
        };
    }

    private function paymentMethodLabel(?string $method): string
    {
        return match (strtoupper((string) $method)) {
            'YAPE' => 'Yape',
            'PLIN' => 'Plin',
            'TRANSFER' => 'Transferencia',
            'CARD' => 'Tarjeta',
            'CASH' => 'Efectivo',
            default => 'No especificado',
        };
    }
}
