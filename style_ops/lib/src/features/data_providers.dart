import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/models/models.dart';
import '../core/network/api_repository.dart';

final summaryProvider = FutureProvider.autoDispose<Summary>((ref) {
  return ref.watch(apiRepositoryProvider).summary();
});

final salesPeriodProvider = StateProvider<String>((ref) => 'month');

final salesProvider = FutureProvider.autoDispose<SalesResult>((ref) {
  final period = ref.watch(salesPeriodProvider);
  return ref.watch(apiRepositoryProvider).sales(period: period);
});

class OrderFilter {
  const OrderFilter({this.status, this.search});

  final String? status;
  final String? search;

  OrderFilter copyWith({
    String? status,
    String? search,
    bool clearStatus = false,
  }) {
    return OrderFilter(
      status: clearStatus ? null : (status ?? this.status),
      search: search ?? this.search,
    );
  }

  @override
  bool operator ==(Object other) {
    return other is OrderFilter &&
        other.status == status &&
        other.search == search;
  }

  @override
  int get hashCode => Object.hash(status, search);
}

final orderFilterProvider = StateProvider<OrderFilter>(
  (ref) => const OrderFilter(),
);

final ordersProvider = FutureProvider.autoDispose<OrdersResult>((ref) {
  final filter = ref.watch(orderFilterProvider);
  return ref
      .watch(apiRepositoryProvider)
      .orders(status: filter.status, search: filter.search);
});

class ShipmentFilter {
  const ShipmentFilter({this.status, this.search});

  final String? status;
  final String? search;

  ShipmentFilter copyWith({
    String? status,
    String? search,
    bool clearStatus = false,
  }) {
    return ShipmentFilter(
      status: clearStatus ? null : (status ?? this.status),
      search: search ?? this.search,
    );
  }

  @override
  bool operator ==(Object other) {
    return other is ShipmentFilter &&
        other.status == status &&
        other.search == search;
  }

  @override
  int get hashCode => Object.hash(status, search);
}

final shipmentFilterProvider = StateProvider<ShipmentFilter>(
  (ref) => const ShipmentFilter(),
);

final shipmentsProvider = FutureProvider.autoDispose<ShipmentsResult>((ref) {
  final filter = ref.watch(shipmentFilterProvider);
  return ref
      .watch(apiRepositoryProvider)
      .shipments(status: filter.status, search: filter.search);
});

class StockFilter {
  const StockFilter({this.search, this.availability});

  final String? search;
  final String? availability;

  StockFilter copyWith({
    String? search,
    String? availability,
    bool clearAvailability = false,
  }) {
    return StockFilter(
      search: search ?? this.search,
      availability: clearAvailability
          ? null
          : (availability ?? this.availability),
    );
  }

  @override
  bool operator ==(Object other) {
    return other is StockFilter &&
        other.search == search &&
        other.availability == availability;
  }

  @override
  int get hashCode => Object.hash(search, availability);
}

final stockFilterProvider = StateProvider<StockFilter>(
  (ref) => const StockFilter(),
);

final stockProvider = FutureProvider.autoDispose<StockResult>((ref) {
  final filter = ref.watch(stockFilterProvider);
  return ref
      .watch(apiRepositoryProvider)
      .stock(search: filter.search, availability: filter.availability);
});

final orderDetailProvider = FutureProvider.autoDispose.family<OrderDetail, int>(
  (ref, id) {
    return ref.watch(apiRepositoryProvider).order(id);
  },
);
