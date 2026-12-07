import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/models/models.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../widgets/common_widgets.dart';
import '../data_providers.dart';

class SalesScreen extends ConsumerWidget {
  const SalesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final summaryAsync = ref.watch(summaryProvider);
    final salesAsync = ref.watch(salesProvider);

    Future<void> refresh() async {
      ref.invalidate(summaryProvider);
      ref.invalidate(salesProvider);
      await Future.wait([
        ref.read(summaryProvider.future),
        ref.read(salesProvider.future),
      ]);
    }

    if (summaryAsync.isLoading && !summaryAsync.hasValue) {
      return const LoadingList();
    }

    if (summaryAsync.hasError && !summaryAsync.hasValue) {
      return ErrorView(
        message: summaryAsync.error.toString(),
        onRetry: refresh,
      );
    }

    final summary = summaryAsync.requireValue;
    final sales = salesAsync.valueOrNull;

    return RefreshIndicator(
      onRefresh: refresh,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 100),
        children: [
          _SalesHeader(
            summary: summary,
            sales: sales,
            period: ref.watch(salesPeriodProvider),
            onPeriodChanged: (value) =>
                ref.read(salesPeriodProvider.notifier).state = value,
          ),
          const SizedBox(height: 16),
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
              const SizedBox(width: 12),
              Expanded(
                child: StatCard(
                  label: 'Ticket promedio',
                  value: formatMoney(sales?.average ?? 0),
                  icon: LucideIcons.piggyBank,
                  accent: AppColors.green,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: StatCard(
                  label: 'Pedidos pendientes',
                  value: summary.pendingOrders.toString(),
                  icon: LucideIcons.clock,
                  accent: AppColors.amber,
                  caption: '${summary.pendingPayments} sin pago',
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: StatCard(
                  label: 'Alertas de stock',
                  value: (summary.lowStock + summary.outOfStock).toString(),
                  icon: LucideIcons.packageSearch,
                  accent: AppColors.red,
                  caption: '${summary.outOfStock} agotados',
                ),
              ),
            ],
          ),
          const SizedBox(height: 24),
          const SectionHeader(title: 'Ventas de los últimos 7 días'),
          const SizedBox(height: 12),
          _DailyChart(data: summary.dailySales),
          const SizedBox(height: 24),
          const SectionHeader(title: 'Más vendidos del mes'),
          const SizedBox(height: 12),
          if (summary.topProducts.isEmpty)
            const EmptyState(
              icon: LucideIcons.barChart3,
              title: 'Aún no hay ventas este mes',
            )
          else
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: context.palette.surface,
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: context.palette.line),
              ),
              child: Column(
                children: [
                  for (
                    var index = 0;
                    index < summary.topProducts.length;
                    index++
                  ) ...[
                    _TopProductRow(
                      rank: index + 1,
                      product: summary.topProducts[index],
                    ),
                    if (index < summary.topProducts.length - 1)
                      Divider(height: 22, color: context.palette.panel),
                  ],
                ],
              ),
            ),
          const SizedBox(height: 24),
          SectionHeader(
            title: 'Ventas recientes',
            action: salesAsync.isLoading
                ? const SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : null,
          ),
          const SizedBox(height: 12),
          if (salesAsync.hasError)
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: context.palette.surface,
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: context.palette.line),
              ),
              child: Row(
                children: [
                  const Icon(LucideIcons.alertCircle, color: AppColors.red),
                  const SizedBox(width: 10),
                  const Expanded(
                    child: Text('No se pudieron cargar las ventas.'),
                  ),
                  TextButton(
                    onPressed: () => ref.invalidate(salesProvider),
                    child: const Text('Reintentar'),
                  ),
                ],
              ),
            )
          else if ((sales?.items ?? const []).isEmpty)
            const EmptyState(
              icon: LucideIcons.store,
              title: 'Sin ventas en este período',
              message: 'Prueba con otro rango de fechas.',
            )
          else
            for (final sale in sales!.items) ...[
              _SaleTile(sale: sale),
              const SizedBox(height: 10),
            ],
        ],
      ),
    );
  }
}

class _SalesHeader extends StatelessWidget {
  const _SalesHeader({
    required this.summary,
    required this.sales,
    required this.period,
    required this.onPeriodChanged,
  });

  final Summary summary;
  final SalesResult? sales;
  final String period;
  final ValueChanged<String> onPeriodChanged;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final amount = sales?.amount ?? summary.salesMonth;
    final cardColor = isDark ? Colors.white : AppColors.ink;
    final primaryText = isDark ? AppColors.ink : Colors.white;
    final secondaryText = isDark ? AppColors.muted : Colors.white70;

    return Container(
      padding: const EdgeInsets.all(20),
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
              Icon(LucideIcons.trendingUp, color: secondaryText, size: 20),
              const SizedBox(width: 8),
              Text(
                'Ventas del período',
                style: Theme.of(context).textTheme.labelLarge?.copyWith(
                  color: secondaryText,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            formatMoney(amount),
            style: Theme.of(context).textTheme.headlineMedium?.copyWith(
              color: primaryText,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.8,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            '${sales?.orders ?? 0} pedidos pagados',
            style: Theme.of(
              context,
            ).textTheme.bodySmall?.copyWith(color: secondaryText),
          ),
          const SizedBox(height: 18),
          Row(
            children: [
              _MiniMetric(label: 'Hoy', value: formatMoney(summary.salesToday)),
              const SizedBox(width: 20),
              _MiniMetric(
                label: 'Semana',
                value: formatMoney(summary.salesWeek),
              ),
            ],
          ),
          const SizedBox(height: 18),
          Row(
            children: [
              for (final option in const [
                ('today', 'Hoy'),
                ('week', 'Semana'),
                ('month', 'Mes'),
              ]) ...[
                _PeriodChip(
                  label: option.$2,
                  selected: period == option.$1,
                  onTap: () => onPeriodChanged(option.$1),
                ),
                const SizedBox(width: 8),
              ],
            ],
          ),
        ],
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
          style: Theme.of(context).textTheme.labelSmall?.copyWith(
            color: isDark ? AppColors.muted : Colors.white60,
          ),
        ),
        Text(
          value,
          style: Theme.of(context).textTheme.titleSmall?.copyWith(
            color: isDark ? AppColors.ink : Colors.white,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }
}

class _PeriodChip extends StatelessWidget {
  const _PeriodChip({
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
        : (isDark ? AppColors.panel : Colors.white.withValues(alpha: 0.16));
    final textColor = selected
        ? (isDark ? Colors.white : AppColors.ink)
        : (isDark ? AppColors.muted : Colors.white);

    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
        decoration: BoxDecoration(
          color: backgroundColor,
          borderRadius: BorderRadius.circular(999),
        ),
        child: Text(
          label,
          style: TextStyle(
            color: textColor,
            fontWeight: FontWeight.w700,
            fontSize: 12,
          ),
        ),
      ),
    );
  }
}

class _DailyChart extends StatelessWidget {
  const _DailyChart({required this.data});

  final List<DailySale> data;

  @override
  Widget build(BuildContext context) {
    final maxValue = data.fold<double>(
      0,
      (max, item) => item.total > max ? item.total : max,
    );

    return Container(
      padding: const EdgeInsets.fromLTRB(16, 18, 16, 14),
      decoration: BoxDecoration(
        color: context.palette.surface,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: context.palette.line),
      ),
      child: SizedBox(
        height: 128,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            for (final item in data)
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 4),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      Text(
                        item.total > 0 ? formatCompactMoney(item.total) : '',
                        maxLines: 1,
                        overflow: TextOverflow.visible,
                        style: Theme.of(context).textTheme.labelSmall?.copyWith(
                          fontSize: 9,
                          color: context.palette.muted,
                        ),
                      ),
                      const SizedBox(height: 4),
                      AnimatedContainer(
                        duration: const Duration(milliseconds: 400),
                        height: maxValue <= 0
                            ? 6
                            : (item.total / maxValue * 78).clamp(6, 78),
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.topCenter,
                            end: Alignment.bottomCenter,
                            colors: item.total > 0
                                ? [
                                    AppColors.purple,
                                    context.palette.purpleLight,
                                  ]
                                : [context.palette.line, context.palette.panel],
                          ),
                          borderRadius: BorderRadius.circular(7),
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        item.label.replaceAll('.', ''),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: Theme.of(context).textTheme.labelSmall?.copyWith(
                          fontSize: 9,
                          color: context.palette.muted,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _TopProductRow extends StatelessWidget {
  const _TopProductRow({required this.rank, required this.product});

  final int rank;
  final TopProduct product;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Row(
      children: [
        Container(
          width: 28,
          height: 28,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: rank == 1
                ? (isDark ? AppColors.purple : context.palette.purpleLight)
                : context.palette.panel,
            borderRadius: BorderRadius.circular(9),
          ),
          child: Text(
            '$rank',
            style: TextStyle(
              fontWeight: FontWeight.w800,
              fontSize: 12,
              color: rank == 1
                  ? (isDark ? Colors.white : AppColors.purpleDark)
                  : context.palette.muted,
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                product.name,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontWeight: FontWeight.w600,
                  fontSize: 13.5,
                ),
              ),
              Text(
                '${product.units} unidades · ${product.sku ?? ''}',
                style: TextStyle(fontSize: 11.5, color: context.palette.muted),
              ),
            ],
          ),
        ),
        Text(
          formatMoney(product.revenue),
          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
        ),
      ],
    );
  }
}

class _SaleTile extends StatelessWidget {
  const _SaleTile({required this.sale});

  final SaleItem sale;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: context.palette.surface,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: context.palette.line),
      ),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: context.palette.purpleSoft,
              borderRadius: BorderRadius.circular(13),
            ),
            child: const Icon(
              LucideIcons.checkCircle2,
              color: AppColors.purple,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  sale.orderNumber,
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 13.5,
                  ),
                ),
                Text(
                  '${sale.customer} · ${sale.paymentMethodLabel}',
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
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                formatMoney(sale.total),
                style: const TextStyle(
                  fontWeight: FontWeight.w800,
                  fontSize: 13.5,
                ),
              ),
              Text(
                formatDate(sale.createdAt, pattern: 'd MMM'),
                style: TextStyle(fontSize: 10.5, color: context.palette.muted),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
