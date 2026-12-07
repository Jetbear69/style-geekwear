import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/models/models.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../widgets/common_widgets.dart';
import '../auth/auth_controller.dart';
import '../data_providers.dart';
import '../orders/order_detail_screen.dart';
import '../orders/orders_screen.dart';
import '../sales/sales_screen.dart';
import '../shipments/shipments_screen.dart';
import '../stock/stock_screen.dart';
import 'module_page.dart';

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({super.key, required this.onOpenSettings});

  final VoidCallback onOpenSettings;

  @override
  ConsumerState<HomeScreen> createState() => HomeScreenState();
}

class HomeScreenState extends ConsumerState<HomeScreen>
    with WidgetsBindingObserver {
  final _scrollController = ScrollController();
  Timer? _autoRefreshTimer;
  bool _appActive = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _autoRefreshTimer = Timer.periodic(
      const Duration(seconds: 20),
      (_) => _refreshSilently(),
    );
  }

  @override
  void dispose() {
    _autoRefreshTimer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    _scrollController.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    _appActive = state == AppLifecycleState.resumed;
    if (_appActive) _refreshSilently(onlyWhenVisible: false);
  }

  Future<void> _refreshSilently({bool onlyWhenVisible = true}) async {
    if (!mounted || !_appActive) return;

    if (onlyWhenVisible) {
      final route = ModalRoute.of(context);
      if (route != null && !route.isCurrent) return;
    }

    ref.invalidate(summaryProvider);
    ref.invalidate(salesProvider);
    ref.invalidate(ordersProvider);
    ref.invalidate(shipmentsProvider);
    ref.invalidate(stockProvider);

    try {
      await Future.wait([
        ref.read(summaryProvider.future),
        ref.read(salesProvider.future),
      ]);
    } catch (_) {
      // Keep the current data visible; the next refresh or pull-to-refresh retries.
    }
  }

  void _pushAndRefresh(Widget page) {
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => page)).then((
      _,
    ) {
      if (mounted) _refreshSilently();
    });
  }

  void openModule(int navIndex) {
    switch (navIndex) {
      case 1:
        _openOrders();
        return;
      case 3:
        _openShipments();
        return;
      case 4:
        _openStock();
        return;
    }
  }

  void goToSection(int index) {
    if (index <= 0) {
      _scrollController.animateTo(
        0,
        duration: const Duration(milliseconds: 320),
        curve: Curves.easeOutCubic,
      );
    }
  }

  Future<void> _refresh() async {
    ref.invalidate(summaryProvider);
    ref.invalidate(salesProvider);
    ref.invalidate(ordersProvider);
    ref.invalidate(shipmentsProvider);
    ref.invalidate(stockProvider);

    await Future.wait([
      ref.read(summaryProvider.future),
      ref.read(salesProvider.future),
    ]);
  }

  void _openOrders() {
    ref.invalidate(ordersProvider);
    _pushAndRefresh(const ModulePage(title: 'Pedidos', child: OrdersScreen()));
  }

  void _openShipments() {
    ref.invalidate(shipmentsProvider);
    _pushAndRefresh(
      const ModulePage(title: 'Envíos', child: ShipmentsScreen()),
    );
  }

  void _openStock() {
    ref.invalidate(stockProvider);
    _pushAndRefresh(const ModulePage(title: 'Stock', child: StockScreen()));
  }

  void _openOrder(int id) {
    ref.invalidate(ordersProvider);
    _pushAndRefresh(OrderDetailScreen(orderId: id));
  }

  void _openSales() {
    ref.invalidate(salesProvider);
    _pushAndRefresh(const ModulePage(title: 'Ventas', child: SalesScreen()));
  }

  @override
  Widget build(BuildContext context) {
    final summaryAsync = ref.watch(summaryProvider);
    final user = ref.watch(authControllerProvider).valueOrNull;

    if (summaryAsync.isLoading && !summaryAsync.hasValue) {
      return _HomeSkeleton(
        userName: user?.name,
        onOpenSettings: widget.onOpenSettings,
      );
    }

    if (summaryAsync.hasError && !summaryAsync.hasValue) {
      return ListView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 120),
        children: [
          _HomeHeader(
            userName: user?.name ?? 'Administrador',
            onOpenSettings: widget.onOpenSettings,
          ),
          const SizedBox(height: 40),
          ErrorView(message: summaryAsync.error.toString(), onRetry: _refresh),
        ],
      );
    }

    final summary = summaryAsync.requireValue;
    final sales = ref.watch(salesProvider).valueOrNull;
    final period = ref.watch(salesPeriodProvider);
    final orders = ref.watch(ordersProvider).valueOrNull;
    final shipments = ref.watch(shipmentsProvider).valueOrNull;

    return RefreshIndicator(
      onRefresh: _refresh,
      color: AppColors.ink,
      child: ListView(
        controller: _scrollController,
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 120),
        children: [
          _HomeHeader(
            userName: user?.name ?? 'Administrador',
            onOpenSettings: widget.onOpenSettings,
          ),
          const SizedBox(height: 22),
          _RevenueCard(
            summary: summary,
            sales: sales,
            period: period,
            onOpenReport: _openSales,
            onPeriodChanged: (value) =>
                ref.read(salesPeriodProvider.notifier).state = value,
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: StatCard(
                  label: 'Pedidos hoy',
                  value: summary.ordersToday.toString(),
                  icon: LucideIcons.receipt,
                  accent: AppColors.blue,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: StatCard(
                  label: 'Ticket promedio',
                  value: formatMoney(sales?.average ?? 0),
                  icon: LucideIcons.banknote,
                  accent: AppColors.green,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: StatCard(
                  label: 'Pedidos pendientes',
                  value: summary.pendingOrders.toString(),
                  icon: LucideIcons.clock,
                  accent: AppColors.amber,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: StatCard(
                  label: 'Alertas de stock',
                  value: (summary.lowStock + summary.outOfStock).toString(),
                  icon: LucideIcons.packageSearch,
                  accent: AppColors.red,
                ),
              ),
            ],
          ),
          const SizedBox(height: 30),
          SectionHeader(
            title: 'Pedidos',
            subtitle: '${summary.pendingOrders} pendientes de atención',
            action: SectionAction(label: 'Ver todo', onTap: _openOrders),
          ),
          const SizedBox(height: 12),
          _OrdersPreview(orders: orders, onOpenOrder: _openOrder),
          const SizedBox(height: 30),
          SectionHeader(
            title: 'Envíos',
            subtitle: '${summary.shipmentsInTransit} en tránsito',
            action: SectionAction(label: 'Ver todo', onTap: _openShipments),
          ),
          const SizedBox(height: 12),
          _ShipmentsPreview(shipments: shipments, onOpenAll: _openShipments),
          const SizedBox(height: 30),
          SectionHeader(
            title: 'Stock',
            subtitle:
                '${summary.lowStock} con stock bajo · ${summary.outOfStock} agotados',
            action: SectionAction(label: 'Ver todo', onTap: _openStock),
          ),
          const SizedBox(height: 12),
          _StockPreview(
            items: summary.lowStockItems,
            outOfStock: summary.outOfStock,
            onOpenAll: _openStock,
          ),
          const SizedBox(height: 30),
          _TopProductsCard(products: summary.topProducts),
        ],
      ),
    );
  }
}

class _HomeHeader extends StatelessWidget {
  const _HomeHeader({required this.userName, required this.onOpenSettings});

  final String userName;
  final VoidCallback onOpenSettings;

  String get _greeting {
    final hour = DateTime.now().hour;
    if (hour < 12) {
      return 'Buenos días';
    }
    if (hour < 19) {
      return 'Buenas tardes';
    }
    return 'Buenas noches';
  }

  String get _firstName {
    final parts = userName.trim().split(RegExp(r'\s+'));
    return parts.isEmpty ? 'Administrador' : parts.first;
  }

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                '$_greeting, $_firstName',
                style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                  fontWeight: FontWeight.w800,
                  letterSpacing: -0.8,
                  fontSize: 25,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                formatDate(DateTime.now(), pattern: "EEEE d 'de' MMMM"),
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  color: context.palette.muted,
                  fontSize: 12,
                ),
              ),
            ],
          ),
        ),
        InkWell(
          onTap: onOpenSettings,
          borderRadius: BorderRadius.circular(14),
          child: Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: context.palette.surface,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: context.palette.line),
            ),
            child: Icon(
              LucideIcons.slidersHorizontal,
              size: 20,
              color: context.palette.ink,
            ),
          ),
        ),
      ],
    );
  }
}

class _RevenueCard extends StatelessWidget {
  const _RevenueCard({
    required this.summary,
    required this.sales,
    required this.period,
    required this.onPeriodChanged,
    required this.onOpenReport,
  });

  final Summary summary;
  final SalesResult? sales;
  final String period;
  final ValueChanged<String> onPeriodChanged;
  final VoidCallback onOpenReport;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final amount = sales?.amount ?? summary.salesMonth;
    final orders = sales?.orders ?? 0;
    final maxValue = summary.dailySales.fold<double>(
      0,
      (max, item) => item.total > max ? item.total : max,
    );
    final cardColor = isDark ? Colors.white : AppColors.ink;
    final primaryText = isDark ? AppColors.ink : Colors.white;
    final secondaryText = isDark ? AppColors.muted : Colors.white70;
    final faintText = isDark ? AppColors.muted : Colors.white38;
    final inactiveBar = isDark
        ? AppColors.line
        : Colors.white.withValues(alpha: 0.12);

    return Container(
      padding: const EdgeInsets.fromLTRB(18, 18, 18, 16),
      decoration: BoxDecoration(
        color: cardColor,
        borderRadius: BorderRadius.circular(20),
        border: isDark ? Border.all(color: context.palette.line) : null,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(
                'Ventas del período',
                style: Theme.of(context).textTheme.labelMedium?.copyWith(
                  color: secondaryText,
                  fontWeight: FontWeight.w500,
                ),
              ),
              const Spacer(),
              for (final option in const [
                ('today', 'Hoy'),
                ('week', 'Semana'),
                ('month', 'Mes'),
              ]) ...[
                _PeriodPill(
                  label: option.$2,
                  selected: period == option.$1,
                  onTap: () => onPeriodChanged(option.$1),
                ),
                const SizedBox(width: 6),
              ],
            ],
          ),
          const SizedBox(height: 12),
          Text(
            formatMoney(amount),
            style: Theme.of(context).textTheme.headlineMedium?.copyWith(
              color: primaryText,
              fontWeight: FontWeight.w800,
              letterSpacing: -1,
              fontSize: 31,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            '$orders pedidos pagados',
            style: TextStyle(color: faintText, fontSize: 12),
          ),
          const SizedBox(height: 18),
          SizedBox(
            height: 62,
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                for (final item in summary.dailySales)
                  Expanded(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 3),
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                          Container(
                            height: maxValue <= 0
                                ? 4
                                : (item.total / maxValue * 38).clamp(4.0, 38.0),
                            decoration: BoxDecoration(
                              color: item.total > 0
                                  ? AppColors.purple
                                  : inactiveBar,
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            item.label.replaceAll('.', ''),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(color: faintText, fontSize: 8.5),
                          ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              _MiniMetric(label: 'Hoy', value: formatMoney(summary.salesToday)),
              const SizedBox(width: 24),
              _MiniMetric(
                label: 'Semana',
                value: formatMoney(summary.salesWeek),
              ),
              const Spacer(),
              TextButton(
                onPressed: onOpenReport,
                style: TextButton.styleFrom(
                  foregroundColor: secondaryText,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text('Ver reporte', style: TextStyle(fontSize: 11)),
                    SizedBox(width: 2),
                    Icon(LucideIcons.arrowUpRight, size: 13),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _PeriodPill extends StatelessWidget {
  const _PeriodPill({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final backgroundColor = selected
        ? (isDark ? AppColors.ink : Colors.white)
        : (isDark ? AppColors.panel : Colors.white.withValues(alpha: 0.1));
    final textColor = selected
        ? (isDark ? Colors.white : AppColors.ink)
        : (isDark ? AppColors.muted : Colors.white70);

    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: backgroundColor,
          borderRadius: BorderRadius.circular(8),
        ),
        child: Text(
          label,
          style: TextStyle(
            color: textColor,
            fontWeight: FontWeight.w600,
            fontSize: 10.5,
          ),
        ),
      ),
    );
  }
}

class _MiniMetric extends StatelessWidget {
  const _MiniMetric({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            color: isDark ? AppColors.muted : Colors.white38,
            fontSize: 10,
          ),
        ),
        const SizedBox(height: 1),
        Text(
          value,
          style: TextStyle(
            color: isDark ? AppColors.ink : Colors.white,
            fontWeight: FontWeight.w700,
            fontSize: 12.5,
          ),
        ),
      ],
    );
  }
}

class _OrdersPreview extends StatelessWidget {
  const _OrdersPreview({required this.orders, required this.onOpenOrder});

  final OrdersResult? orders;
  final ValueChanged<int> onOpenOrder;

  @override
  Widget build(BuildContext context) {
    if (orders == null) {
      return const _PreviewSkeleton();
    }

    final active = orders!.items
        .where((order) => order.status != 'CANCEL')
        .toList();
    final source = active.isEmpty ? orders!.items : active;

    if (source.isEmpty) {
      return const EmptyState(
        icon: LucideIcons.receipt,
        title: 'Sin pedidos por ahora',
        compact: true,
      );
    }

    final items = source.take(3).toList();

    return AppCard(
      padding: EdgeInsets.zero,
      child: Column(
        children: [
          for (var index = 0; index < items.length; index++) ...[
            _OrderPreviewRow(
              order: items[index],
              onTap: () => onOpenOrder(items[index].id),
            ),
            if (index < items.length - 1)
              const Divider(height: 1, indent: 16, endIndent: 16),
          ],
        ],
      ),
    );
  }
}

class _OrderPreviewRow extends StatelessWidget {
  const _OrderPreviewRow({required this.order, required this.onTap});

  final OrderSummary order;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(18),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
        child: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: BoxDecoration(
                color: context.palette.panel,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                LucideIcons.receipt,
                size: 17,
                color: context.palette.inkSoft,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          order.orderNumber,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            fontSize: 13,
                          ),
                        ),
                      ),
                      Text(
                        formatMoney(order.total),
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 13,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '${order.customer} · ${order.itemsCount} producto${order.itemsCount == 1 ? '' : 's'}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 11.5,
                      color: context.palette.muted,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 10),
            StatusChip(
              label: order.statusLabel,
              color: orderStatusColor(order.status, order.statusLabel),
            ),
          ],
        ),
      ),
    );
  }
}

class _ShipmentsPreview extends StatelessWidget {
  const _ShipmentsPreview({required this.shipments, required this.onOpenAll});

  final ShipmentsResult? shipments;
  final VoidCallback onOpenAll;

  @override
  Widget build(BuildContext context) {
    if (shipments == null) {
      return const _PreviewSkeleton();
    }

    final active = shipments!.items.where((shipment) {
      return shipment.status == 'SHIPPING' ||
          shipment.status == 'READY_FOR_PICKUP' ||
          shipment.status == 'PACKED' ||
          shipment.status == 'PREPARING';
    }).toList();

    if (active.isEmpty) {
      return const EmptyState(
        icon: LucideIcons.truck,
        title: 'No hay envíos en curso',
        compact: true,
      );
    }

    final items = active.take(3).toList();

    return AppCard(
      padding: EdgeInsets.zero,
      child: Column(
        children: [
          for (var index = 0; index < items.length; index++) ...[
            _ShipmentPreviewRow(shipment: items[index], onTap: onOpenAll),
            if (index < items.length - 1)
              const Divider(height: 1, indent: 16, endIndent: 16),
          ],
        ],
      ),
    );
  }
}

class _ShipmentPreviewRow extends StatelessWidget {
  const _ShipmentPreviewRow({required this.shipment, required this.onTap});

  final ShipmentItem shipment;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(18),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
        child: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: BoxDecoration(
                color: context.palette.panel,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                LucideIcons.truck,
                size: 17,
                color: context.palette.inkSoft,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    shipment.trackingCode,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontWeight: FontWeight.w700,
                      fontSize: 13,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '${shipment.orderNumber} · ${shipment.customer}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 11.5,
                      color: context.palette.muted,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            StatusChip(
              label: shipment.statusLabel,
              color: statusColor(shipment.status),
            ),
          ],
        ),
      ),
    );
  }
}

class _StockPreview extends StatelessWidget {
  const _StockPreview({
    required this.items,
    required this.outOfStock,
    required this.onOpenAll,
  });

  final List<LowStockItem> items;
  final int outOfStock;
  final VoidCallback onOpenAll;

  @override
  Widget build(BuildContext context) {
    if (items.isEmpty) {
      return AppCard(
        child: Row(
          children: [
            Container(
              width: 38,
              height: 38,
              decoration: BoxDecoration(
                color: context.palette.purpleSoft,
                shape: BoxShape.circle,
              ),
              child: const Icon(
                LucideIcons.check,
                color: AppColors.purple,
                size: 19,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                outOfStock == 0
                    ? 'Inventario saludable, sin productos críticos.'
                    : '$outOfStock productos agotados. Revisa el inventario.',
                style: const TextStyle(fontSize: 12.5, height: 1.4),
              ),
            ),
            const SizedBox(width: 8),
            TextButton(
              onPressed: onOpenAll,
              style: TextButton.styleFrom(
                padding: const EdgeInsets.symmetric(horizontal: 8),
                minimumSize: Size.zero,
              ),
              child: const Text('Revisar', style: TextStyle(fontSize: 12)),
            ),
          ],
        ),
      );
    }

    final visible = items.take(3).toList();

    return AppCard(
      padding: EdgeInsets.zero,
      child: Column(
        children: [
          for (var index = 0; index < visible.length; index++) ...[
            _StockPreviewRow(item: visible[index], onTap: onOpenAll),
            if (index < visible.length - 1)
              const Divider(height: 1, indent: 16, endIndent: 16),
          ],
        ],
      ),
    );
  }
}

class _StockPreviewRow extends StatelessWidget {
  const _StockPreviewRow({required this.item, required this.onTap});

  final LowStockItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final critical = item.currentStock <= 0;
    final color = critical ? AppColors.red : AppColors.amber;

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(18),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
        child: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: BoxDecoration(
                color: context.palette.panel,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                LucideIcons.shirt,
                size: 17,
                color: context.palette.inkSoft,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontWeight: FontWeight.w600,
                      fontSize: 13,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '${item.sku ?? 'Sin SKU'} · mínimo ${item.minimumStock}',
                    style: TextStyle(
                      fontSize: 11.5,
                      color: context.palette.muted,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            StatusChip(
              label: '${item.currentStock} unid.',
              color: color,
              icon: critical
                  ? LucideIcons.alertCircle
                  : LucideIcons.alertTriangle,
            ),
          ],
        ),
      ),
    );
  }
}

class _TopProductsCard extends StatelessWidget {
  const _TopProductsCard({required this.products});

  final List<TopProduct> products;

  @override
  Widget build(BuildContext context) {
    if (products.isEmpty) {
      return const SizedBox.shrink();
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SectionHeader(
          title: 'Más vendidos',
          subtitle: 'Productos con mayor rotación este mes',
        ),
        const SizedBox(height: 12),
        AppCard(
          padding: EdgeInsets.zero,
          child: Column(
            children: [
              for (var index = 0; index < products.take(3).length; index++) ...[
                _TopProductRow(rank: index + 1, product: products[index]),
                if (index < products.take(3).length - 1)
                  const Divider(height: 1, indent: 16, endIndent: 16),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

class _TopProductRow extends StatelessWidget {
  const _TopProductRow({required this.rank, required this.product});

  final int rank;
  final TopProduct product;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        children: [
          Container(
            width: 26,
            height: 26,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: rank == 1
                  ? context.palette.purpleSoft
                  : context.palette.panel,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Text(
              '$rank',
              style: TextStyle(
                fontWeight: FontWeight.w800,
                fontSize: 11,
                color: rank == 1 ? AppColors.purple : context.palette.muted,
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  product.name,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                Text(
                  '${product.units} unidades',
                  style: TextStyle(fontSize: 11, color: context.palette.muted),
                ),
              ],
            ),
          ),
          Text(
            formatMoney(product.revenue),
            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
          ),
        ],
      ),
    );
  }
}

class _PreviewSkeleton extends StatelessWidget {
  const _PreviewSkeleton();

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        children: [
          for (var index = 0; index < 3; index++) ...[
            Row(
              children: [
                Container(
                  width: 36,
                  height: 36,
                  decoration: BoxDecoration(
                    color: context.palette.panel,
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        height: 10,
                        width: 120,
                        color: context.palette.panel,
                      ),
                      const SizedBox(height: 7),
                      Container(
                        height: 8,
                        width: 180,
                        color: context.palette.panel,
                      ),
                    ],
                  ),
                ),
              ],
            ),
            if (index < 2)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: Divider(),
              ),
          ],
        ],
      ),
    );
  }
}

class _HomeSkeleton extends StatelessWidget {
  const _HomeSkeleton({this.userName, required this.onOpenSettings});

  final String? userName;
  final VoidCallback onOpenSettings;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 120),
      children: [
        _HomeHeader(
          userName: userName ?? 'Administrador',
          onOpenSettings: onOpenSettings,
        ),
        const SizedBox(height: 22),
        Container(
          height: 230,
          decoration: BoxDecoration(
            color: AppColors.ink,
            borderRadius: BorderRadius.circular(20),
          ),
        ),
        const SizedBox(height: 14),
        Row(
          children: [
            for (var index = 0; index < 2; index++) ...[
              Expanded(
                child: Container(
                  height: 100,
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(18),
                    border: Border.all(color: context.palette.line),
                  ),
                ),
              ),
              if (index == 0) const SizedBox(width: 10),
            ],
          ],
        ),
        const SizedBox(height: 30),
        const Center(
          child: SizedBox(
            width: 22,
            height: 22,
            child: CircularProgressIndicator(
              strokeWidth: 2,
              color: AppColors.ink,
            ),
          ),
        ),
      ],
    );
  }
}
