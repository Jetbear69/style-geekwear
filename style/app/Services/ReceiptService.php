<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use RuntimeException;

class ReceiptService
{
    public function generate(Payment $payment): string
    {
        $payment->loadMissing(['order.customer']);

        $order = $payment->order;
        if (! $order) {
            throw new RuntimeException('El pago no tiene un pedido asociado.');
        }

        $customer = $order->customer;

        $items = DB::table('order_items as oi')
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
                $image = DB::table('product_images')
                    ->where('product_id', $item->product_id)
                    ->where('is_primary', 1)
                    ->value('image_path');
                $item->image_url = $image ? '/storage/'.$image : null;

                return $item;
            });

        $receiptBusinessName = Setting::get('receipt_business_name', 'Style');
        $receiptTaxId = Setting::get('receipt_tax_id', '');
        $receiptAddress = Setting::get('receipt_address', '');
        $receiptPhone = Setting::get('receipt_phone', '');
        $receiptEmail = Setting::get('receipt_email', '');
        $receiptFooter = Setting::get('receipt_footer', 'Gracias por tu compra. ¡Esperamos verte nuevamente!');

        $imagePath = public_path('images/logo-pdf.png');
        if (! file_exists($imagePath)) {
            $imagePath = public_path('images/logo.png');
        }
        $image = null;

        if (file_exists($imagePath)) {
            $type = pathinfo($imagePath, PATHINFO_EXTENSION);
            $data = file_get_contents($imagePath);
            $image = 'data:image/'.$type.';base64,'.base64_encode($data);
        }

        $html = view('pdfs.receipt', compact(
            'receiptBusinessName',
            'receiptTaxId',
            'receiptAddress',
            'receiptPhone',
            'receiptEmail',
            'receiptFooter',
            'order',
            'customer',
            'items',
            'payment',
            'image'
        ))->render();

        $mpdf = new Mpdf([
            'mode' => 'c',
            'format' => [80, 300],
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
        ]);
        $mpdf->setAutoPageBreak(false);
        $mpdf->WriteHTML($html);

        return $mpdf->output('', Destination::STRING_RETURN);
    }
}
