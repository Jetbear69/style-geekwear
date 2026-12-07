<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body {
    font-family: 'Courier New', Courier, monospace;
    font-size: 9pt;
    color:#333333;
    background:#ffffff;
    padding:0;
    margin:0;
  }
  .page-wrapper {
    width:80mm;
    margin:0 auto;
  }
  table { table-layout: fixed; word-wrap: break-word; }
  td, th { vertical-align: top; }
  .header {
    background:#000000;
    color:#FFFFFF;
    text-align:center;
    padding:16px 10px 14px;
    width:100%;
  }
  .header img { height:48px; display:block; margin:0 auto 10px; }
  .header .brand {
    font-size:14pt;
    font-weight:bold;
    color:#FFFFFF;
    margin-bottom:4px;
  }
  .header .meta {
    color:#BBBBBB;
    font-size:4pt;
    line-height:1.6;
  }
  table.info {
    width:100%;
    border-collapse:collapse;
    margin-top:10px;
  }
  table.info td {
    padding:5px 8px;
    font-size:8.5pt;
    color:#333333;
  }
  table.info tr:nth-child(odd) td { background:#F0F0F0; }
  table.info tr:nth-child(even) td { background:#FFFFFF; }
  table.info td.label {
    font-weight:bold;
    white-space:nowrap;
    width:40%;
  }
  .dash {
    border-top:1.5px dashed #BBBBBB;
    margin:10px 8px;
  }
  table.products {
    width:100%;
    border-collapse:collapse;
    margin-bottom:2px;
  }
  table.products th {
    background:#000000;
    color:#FFFFFF;
    font-size:8.5pt;
    padding:6px 8px;
    text-align:left;
    font-weight:bold;
  }
  table.products td {
    padding:7px 8px 9px;
    font-size:8.5pt;
    color:#333333;
    border-bottom:1px solid #BBBBBB;
  }
  table.totals {
    width:100%;
    border-collapse:collapse;
    margin:0;
  }
  table.totals td {
    padding:6px 8px;
    font-size:8.5pt;
    color:#333333;
  }
  table.totals .total-row td {
    background:#F0F0F0;
    font-weight:bold;
    font-size:11pt;
    color:#1A1A1A;
    padding:8px;
  }
  table.totals .total-row td.right {
    text-align:right;
  }
  .words {
    font-size:8.5pt;
    color:#333333;
    padding:6px 8px 0;
    text-align:left;
  }
  .section-title {
    text-align:center;
    font-weight:bold;
    font-size:9pt;
    color:#555555;
    padding:8px 0;
  }
  table.payment {
    width:100%;
    border-collapse:collapse;
    padding:0 8px 8px;
  }
  table.payment td {
    padding:2px 8px;
    font-size:8.5pt;
    color:#333333;
  }
  table.payment td.right {
    text-align:right;
  }
  .notes {
    padding:0 8px;
  }
  .notes p {
    color:#888888;
    font-size:8pt;
    line-height:1.5;
    margin-bottom:10px;
  }
  .footer {
    text-align:center;
    padding:6px 8px 14px;
  }
  .footer .thanks {
    font-weight:bold;
    font-size:13pt;
    color:#1A1A1A;
    line-height:1.4;
  }
  .footer .web {
    font-size:8pt;
    color:#888888;
    margin-top:8px;
  }
  .footer .legal {
    font-weight:bold;
    font-size:8pt;
    color:#555555;
    margin-top:10px;
  }

</style>
</head>
  <body>
  <div class="page-wrapper">
  <table class="header" width="100%" cellpadding="0" cellspacing="0">
    <tr>
      <td align="center">
        <img src="{{ $image }}" width="130" style="display:block;margin:0 auto 10px;" alt="Style Geek Wear" />
        <div class="meta">
          @if($receiptTaxId) RUC: {{ $receiptTaxId }}<br> @endif
          @if($receiptAddress) {{ $receiptAddress }}<br> @endif
          @if($receiptPhone) Tel: {{ $receiptPhone }}<br> @endif
          @if($receiptEmail) {{ $receiptEmail }} @endif
        </div>
      </td>
    </tr>
  </table>

  <table class="info" width="100%" cellpadding="0" cellspacing="0">
    <tr>
      <td class="label">Nº Pedido:</td>
      <td class="value">{{ $order->order_number ?? ('#' . ($order->id ?? '-')) }}</td>
    </tr>
    <tr>
      <td class="label">Fecha:</td>
      <td class="value">{{ $order->created_at?->format('d/m/Y') ?? '-' }}</td>
    </tr>
    <tr>
      <td class="label">Hora:</td>
      <td class="value">{{ $order->created_at?->format('H:i') ?? '-' }}</td>
    </tr>
    <tr>
      <td class="label">Cliente:</td>
      <td class="value">{{ $customer->full_name ?? '-' }}</td>
    </tr>
    <tr>
      <td class="label">Correo:</td>
      <td class="value">{{ $customer->email ?? '-' }}</td>
    </tr>
  </table>

  <div class="dash"></div>

  <table class="products" width="100%" cellpadding="0" cellspacing="0">
    <thead>
      <tr>
        <th width="20%" >Cant</th>
        <th>Descripción</th>
        <th width="20%" align="right">P.Unit</th>
        <th width="20%" align="right">Total</th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $item)
        <tr>
          <td>{{ $item->quantity ?? 0 }}</td>
          <td>{{ $item->product_name ?? 'Producto' }}</td>
          <td align="right">{{ number_format((float) ($item->unit_price ?? 0), 2) }}</td>
          <td align="right">{{ number_format((float) ($item->subtotal ?? 0), 2) }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="4" align="center" style="color:#6b7280;">Sin items registrados</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <div class="dash"></div>

  <table class="totals" width="100%" cellpadding="0" cellspacing="0">
    <tr>
      <td>Descuento / Promoción</td>
      <td align="right">0.00</td>
    </tr>
    <tr class="total-row">
      <td>IMPORTE TOTAL</td>
      <td align="right">{{ number_format((float) ($order->total ?? 0), 2) }}</td>
    </tr>
  </table>
  <div class="words">Son: {{ App\Helpers\NumberToWords::toCurrency((float) ($order->total ?? 0), 'PEN') }}</div>

  <div class="dash"></div>
  <div class="section-title">FORMA DE PAGO</div>
  <table class="payment" width="100%" cellpadding="0" cellspacing="0">
    <tr>
      <td>Método:</td>
      <td align="right">{{ $payment->payment_method_label ?? '-' }}</td>
    </tr>
  </table>

  <div class="dash"></div>
  <div class="section-title">NOTAS Y CONDICIONES</div>
  <div class="notes">
    <p>Conserva este ticket para cualquier reclamación.</p>
    <p>Cambios y devoluciones: Todo cambio se realizará presentando el comprobante de pago, documento de identidad, así como los productos sin señal de uso y empaque en buen estado.</p>
  </div>

  <div class="footer">
    <div class="thanks">GRACIAS POR TU COMPRA<br>¡Esperamos verte nuevamente!</div>
    <div class="web">www.stylegeekwear.com · @stylegeekwear</div>
    <div class="legal">Documento sin valor tributario</div>
  </div>
</div>
</body>
</html>
