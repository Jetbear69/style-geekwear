<?php

namespace App\Http\Controllers\Admin;

use App\Services\MercadoPagoService;
use App\Services\PaymentService;
use App\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\StreamedResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly ReceiptService $receiptService,
        private readonly MercadoPagoService $mercadoPagoService
    ) {}

    public function index(Request $request): View|JsonResponse|Response
    {
        $filters = $this->paymentService->extractFilters($request);
        $hasActiveFilters = $this->paymentService->hasActiveFilters($filters);

        $payments = $this->paymentService->buildQuery($filters)
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->view('payments._table', compact('payments', 'hasActiveFilters'));
        }

        return view('payments.index', compact('payments', 'hasActiveFilters'));
    }

    /**
     * Detalle del pago con pedido, cliente y dirección.
     */
    public function show(int $payment): JsonResponse
    {
        $payment = \App\Models\Payment::with(['order.customer', 'order.address'])->find($payment);

        if (! $payment) {
            return response()->json(['success' => false, 'message' => 'Pago no encontrado.'], 404);
        }

        $order = $payment->order;

        $items = $order ? \Illuminate\Support\Facades\DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->leftJoin('sizes as s', 's.id', '=', 'oi.size_id')
            ->where('oi.order_id', $order->id)
            ->select([
                'oi.product_id',
                'oi.quantity',
                'oi.unit_price',
                'oi.subtotal',
                'p.name as product_name',
                'p.sku as product_sku',
                's.name as size_name',
            ])
            ->get()
            ->map(function ($item) {
                $image = \Illuminate\Support\Facades\DB::table('product_images')
                    ->where('product_id', $item->product_id)
                    ->where('is_primary', 1)
                    ->value('image_path');
                $item->image_url = $image ? '/storage/'.$image : null;

                return $item;
            }) : collect();

        return response()->json([
            'id' => $payment->id,
            'transaction_code' => $payment->transaction_code,
            'method' => $payment->payment_method,
            'method_label' => $payment->payment_method_label,
            'method_icon_url' => $payment->payment_method_icon_url,
            'method_fallback_icon' => $payment->payment_method_fallback_icon,
            'status' => $payment->payment_status,
            'status_label' => $payment->payment_status_label,
            'status_color' => $payment->payment_status_color,
            'provider' => $payment->provider,
            'amount' => (float) $payment->amount,
            'paid_at' => $payment->paid_at?->format('d/m/Y h:i A'),
            'created_at' => $payment->created_at?->format('d/m/Y h:i A'),
            'order' => $order ? [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status_label' => $order->status_label,
                'status_color' => $order->status_color,
                'origin_label' => $order->origin === 'WEB' ? 'Web' : 'Manual',
                'origin_is_web' => $order->origin === 'WEB',
                'type' => $order->type,
                'subtotal' => (float) $order->subtotal,
                'shipping_cost' => (float) $order->shipping_cost,
                'shipping_type_label' => $order->shipping_type_label,
                'total' => (float) $order->total,
                'created_at' => $order->created_at?->format('d/m/Y h:i A'),
                'customer_name' => $order->customer?->full_name ?? '-',
                'customer_dni' => $order->customer?->dni ?? '-',
                'customer_phone' => $order->customer?->phone ?? '-',
                'customer_email' => $order->customer?->email ?? '-',
                'address_line' => $order->address?->address_line ?? '-',
                'district' => $order->address?->district ?? '-',
                'notes' => $order->notes,
            ] : null,
            'items' => $items,
        ]);
    }

    /**
     * Confirmar manualmente un pago pendiente (Yape/Plin/Transferencia).
     */
    public function confirm(int $payment): JsonResponse
    {
        try {
            $payment = $this->paymentService->confirm($payment);

            return response()->json([
                'success' => true,
                'message' => "El pago {$payment->transaction_code} fue confirmado correctamente.",
                'status' => $payment->payment_status,
                'status_label' => $payment->payment_status_label,
                'status_color' => $payment->payment_status_color,
                'paid_at' => $payment->paid_at?->format('d/m/Y h:i A'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Consultar Mercado Pago y sincronizar el estado real del pago.
     */
    public function sync(int $payment): JsonResponse
    {
        $payment = \App\Models\Payment::with('order')->find($payment);

        if (! $payment) {
            return response()->json(['success' => false, 'message' => 'Pago no encontrado.'], 404);
        }

        if ($payment->provider !== 'MERCADOPAGO' || ! $payment->order) {
            return response()->json(['success' => false, 'message' => 'Este pago no pertenece a Mercado Pago.'], 422);
        }

        try {
            $synced = $this->mercadoPagoService->syncFromProvider($payment->order);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo consultar Mercado Pago. Inténtalo de nuevo.',
            ], 422);
        }

        if (! $synced) {
            return response()->json(['success' => false, 'message' => 'No se encontraron pagos para este pedido en Mercado Pago.'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => $synced->payment_status === 'APPROVED'
                ? 'Pago aprobado y pedido actualizado.'
                : 'Pago sincronizado con Mercado Pago.',
            'status' => $synced->payment_status,
            'status_label' => $synced->payment_status_label,
            'status_color' => $synced->payment_status_color,
            'paid_at' => $synced->paid_at?->format('d/m/Y h:i A'),
        ]);
    }

    /**
     * Generar comprobante PDF del pago
     */
    public function generateReceipt(int $payment)
    {
        $payment = \App\Models\Payment::with(['order.customer', 'order.address'])->find($payment);

        if (! $payment) {
            return response()->json(['success' => false, 'message' => 'Pago no encontrado.'], 404);
        }

        $order = $payment->order;
        $content = $this->receiptService->generate($payment);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="comprobante_'.$order->order_number.'.pdf"',
        ]);
    }

    /**
     * Exportar pagos a CSV, aplicando los mismos filtros de la vista.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->paymentService->extractFilters($request);
        $payments = $this->paymentService->buildQuery($filters)->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="pagos_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($payments) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['N° Transacción', 'Cliente', 'DNI', 'Teléfono', 'N° pedido', 'Origen', 'Tipo', 'Método de pago', 'Monto', 'Estado', 'Fecha del pago'], ';');
            foreach ($payments as $payment) {
                $customer = $payment->order?->customer;
                fputcsv($handle, [
                    $payment->transaction_code ?? 'PAG-00001',
                    $customer?->full_name ?? '-',
                    $customer?->dni ?? '-',
                    $customer?->phone ?? '-',
                    $payment->order?->order_number ?? '-',
                    $payment->order?->origin === 'WEB' ? 'Web' : 'Manual',
                    $payment->order?->type ?? 'Venta',
                    $payment->payment_method_label ?? 'Transferencia',
                    $payment->amount,
                    $payment->payment_status_label ?? 'Pagado',
                    $payment->paid_at?->format('d/m/Y h:i A') ?? '-',
                ], ';');
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
