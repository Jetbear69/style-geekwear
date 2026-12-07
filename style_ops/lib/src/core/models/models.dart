double _double(dynamic value) => value is num ? value.toDouble() : 0;

int _int(dynamic value) => value is num ? value.toInt() : 0;

String? _string(dynamic value) =>
    value is String && value.isNotEmpty ? value : null;

DateTime? _date(dynamic value) =>
    value is String ? DateTime.tryParse(value) : null;

List<Map<String, dynamic>> _list(dynamic value) {
  if (value is List) {
    return value
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
  }
  return const [];
}

Map<String, dynamic> _map(dynamic value) {
  if (value is Map) {
    return Map<String, dynamic>.from(value);
  }
  return const {};
}

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    this.username,
    this.email,
    this.phone,
    this.photoUrl,
  });

  final int id;
  final String name;
  final String? username;
  final String? email;
  final String? phone;
  final String? photoUrl;

  factory AppUser.fromJson(Map<String, dynamic> json) {
    return AppUser(
      id: _int(json['id']),
      name: (json['name'] as String?) ?? 'Administrador',
      username: _string(json['username']),
      email: _string(json['email']),
      phone: _string(json['phone']),
      photoUrl: _string(json['photo_url']),
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'username': username,
    'email': email,
    'phone': phone,
    'photo_url': photoUrl,
  };
}

class DailySale {
  const DailySale({
    required this.date,
    required this.label,
    required this.total,
  });

  final String date;
  final String label;
  final double total;

  factory DailySale.fromJson(Map<String, dynamic> json) {
    return DailySale(
      date: json['date'] as String? ?? '',
      label: json['label'] as String? ?? '',
      total: _double(json['total']),
    );
  }
}

class RecentOrder {
  const RecentOrder({
    required this.id,
    required this.orderNumber,
    required this.customer,
    required this.total,
    required this.status,
    required this.statusLabel,
    required this.paymentStatusLabel,
    this.createdAt,
  });

  final int id;
  final String orderNumber;
  final String customer;
  final double total;
  final String status;
  final String statusLabel;
  final String paymentStatusLabel;
  final DateTime? createdAt;

  factory RecentOrder.fromJson(Map<String, dynamic> json) {
    return RecentOrder(
      id: _int(json['id']),
      orderNumber: json['order_number'] as String? ?? '',
      customer: json['customer'] as String? ?? 'Cliente',
      total: _double(json['total']),
      status: json['status'] as String? ?? '',
      statusLabel: json['status_label'] as String? ?? '',
      paymentStatusLabel: json['payment_status_label'] as String? ?? '',
      createdAt: _date(json['created_at']),
    );
  }
}

class LowStockItem {
  const LowStockItem({
    required this.productId,
    required this.name,
    this.sku,
    required this.currentStock,
    required this.minimumStock,
  });

  final int productId;
  final String name;
  final String? sku;
  final int currentStock;
  final int minimumStock;

  factory LowStockItem.fromJson(Map<String, dynamic> json) {
    return LowStockItem(
      productId: _int(json['product_id']),
      name: json['name'] as String? ?? 'Producto',
      sku: _string(json['sku']),
      currentStock: _int(json['current_stock']),
      minimumStock: _int(json['minimum_stock']),
    );
  }
}

class TopProduct {
  const TopProduct({
    required this.productId,
    required this.name,
    this.sku,
    required this.units,
    required this.revenue,
  });

  final int productId;
  final String name;
  final String? sku;
  final int units;
  final double revenue;

  factory TopProduct.fromJson(Map<String, dynamic> json) {
    return TopProduct(
      productId: _int(json['product_id']),
      name: json['name'] as String? ?? 'Producto',
      sku: _string(json['sku']),
      units: _int(json['units']),
      revenue: _double(json['revenue']),
    );
  }
}

class Summary {
  const Summary({
    required this.salesToday,
    required this.salesWeek,
    required this.salesMonth,
    required this.ordersToday,
    required this.pendingOrders,
    required this.pendingPayments,
    required this.shipmentsInTransit,
    required this.lowStock,
    required this.outOfStock,
    required this.dailySales,
    required this.recentOrders,
    required this.lowStockItems,
    required this.topProducts,
  });

  final double salesToday;
  final double salesWeek;
  final double salesMonth;
  final int ordersToday;
  final int pendingOrders;
  final int pendingPayments;
  final int shipmentsInTransit;
  final int lowStock;
  final int outOfStock;
  final List<DailySale> dailySales;
  final List<RecentOrder> recentOrders;
  final List<LowStockItem> lowStockItems;
  final List<TopProduct> topProducts;

  factory Summary.fromJson(Map<String, dynamic> json) {
    final sales = _map(json['sales']);
    final counters = _map(json['counters']);

    return Summary(
      salesToday: _double(sales['today']),
      salesWeek: _double(sales['week']),
      salesMonth: _double(sales['month']),
      ordersToday: _int(counters['orders_today']),
      pendingOrders: _int(counters['pending_orders']),
      pendingPayments: _int(counters['pending_payments']),
      shipmentsInTransit: _int(counters['shipments_in_transit']),
      lowStock: _int(counters['low_stock']),
      outOfStock: _int(counters['out_of_stock']),
      dailySales: _list(json['daily_sales']).map(DailySale.fromJson).toList(),
      recentOrders: _list(
        json['recent_orders'],
      ).map(RecentOrder.fromJson).toList(),
      lowStockItems: _list(
        json['low_stock_items'],
      ).map(LowStockItem.fromJson).toList(),
      topProducts: _list(
        json['top_products'],
      ).map(TopProduct.fromJson).toList(),
    );
  }
}

class SaleItem {
  const SaleItem({
    required this.id,
    required this.orderNumber,
    required this.customer,
    required this.total,
    required this.statusLabel,
    required this.paymentMethodLabel,
    this.createdAt,
  });

  final int id;
  final String orderNumber;
  final String customer;
  final double total;
  final String statusLabel;
  final String paymentMethodLabel;
  final DateTime? createdAt;

  factory SaleItem.fromJson(Map<String, dynamic> json) {
    return SaleItem(
      id: _int(json['id']),
      orderNumber: json['order_number'] as String? ?? '',
      customer: json['customer'] as String? ?? 'Cliente',
      total: _double(json['total']),
      statusLabel: json['status_label'] as String? ?? '',
      paymentMethodLabel:
          json['payment_method_label'] as String? ?? 'No especificado',
      createdAt: _date(json['created_at']),
    );
  }
}

class SalesResult {
  const SalesResult({
    required this.items,
    required this.orders,
    required this.amount,
    required this.average,
    required this.period,
  });

  final List<SaleItem> items;
  final int orders;
  final double amount;
  final double average;
  final String period;

  factory SalesResult.fromJson(Map<String, dynamic> json) {
    final meta = _map(json['meta']);

    return SalesResult(
      items: _list(json['data']).map(SaleItem.fromJson).toList(),
      orders: _int(meta['orders']),
      amount: _double(meta['amount']),
      average: _double(meta['average']),
      period: meta['period'] as String? ?? 'month',
    );
  }
}

class OrderSummary {
  const OrderSummary({
    required this.id,
    required this.orderNumber,
    required this.customer,
    required this.total,
    required this.status,
    required this.statusLabel,
    required this.paymentStatus,
    required this.paymentStatusLabel,
    this.paymentMethod,
    required this.itemsCount,
    this.createdAt,
  });

  final int id;
  final String orderNumber;
  final String customer;
  final double total;
  final String status;
  final String statusLabel;
  final String paymentStatus;
  final String paymentStatusLabel;
  final String? paymentMethod;
  final int itemsCount;
  final DateTime? createdAt;

  factory OrderSummary.fromJson(Map<String, dynamic> json) {
    return OrderSummary(
      id: _int(json['id']),
      orderNumber: json['order_number'] as String? ?? '',
      customer: json['customer'] is Map
          ? _string((json['customer'] as Map)['name']) ?? 'Cliente'
          : json['customer'] as String? ?? 'Cliente',
      total: _double(json['total']),
      status: json['status'] as String? ?? '',
      statusLabel: json['status_label'] as String? ?? '',
      paymentStatus: json['payment_status'] as String? ?? '',
      paymentStatusLabel: json['payment_status_label'] as String? ?? '',
      paymentMethod: _string(json['payment_method']),
      itemsCount: _int(json['items_count']),
      createdAt: _date(json['created_at']),
    );
  }
}

class OrdersResult {
  const OrdersResult({
    required this.items,
    required this.total,
    required this.counts,
  });

  final List<OrderSummary> items;
  final int total;
  final Map<String, int> counts;

  factory OrdersResult.fromJson(Map<String, dynamic> json) {
    final meta = _map(json['meta']);
    final countsJson = _map(json['status_counts']);

    return OrdersResult(
      items: _list(json['data']).map(OrderSummary.fromJson).toList(),
      total: _int(meta['total']),
      counts: countsJson.map((key, value) => MapEntry(key, _int(value))),
    );
  }
}

class OrderLine {
  const OrderLine({
    required this.name,
    this.sku,
    this.size,
    required this.quantity,
    required this.unitPrice,
    required this.subtotal,
    this.imagePath,
  });

  final String name;
  final String? sku;
  final String? size;
  final int quantity;
  final double unitPrice;
  final double subtotal;
  final String? imagePath;

  factory OrderLine.fromJson(Map<String, dynamic> json) {
    return OrderLine(
      name: json['name'] as String? ?? 'Producto',
      sku: _string(json['sku']),
      size: _string(json['size']),
      quantity: _int(json['quantity']),
      unitPrice: _double(json['unit_price']),
      subtotal: _double(json['subtotal']),
      imagePath: _string(json['image_path']),
    );
  }
}

class OrderCustomer {
  const OrderCustomer({this.name, this.dni, this.phone, this.email});

  final String? name;
  final String? dni;
  final String? phone;
  final String? email;

  factory OrderCustomer.fromJson(Map<String, dynamic> json) {
    return OrderCustomer(
      name: _string(json['name']),
      dni: _string(json['dni']),
      phone: _string(json['phone']),
      email: _string(json['email']),
    );
  }
}

class OrderAddress {
  const OrderAddress({
    this.recipientName,
    this.phone,
    this.district,
    this.addressLine,
    this.reference,
  });

  final String? recipientName;
  final String? phone;
  final String? district;
  final String? addressLine;
  final String? reference;

  factory OrderAddress.fromJson(Map<String, dynamic> json) {
    return OrderAddress(
      recipientName: _string(json['recipient_name']),
      phone: _string(json['phone']),
      district: _string(json['district']),
      addressLine: _string(json['address_line']),
      reference: _string(json['reference']),
    );
  }
}

class OrderDetail {
  const OrderDetail({
    required this.summary,
    required this.subtotal,
    required this.discount,
    required this.shippingCost,
    this.shippingTypeLabel,
    this.notes,
    this.customer,
    this.address,
    required this.items,
    required this.canPack,
    required this.canCancel,
  });

  final OrderSummary summary;
  final double subtotal;
  final double discount;
  final double shippingCost;
  final String? shippingTypeLabel;
  final String? notes;
  final OrderCustomer? customer;
  final OrderAddress? address;
  final List<OrderLine> items;
  final bool canPack;
  final bool canCancel;

  factory OrderDetail.fromJson(Map<String, dynamic> json) {
    final order = _map(json['order']);
    final actions = _map(order['actions']);
    final customer = order['customer'];
    final address = order['address'];

    return OrderDetail(
      summary: OrderSummary.fromJson(order),
      subtotal: _double(order['subtotal']),
      discount: _double(order['discount']),
      shippingCost: _double(order['shipping_cost']),
      shippingTypeLabel: _string(order['shipping_type_label']),
      notes: _string(order['notes']),
      customer: customer is Map ? OrderCustomer.fromJson(_map(customer)) : null,
      address: address is Map ? OrderAddress.fromJson(_map(address)) : null,
      items: _list(order['items']).map(OrderLine.fromJson).toList(),
      canPack: actions['can_pack'] == true,
      canCancel: actions['can_cancel'] == true,
    );
  }
}

class ShipmentItem {
  const ShipmentItem({
    required this.id,
    required this.trackingCode,
    this.carrierTracking,
    this.courierName,
    this.deliveryPerson,
    this.vehicle,
    required this.status,
    required this.statusLabel,
    required this.orderNumber,
    required this.customer,
    this.phone,
    this.district,
    this.addressLine,
    this.reference,
    required this.total,
    this.shippingType,
    this.shippingTypeLabel,
    this.shippedAt,
    this.deliveredAt,
    this.estimatedDelivery,
  });

  final int id;
  final String trackingCode;
  final String? carrierTracking;
  final String? courierName;
  final String? deliveryPerson;
  final String? vehicle;
  final String status;
  final String statusLabel;
  final String orderNumber;
  final String customer;
  final String? phone;
  final String? district;
  final String? addressLine;
  final String? reference;
  final double total;
  final String? shippingType;
  final String? shippingTypeLabel;
  final DateTime? shippedAt;
  final DateTime? deliveredAt;
  final DateTime? estimatedDelivery;

  factory ShipmentItem.fromJson(Map<String, dynamic> json) {
    final order = _map(json['order']);

    return ShipmentItem(
      id: _int(json['id']),
      trackingCode: json['tracking_code'] as String? ?? '',
      carrierTracking: _string(json['carrier_tracking']),
      courierName: _string(json['courier_name']),
      deliveryPerson: _string(json['delivery_person']),
      vehicle: _string(json['vehicle']),
      status: json['status'] as String? ?? '',
      statusLabel: json['status_label'] as String? ?? '',
      orderNumber: order['order_number'] as String? ?? '',
      customer: order['customer'] as String? ?? 'Cliente',
      phone: _string(order['phone']),
      district: _string(order['district']),
      addressLine: _string(order['address_line']),
      reference: _string(order['reference']),
      total: _double(order['total']),
      shippingType: _string(order['shipping_type']),
      shippingTypeLabel: _string(order['shipping_type_label']),
      shippedAt: _date(json['shipped_at']),
      deliveredAt: _date(json['delivered_at']),
      estimatedDelivery: _date(json['estimated_delivery']),
    );
  }
}

class ShipmentsResult {
  const ShipmentsResult({
    required this.items,
    required this.total,
    required this.counts,
  });

  final List<ShipmentItem> items;
  final int total;
  final Map<String, int> counts;

  factory ShipmentsResult.fromJson(Map<String, dynamic> json) {
    final meta = _map(json['meta']);
    final countsJson = _map(json['status_counts']);

    return ShipmentsResult(
      items: _list(json['data']).map(ShipmentItem.fromJson).toList(),
      total: _int(meta['total']),
      counts: countsJson.map((key, value) => MapEntry(key, _int(value))),
    );
  }
}

class StockSize {
  const StockSize({
    required this.name,
    required this.stock,
    required this.minimumStock,
  });

  final String name;
  final int stock;
  final int minimumStock;

  factory StockSize.fromJson(Map<String, dynamic> json) {
    return StockSize(
      name: json['name'] as String? ?? '',
      stock: _int(json['stock']),
      minimumStock: _int(json['minimum_stock']),
    );
  }
}

class StockProduct {
  const StockProduct({
    required this.id,
    required this.sku,
    required this.name,
    this.category,
    this.collection,
    this.color,
    required this.price,
    required this.cost,
    required this.currentStock,
    required this.minimumStock,
    required this.availability,
    required this.status,
    this.imagePath,
    this.description,
    this.sizes = const [],
  });

  final int id;
  final String sku;
  final String name;
  final String? category;
  final String? collection;
  final String? color;
  final double price;
  final double cost;
  final int currentStock;
  final int minimumStock;
  final String availability;
  final String status;
  final String? imagePath;
  final String? description;
  final List<StockSize> sizes;

  factory StockProduct.fromJson(Map<String, dynamic> json) {
    return StockProduct(
      id: _int(json['id']),
      sku: json['sku'] as String? ?? '',
      name: json['name'] as String? ?? 'Producto',
      category: _string(json['category']),
      collection: _string(json['collection']),
      color: _string(json['color']),
      price: _double(json['price']),
      cost: _double(json['cost']),
      currentStock: _int(json['current_stock']),
      minimumStock: _int(json['minimum_stock']),
      availability: json['availability'] as String? ?? '',
      status: json['status'] as String? ?? '',
      imagePath: _string(json['image_path']),
      description: _string(json['description']),
      sizes: _list(json['sizes']).map(StockSize.fromJson).toList(),
    );
  }
}

class StockResult {
  const StockResult({
    required this.items,
    required this.total,
    required this.lowStock,
    required this.outOfStock,
  });

  final List<StockProduct> items;
  final int total;
  final int lowStock;
  final int outOfStock;

  factory StockResult.fromJson(Map<String, dynamic> json) {
    final meta = _map(json['meta']);
    final counters = _map(json['counters']);

    return StockResult(
      items: _list(json['data']).map(StockProduct.fromJson).toList(),
      total: _int(counters['total'] ?? meta['total']),
      lowStock: _int(counters['low_stock']),
      outOfStock: _int(counters['out_of_stock']),
    );
  }
}
