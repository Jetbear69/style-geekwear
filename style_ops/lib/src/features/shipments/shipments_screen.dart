import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/models/models.dart';
import '../../core/network/api_repository.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../widgets/common_widgets.dart';
import '../data_providers.dart';

class ShipmentsScreen extends ConsumerStatefulWidget {
  const ShipmentsScreen({super.key});

  @override
  ConsumerState<ShipmentsScreen> createState() => _ShipmentsScreenState();
}

class _ShipmentsScreenState extends ConsumerState<ShipmentsScreen> {
  late final TextEditingController _searchController;

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController(
      text: ref.read(shipmentFilterProvider).search ?? '',
    );
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _updateFilter(ShipmentFilter filter) {
    ref.read(shipmentFilterProvider.notifier).state = filter;
  }

  @override
  Widget build(BuildContext context) {
    final filter = ref.watch(shipmentFilterProvider);
    final shipmentsAsync = ref.watch(shipmentsProvider);
    final counts = shipmentsAsync.valueOrNull?.counts ?? const <String, int>{};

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
                  ref
                      .read(shipmentFilterProvider)
                      .copyWith(search: value.trim()),
                ),
                decoration: InputDecoration(
                  hintText: 'Buscar por guía, pedido o cliente',
                  prefixIcon: const Icon(LucideIcons.search),
                  suffixIcon: _searchController.text.isEmpty
                      ? null
                      : IconButton(
                          icon: const Icon(LucideIcons.x),
                          onPressed: () {
                            _searchController.clear();
                            _updateFilter(
                              ref
                                  .read(shipmentFilterProvider)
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
                    _ShipmentFilterChip(
                      label: 'Todos',
                      count: counts['all'] ?? 0,
                      selected: filter.status == null,
                      onTap: () =>
                          _updateFilter(filter.copyWith(clearStatus: true)),
                    ),
                    _ShipmentFilterChip(
                      label: 'En tránsito',
                      count: counts['shipping'] ?? 0,
                      selected: filter.status == 'SHIPPING',
                      onTap: () =>
                          _updateFilter(filter.copyWith(status: 'SHIPPING')),
                    ),
                    _ShipmentFilterChip(
                      label: 'Listos para recojo',
                      count: counts['ready_for_pickup'] ?? 0,
                      selected: filter.status == 'READY_FOR_PICKUP',
                      onTap: () => _updateFilter(
                        filter.copyWith(status: 'READY_FOR_PICKUP'),
                      ),
                    ),
                    _ShipmentFilterChip(
                      label: 'Entregados',
                      count: counts['delivered'] ?? 0,
                      selected: filter.status == 'DELIVERED',
                      onTap: () =>
                          _updateFilter(filter.copyWith(status: 'DELIVERED')),
                    ),
                    _ShipmentFilterChip(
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
          child: shipmentsAsync.when(
            loading: () => const LoadingList(),
            error: (error, _) => ErrorView(
              message: error.toString(),
              onRetry: () => ref.invalidate(shipmentsProvider),
            ),
            data: (result) {
              if (result.items.isEmpty) {
                return const EmptyState(
                  icon: LucideIcons.truck,
                  title: 'No hay envíos',
                  message:
                      'Los envíos aparecen cuando un pedido sale del almacén.',
                );
              }

              return RefreshIndicator(
                onRefresh: () async {
                  ref.invalidate(shipmentsProvider);
                  await ref.read(shipmentsProvider.future);
                },
                child: ListView.separated(
                  padding: const EdgeInsets.fromLTRB(20, 6, 20, 100),
                  itemCount: result.items.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    return _ShipmentCard(shipment: result.items[index]);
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

class _ShipmentFilterChip extends StatelessWidget {
  const _ShipmentFilterChip({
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

class _ShipmentCard extends StatelessWidget {
  const _ShipmentCard({required this.shipment});

  final ShipmentItem shipment;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      onTap: () {
        showModalBottomSheet(
          context: context,
          isScrollControlled: true,
          backgroundColor: Colors.transparent,
          builder: (_) => _ShipmentSheet(shipment: shipment),
        );
      },
      child: Column(
        children: [
          Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: context.palette.purpleSoft,
                  borderRadius: BorderRadius.circular(13),
                ),
                child: const Icon(
                  LucideIcons.truck,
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
                      shipment.trackingCode,
                      style: const TextStyle(
                        fontWeight: FontWeight.w800,
                        fontSize: 13.5,
                      ),
                    ),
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
              StatusChip(
                label: shipment.statusLabel,
                color: statusColor(shipment.status),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Icon(LucideIcons.mapPin, size: 15, color: context.palette.muted),
              const SizedBox(width: 5),
              Expanded(
                child: Text(
                  [
                    shipment.district,
                    shipment.addressLine,
                  ].whereType<String>().where((e) => e.isNotEmpty).join(', '),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12),
                ),
              ),
              Text(
                formatMoney(shipment.total),
                style: const TextStyle(
                  fontWeight: FontWeight.w700,
                  fontSize: 12.5,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _ShipmentSheet extends ConsumerStatefulWidget {
  const _ShipmentSheet({required this.shipment});

  final ShipmentItem shipment;

  @override
  ConsumerState<_ShipmentSheet> createState() => _ShipmentSheetState();
}

class _ShipmentSheetState extends ConsumerState<_ShipmentSheet> {
  bool _busy = false;

  Future<void> _update(String status, String message) async {
    setState(() => _busy = true);

    try {
      await ref
          .read(apiRepositoryProvider)
          .updateShipment(widget.shipment.id, status);
      ref.invalidate(shipmentsProvider);
      ref.invalidate(summaryProvider);

      if (!mounted) {
        return;
      }

      Navigator.pop(context);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(message)));
    } catch (error) {
      if (!mounted) {
        return;
      }

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString()),
          backgroundColor: AppColors.red,
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final shipment = widget.shipment;

    return Container(
      decoration: BoxDecoration(
        color: context.palette.bg,
        borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
      ),
      child: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 10, 20, 20),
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
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          shipment.trackingCode,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(fontWeight: FontWeight.w800),
                        ),
                        Text(
                          '${shipment.orderNumber} · ${formatMoney(shipment.total)}',
                          style: TextStyle(
                            fontSize: 12.5,
                            color: context.palette.muted,
                          ),
                        ),
                      ],
                    ),
                  ),
                  StatusChip(
                    label: shipment.statusLabel,
                    color: statusColor(shipment.status),
                  ),
                ],
              ),
              const SizedBox(height: 18),
              _DetailRow(icon: LucideIcons.user, label: shipment.customer),
              if (shipment.phone != null)
                _DetailRow(icon: LucideIcons.phone, label: shipment.phone!),
              if (shipment.addressLine != null)
                _DetailRow(
                  icon: LucideIcons.mapPin,
                  label: [
                    shipment.addressLine,
                    shipment.district,
                  ].whereType<String>().where((e) => e.isNotEmpty).join(', '),
                ),
              if (shipment.reference != null)
                _DetailRow(
                  icon: LucideIcons.map,
                  label: 'Ref. ${shipment.reference!}',
                ),
              if (shipment.courierName != null)
                _DetailRow(
                  icon: LucideIcons.building2,
                  label: shipment.courierName!,
                ),
              if (shipment.carrierTracking != null)
                _DetailRow(
                  icon: LucideIcons.qrCode,
                  label: 'Guía courier: ${shipment.carrierTracking!}',
                ),
              if (shipment.deliveryPerson != null)
                _DetailRow(
                  icon: LucideIcons.bike,
                  label: shipment.deliveryPerson!,
                ),
              if (shipment.vehicle != null)
                _DetailRow(icon: LucideIcons.car, label: shipment.vehicle!),
              if (shipment.shippedAt != null)
                _DetailRow(
                  icon: LucideIcons.clock,
                  label: 'Enviado ${formatDate(shipment.shippedAt)}',
                ),
              if (shipment.estimatedDelivery != null)
                _DetailRow(
                  icon: LucideIcons.calendar,
                  label:
                      'Entrega estimada ${formatDate(shipment.estimatedDelivery, pattern: 'd MMM')}',
                ),
              const SizedBox(height: 18),
              if (shipment.status == 'SHIPPING' &&
                  shipment.shippingType == 'COURIER') ...[
                FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.green,
                  ),
                  onPressed: _busy
                      ? null
                      : () => _update(
                          'READY_FOR_PICKUP',
                          'Pedido listo para recojo en agencia.',
                        ),
                  icon: const Icon(LucideIcons.messageCircleText),
                  label: const Text('Marcar listo para recojo'),
                ),
              ] else if (shipment.status == 'SHIPPING') ...[
                FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.green,
                  ),
                  onPressed: _busy
                      ? null
                      : () => _update(
                          'DELIVERED',
                          'Envío marcado como entregado.',
                        ),
                  icon: const Icon(LucideIcons.checkCircle2),
                  label: const Text('Marcar como entregado'),
                ),
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppColors.red,
                    side: const BorderSide(color: AppColors.red),
                    minimumSize: const Size.fromHeight(48),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                    ),
                  ),
                  onPressed: _busy
                      ? null
                      : () => _update('CANCEL', 'Envío cancelado.'),
                  icon: const Icon(LucideIcons.xCircle),
                  label: const Text('Cancelar envío'),
                ),
              ] else if (shipment.status == 'READY_FOR_PICKUP') ...[
                FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.green,
                  ),
                  onPressed: _busy
                      ? null
                      : () => _update(
                          'DELIVERED',
                          'Recojo confirmado. Pedido entregado.',
                        ),
                  icon: const Icon(LucideIcons.checkCircle2),
                  label: const Text('Confirmar recojo'),
                ),
              ] else if (shipment.status == 'PACKED' ||
                  shipment.status == 'PREPARING') ...[
                FilledButton.icon(
                  onPressed: _busy
                      ? null
                      : () => _update('SHIPPING', 'Envío marcado en tránsito.'),
                  icon: const Icon(LucideIcons.truck),
                  label: const Text('Marcar en tránsito'),
                ),
              ],
              if (_busy) ...[
                const SizedBox(height: 14),
                const Center(
                  child: SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(strokeWidth: 2),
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

class _DetailRow extends StatelessWidget {
  const _DetailRow({required this.icon, required this.label});

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 17, color: context.palette.muted),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              label,
              style: const TextStyle(fontSize: 13.5, height: 1.35),
            ),
          ),
        ],
      ),
    );
  }
}
