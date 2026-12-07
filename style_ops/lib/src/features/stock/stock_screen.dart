import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/app_config.dart';
import '../../core/models/models.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../widgets/common_widgets.dart';
import '../data_providers.dart';

class StockScreen extends ConsumerStatefulWidget {
  const StockScreen({super.key});

  @override
  ConsumerState<StockScreen> createState() => _StockScreenState();
}

class _StockScreenState extends ConsumerState<StockScreen> {
  late final TextEditingController _searchController;

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController(
      text: ref.read(stockFilterProvider).search ?? '',
    );
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _updateFilter(StockFilter filter) {
    ref.read(stockFilterProvider.notifier).state = filter;
  }

  @override
  Widget build(BuildContext context) {
    final filter = ref.watch(stockFilterProvider);
    final stockAsync = ref.watch(stockProvider);
    final result = stockAsync.valueOrNull;
    final total = result?.total ?? 0;
    final low = result?.lowStock ?? 0;
    final out = result?.outOfStock ?? 0;
    final available = (total - low - out).clamp(0, total);

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
          child: Column(
            children: [
              TextField(
                controller: _searchController,
                textInputAction: TextInputAction.search,
                onSubmitted: (value) => _updateFilter(
                  ref.read(stockFilterProvider).copyWith(search: value.trim()),
                ),
                decoration: InputDecoration(
                  hintText: 'Buscar producto o SKU',
                  prefixIcon: const Icon(LucideIcons.search),
                  suffixIcon: _searchController.text.isEmpty
                      ? null
                      : IconButton(
                          icon: const Icon(LucideIcons.x),
                          onPressed: () {
                            _searchController.clear();
                            _updateFilter(
                              ref
                                  .read(stockFilterProvider)
                                  .copyWith(search: ''),
                            );
                            setState(() {});
                          },
                        ),
                ),
                onChanged: (_) => setState(() {}),
              ),
              const SizedBox(height: 12),
              SizedBox(
                height: 38,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    _StockFilterChip(
                      label: 'Todos',
                      count: total,
                      selected: filter.availability == null,
                      onTap: () => _updateFilter(
                        filter.copyWith(clearAvailability: true),
                      ),
                    ),
                    _StockFilterChip(
                      label: 'En stock',
                      count: available,
                      selected: filter.availability == 'Disponible',
                      onTap: () => _updateFilter(
                        filter.copyWith(availability: 'Disponible'),
                      ),
                    ),
                    _StockFilterChip(
                      label: 'Stock bajo',
                      count: low,
                      selected: filter.availability == 'Stock Bajo',
                      onTap: () => _updateFilter(
                        filter.copyWith(availability: 'Stock Bajo'),
                      ),
                    ),
                    _StockFilterChip(
                      label: 'Agotados',
                      count: out,
                      selected: filter.availability == 'Agotado',
                      onTap: () => _updateFilter(
                        filter.copyWith(availability: 'Agotado'),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
        Expanded(
          child: stockAsync.when(
            loading: () => const LoadingList(),
            error: (error, _) => ErrorView(
              message: error.toString(),
              onRetry: () => ref.invalidate(stockProvider),
            ),
            data: (result) {
              if (result.items.isEmpty) {
                return const EmptyState(
                  icon: LucideIcons.packageSearch,
                  title: 'No hay productos',
                  message: 'Prueba con otro filtro o término de búsqueda.',
                );
              }

              return RefreshIndicator(
                onRefresh: () async {
                  ref.invalidate(stockProvider);
                  await ref.read(stockProvider.future);
                },
                child: ListView.separated(
                  padding: const EdgeInsets.fromLTRB(20, 6, 20, 100),
                  itemCount: result.items.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    return _StockCard(product: result.items[index]);
                  },
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}

class _StockFilterChip extends StatelessWidget {
  const _StockFilterChip({
    required this.label,
    required this.count,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final int count;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        selected: selected,
        onSelected: (_) => onTap(),
        label: Text('$label · $count'),
        labelStyle: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w600,
          color: selected ? AppColors.purpleDark : context.palette.muted,
        ),
        showCheckmark: false,
      ),
    );
  }
}

class _StockCard extends StatelessWidget {
  const _StockCard({required this.product});

  final StockProduct product;

  @override
  Widget build(BuildContext context) {
    final color = statusColor(product.availability.toUpperCase());

    return AppCard(
      padding: const EdgeInsets.all(14),
      onTap: () {
        showModalBottomSheet(
          context: context,
          isScrollControlled: true,
          backgroundColor: Colors.transparent,
          builder: (_) => _StockSheet(product: product),
        );
      },
      child: Row(
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(14),
            child: SizedBox(
              width: 56,
              height: 56,
              child: product.imagePath == null
                  ? Container(
                      color: context.palette.purpleSoft,
                      child: const Icon(
                        LucideIcons.shirt,
                        color: AppColors.purple,
                      ),
                    )
                  : Image.network(
                      '${AppConfig.storageUrl}/${product.imagePath}',
                      fit: BoxFit.cover,
                      errorBuilder: (_, _, _) => Container(
                        color: context.palette.purpleSoft,
                        child: const Icon(
                          LucideIcons.shirt,
                          color: AppColors.purple,
                        ),
                      ),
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
                    fontWeight: FontWeight.w700,
                    fontSize: 13.5,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  [
                    product.sku,
                    product.category,
                    product.collection,
                  ].whereType<String>().where((e) => e.isNotEmpty).join(' · '),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 11.5,
                    color: context.palette.muted,
                  ),
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 5,
                  runSpacing: 5,
                  children: [
                    for (final size in product.sizes)
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 7,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: context.palette.panel,
                          borderRadius: BorderRadius.circular(7),
                        ),
                        child: Text(
                          '${size.name}: ${size.stock}',
                          style: const TextStyle(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(width: 10),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                formatMoney(product.price),
                style: const TextStyle(
                  fontWeight: FontWeight.w800,
                  fontSize: 13,
                ),
              ),
              const SizedBox(height: 6),
              StatusChip(label: '${product.currentStock} unid.', color: color),
            ],
          ),
        ],
      ),
    );
  }
}

class _StockSheet extends StatelessWidget {
  const _StockSheet({required this.product});

  final StockProduct product;

  @override
  Widget build(BuildContext context) {
    final color = statusColor(product.availability.toUpperCase());

    return Container(
      decoration: BoxDecoration(
        color: context.palette.bg,
        borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
      ),
      child: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 10, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 44,
                  height: 4,
                  decoration: BoxDecoration(
                    color: const Color(0xFFD1D5DB),
                    borderRadius: BorderRadius.circular(99),
                  ),
                ),
              ),
              const SizedBox(height: 18),
              Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(16),
                    child: SizedBox(
                      width: 64,
                      height: 64,
                      child: product.imagePath == null
                          ? Container(
                              color: context.palette.purpleSoft,
                              child: const Icon(
                                LucideIcons.shirt,
                                color: AppColors.purple,
                              ),
                            )
                          : Image.network(
                              '${AppConfig.storageUrl}/${product.imagePath}',
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => Container(
                                color: context.palette.purpleSoft,
                                child: const Icon(
                                  LucideIcons.shirt,
                                  color: AppColors.purple,
                                ),
                              ),
                            ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          product.name,
                          style: Theme.of(context).textTheme.titleMedium
                              ?.copyWith(fontWeight: FontWeight.w800),
                        ),
                        Text(
                          product.sku,
                          style: TextStyle(
                            fontSize: 12,
                            color: context.palette.muted,
                          ),
                        ),
                        const SizedBox(height: 6),
                        StatusChip(label: product.availability, color: color),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              Row(
                children: [
                  Expanded(
                    child: _Metric(
                      label: 'Stock total',
                      value: '${product.currentStock}',
                      accent: color,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: _Metric(
                      label: 'Stock mínimo',
                      value: '${product.minimumStock}',
                      accent: context.palette.muted,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: _Metric(
                      label: 'Precio',
                      value: formatMoney(product.price),
                      accent: AppColors.purple,
                    ),
                  ),
                ],
              ),
              if (product.sizes.isNotEmpty) ...[
                const SizedBox(height: 20),
                Text(
                  'Stock por talla',
                  style: Theme.of(
                    context,
                  ).textTheme.titleSmall?.copyWith(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 10),
                for (final size in product.sizes)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 4),
                    child: Row(
                      children: [
                        Container(
                          width: 34,
                          height: 30,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: context.palette.surface,
                            borderRadius: BorderRadius.circular(9),
                            border: Border.all(color: context.palette.line),
                          ),
                          child: Text(
                            size.name,
                            style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              fontSize: 12,
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(99),
                            child: LinearProgressIndicator(
                              minHeight: 7,
                              value: size.minimumStock <= 0
                                  ? (size.stock > 0 ? 1 : 0)
                                  : (size.stock / (size.minimumStock * 2))
                                        .clamp(0, 1),
                              backgroundColor: context.palette.line,
                              color: size.stock <= 0
                                  ? AppColors.red
                                  : (size.stock <= size.minimumStock
                                        ? AppColors.amber
                                        : AppColors.green),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Text(
                          '${size.stock} / mín. ${size.minimumStock}',
                          style: TextStyle(
                            fontSize: 11.5,
                            color: context.palette.muted,
                          ),
                        ),
                      ],
                    ),
                  ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _Metric extends StatelessWidget {
  const _Metric({
    required this.label,
    required this.value,
    required this.accent,
  });

  final String label;
  final String value;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: context.palette.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: context.palette.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(fontSize: 10.5, color: context.palette.muted),
          ),
          const SizedBox(height: 3),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontWeight: FontWeight.w800,
              fontSize: 14,
              color: accent,
            ),
          ),
        ],
      ),
    );
  }
}
