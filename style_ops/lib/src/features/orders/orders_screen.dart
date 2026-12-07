import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/models/models.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../widgets/common_widgets.dart';
import '../data_providers.dart';
import 'order_detail_screen.dart';

class OrdersScreen extends ConsumerStatefulWidget {
  const OrdersScreen({super.key});

  @override
  ConsumerState<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends ConsumerState<OrdersScreen> {
  late final TextEditingController _searchController;

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController(
      text: ref.read(orderFilterProvider).search ?? '',
    );
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _updateFilter(OrderFilter filter) {
    ref.read(orderFilterProvider.notifier).state = filter;
  }

  void _submitSearch(String value) {
    final current = ref.read(orderFilterProvider);
    _updateFilter(current.copyWith(search: value.trim()));
  }

  @override
  Widget build(BuildContext context) {
    final filter = ref.watch(orderFilterProvider);
    final ordersAsync = ref.watch(ordersProvider);
    final counts = ordersAsync.valueOrNull?.counts ?? const <String, int>{};

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
          child: Column(
            children: [
              TextField(
                controller: _searchController,
                textInputAction: TextInputAction.search,
                onSubmitted: _submitSearch,
                decoration: InputDecoration(
                  hintText: 'Buscar por pedido, cliente o DNI',
                  prefixIcon: const Icon(LucideIcons.search),
                  suffixIcon: _searchController.text.isEmpty
                      ? null
                      : IconButton(
                          icon: const Icon(LucideIcons.x),
                          onPressed: () {
                            _searchController.clear();
                            _updateFilter(
                              ref
                                  .read(orderFilterProvider)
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
                    _FilterChip(
                      label: 'Todos',
                      count: counts['all'] ?? 0,
                      selected: filter.status == null,
                      onTap: () =>
                          _updateFilter(filter.copyWith(clearStatus: true)),
                    ),
                    _FilterChip(
                      label: 'Preparación',
                      count: counts['preparing'] ?? 0,
                      selected: filter.status == 'PREPARING',
                      onTap: () =>
                          _updateFilter(filter.copyWith(status: 'PREPARING')),
                    ),
                    _FilterChip(
                      label: 'Empaquetados',
                      count: counts['packed'] ?? 0,
                      selected: filter.status == 'PACKED',
                      onTap: () =>
                          _updateFilter(filter.copyWith(status: 'PACKED')),
                    ),
                    _FilterChip(
                      label: 'Enviados',
                      count: counts['shipping'] ?? 0,
                      selected: filter.status == 'SHIPPING',
                      onTap: () =>
                          _updateFilter(filter.copyWith(status: 'SHIPPING')),
                    ),
                    _FilterChip(
                      label: 'Listos para recojo',
                      count: counts['ready_for_pickup'] ?? 0,
                      selected: filter.status == 'READY_FOR_PICKUP',
                      onTap: () => _updateFilter(
                        filter.copyWith(status: 'READY_FOR_PICKUP'),
                      ),
                    ),
                    _FilterChip(
                      label: 'Entregados',
                      count: counts['delivered'] ?? 0,
                      selected: filter.status == 'DELIVERED',
                      onTap: () =>
                          _updateFilter(filter.copyWith(status: 'DELIVERED')),
                    ),
                    _FilterChip(
                      label: 'Cancelados',
                      count: counts['cancelled'] ?? 0,
                      selected: filter.status == 'CANCEL',
                      onTap: () =>
                          _updateFilter(filter.copyWith(status: 'CANCEL')),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
        Expanded(
          child: ordersAsync.when(
            loading: () => const LoadingList(),
            error: (error, _) => ErrorView(
              message: error.toString(),
              onRetry: () => ref.invalidate(ordersProvider),
            ),
            data: (result) {
              if (result.items.isEmpty) {
                return const EmptyState(
                  icon: LucideIcons.receipt,
                  title: 'No hay pedidos',
                  message: 'Prueba con otro filtro o término de búsqueda.',
                );
              }

              return RefreshIndicator(
                onRefresh: () async {
                  ref.invalidate(ordersProvider);
                  await ref.read(ordersProvider.future);
                },
                child: ListView.separated(
                  padding: const EdgeInsets.fromLTRB(20, 6, 20, 100),
                  itemCount: result.items.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    final order = result.items[index];
                    return _OrderCard(order: order);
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

class _FilterChip extends StatelessWidget {
  const _FilterChip({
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

class _OrderCard extends StatelessWidget {
  const _OrderCard({required this.order});

  final OrderSummary order;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      onTap: () {
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => OrderDetailScreen(orderId: order.id),
          ),
        );
      },
      child: Column(
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  order.orderNumber,
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: 14,
                  ),
                ),
              ),
              StatusChip(
                label: order.statusLabel,
                color: orderStatusColor(order.status, order.statusLabel),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              CircleAvatar(
                radius: 16,
                backgroundColor: context.palette.purpleSoft,
                child: Text(
                  order.customer.isEmpty
                      ? 'C'
                      : order.customer[0].toUpperCase(),
                  style: const TextStyle(
                    color: AppColors.purple,
                    fontWeight: FontWeight.w800,
                    fontSize: 12,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      order.customer,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        fontSize: 13,
                      ),
                    ),
                    Text(
                      '${order.itemsCount} producto${order.itemsCount == 1 ? '' : 's'} · ${formatDate(order.createdAt)}',
                      style: TextStyle(
                        fontSize: 11.5,
                        color: context.palette.muted,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    formatMoney(order.total),
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 14,
                    ),
                  ),
                  const SizedBox(height: 3),
                  StatusChip(
                    label: order.paymentStatusLabel,
                    color: statusColor(order.paymentStatus),
                  ),
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }
}
