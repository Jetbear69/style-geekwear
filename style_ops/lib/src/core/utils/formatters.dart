import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../theme/app_theme.dart';

final NumberFormat _moneyFormat = NumberFormat('#,##0.00', 'en_US');

String formatMoney(num value) => 'S/ ${_moneyFormat.format(value)}';

String formatCompactMoney(num value) {
  if (value >= 1000000) {
    return 'S/ ${(value / 1000000).toStringAsFixed(1)}M';
  }
  if (value >= 1000) {
    return 'S/ ${(value / 1000).toStringAsFixed(1)}k';
  }
  return 'S/ ${value.toStringAsFixed(0)}';
}

String formatDate(DateTime? value, {String pattern = 'd MMM, HH:mm'}) {
  if (value == null) {
    return '';
  }
  return DateFormat(pattern, 'es').format(value.toLocal());
}

Color statusColor(String status) {  switch (status.toUpperCase()) {
    case 'PREPARING':
    case 'PROCESSING':
      return AppColors.amber;
    case 'PACKED':
      return AppColors.blue;
    case 'SHIPPING':
    case 'SHIPPED':
      return AppColors.purple;
    case 'READY_FOR_PICKUP':
      return AppColors.blue;
    case 'DELIVERED':
    case 'PAID':
    case 'APPROVED':
    case 'EN STOCK':
      return AppColors.green;
    case 'CANCEL':
    case 'CANCELLED':
    case 'AGOTADO':
      return AppColors.red;
    case 'STOCK BAJO':
      return AppColors.amber;
    default:
      return AppColors.muted;
  }
}

/// Color del chip de estado del pedido. La etiqueta "Pago pendiente" se
/// deriva del pago y debe usar el mismo gris azulado que la web, aunque
/// el estado interno siga siendo PREPARING/PROCESSING/PACKED.
Color orderStatusColor(String status, String statusLabel) {
  if (statusLabel == 'Pago pendiente') {
    return AppColors.slate;
  }

  return statusColor(status);
}
