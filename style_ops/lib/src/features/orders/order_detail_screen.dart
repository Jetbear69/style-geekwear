import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/models/models.dart';
import '../../core/network/api_repository.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../widgets/common_widgets.dart';
import '../data_providers.dart';

class OrderDetailScreen extends ConsumerStatefulWidget {
  const OrderDetailScreen({super.key, required this.orderId});

  final int orderId;

  @override
  ConsumerState<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends ConsumerState<OrderDetailScreen> {
  bool _busy = false;

  Future<void> _run(
    Future<void> Function() action,
    String successMessage,
  ) async {
    setState(() => _busy = true);

    try {
      await action();
      ref.invalidate(orderDetailProvider(widget.orderId));
      ref.invalidate(ordersProvider);
      ref.invalidate(summaryProvider);

      if (!mounted) {
        return;
      }

      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(successMessage)));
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

  Future<void> _confirmCancel() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Cancelar pedido'),
        content: const Text(
          'El pedido se cancelará y el stock regresará al inventario. Esta acción no se puede deshacer.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Volver'),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppColors.red),
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Cancelar pedido'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await _run(
        () => ref.read(apiRepositoryProvider).cancelOrder(widget.orderId),
        'Pedido cancelado y stock restaurado.',
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final detailAsync = ref.watch(orderDetailProvider(widget.orderId));

    return Scaffold(
      appBar: AppBar(
        title: const Text('Detalle del pedido'),
        actions: [
          IconButton(
            onPressed: () =>
                ref.invalidate(orderDetailProvider(widget.orderId)),
            icon: const Icon(LucideIcons.refreshCw),
          ),
        ],
      ),
      body: detailAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => ErrorView(
          message: error.toString(),
          onRetry: () => ref.invalidate(orderDetailProvider(widget.orderId)),
        ),
        data: (detail) {
          final order = detail.summary;

          return ListView(
            padding: const EdgeInsets.fromLTRB(20, 8, 20, 32),
            children: [
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  color: AppColors.ink,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            order.orderNumber,
                            style: Theme.of(context).textTheme.titleLarge
                                ?.copyWith(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w800,
                                ),
                          ),
                        ),
                        StatusChip(
                          label: order.statusLabel,
                          color: Colors.white,
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      formatDate(
                        order.createdAt,
                        pattern: "d 'de' MMMM, HH:mm",
                      ),
                      style: const TextStyle(
                        color: Colors.white70,
                        fontSize: 12.5,
                      ),
                    ),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Text(
                          formatMoney(order.total),
                          style: Theme.of(context).textTheme.headlineSmall
                              ?.copyWith(
                                color: Colors.white,
                                fontWeight: FontWeight.w800,
                              ),
                        ),
                        const Spacer(),
                        StatusChip(
                          label: order.paymentStatusLabel,
                          color: Colors.white,
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),
              const SectionHeader(title: 'Cliente'),
              const SizedBox(height: 10),
              _InfoCard(
                children: [
                  _InfoRow(
                    icon: LucideIcons.user,
                    label: detail.customer?.name ?? order.customer,
                  ),
                  if (detail.customer?.dni != null)
                    _InfoRow(
                      icon: LucideIcons.contact,
                      label: 'DNI ${detail.customer!.dni!}',
                    ),
                  if (detail.customer?.phone != null)
                    _InfoRow(
                      icon: LucideIcons.phone,
                      label: detail.customer!.phone!,
                    ),
                  if (detail.customer?.email != null)
                    _InfoRow(
                      icon: LucideIcons.mail,
                      label: detail.customer!.email!,
                    ),
                ],
              ),
              if (detail.address != null) ...[
                const SizedBox(height: 20),
                const SectionHeader(title: 'Entrega'),
                const SizedBox(height: 10),
                _InfoCard(
                  children: [
                    _InfoRow(
                      icon: LucideIcons.mapPin,
                      label:
                          [
                                detail.address!.addressLine,
                                detail.address!.district,
                              ]
                              .whereType<String>()
                              .where((e) => e.isNotEmpty)
                              .join(', '),
                    ),
                    if (detail.address!.reference != null)
                      _InfoRow(
                        icon: LucideIcons.map,
                        label: 'Ref. ${detail.address!.reference!}',
                      ),
                    if (detail.shippingTypeLabel != null)
                      _InfoRow(
                        icon: LucideIcons.truck,
                        label: 'Envío ${detail.shippingTypeLabel}',
                      ),
                  ],
                ),
              ],
              const SizedBox(height: 20),
              SectionHeader(title: 'Productos (${detail.items.length})'),
              const SizedBox(height: 10),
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
                      index < detail.items.length;
                      index++
                    ) ...[
                      _ItemRow(item: detail.items[index]),
                      if (index < detail.items.length - 1)
                        Divider(height: 24, color: context.palette.panel),
                    ],
                  ],
                ),
              ),
              const SizedBox(height: 20),
              const SectionHeader(title: 'Resumen'),
              const SizedBox(height: 10),
              _InfoCard(
                children: [
                  _TotalRow(label: 'Subtotal', value: detail.subtotal),
                  if (detail.discount > 0)
                    _TotalRow(label: 'Descuento', value: -detail.discount),
                  _TotalRow(label: 'Envío', value: detail.shippingCost),
                  const Divider(height: 22),
                  _TotalRow(label: 'Total', value: order.total, bold: true),
                ],
              ),
              if (detail.notes != null) ...[
                const SizedBox(height: 20),
                const SectionHeader(title: 'Notas'),
                const SizedBox(height: 10),
                _InfoCard(
                  children: [
                    Text(
                      detail.notes!,
                      style: const TextStyle(fontSize: 13, height: 1.4),
                    ),
                  ],
                ),
              ],
              if (detail.canPack || detail.canCancel) ...[
                const SizedBox(height: 26),
                if (detail.canPack)
                  FilledButton.icon(
                    onPressed: _busy
                        ? null
                        : () => _run(
                            () => ref
                                .read(apiRepositoryProvider)
                                .packOrder(widget.orderId),
                            'Pedido marcado como empaquetado.',
                          ),
                    icon: _busy
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Icon(LucideIcons.packageSearch),
                    label: const Text('Marcar como empaquetado'),
                  ),
                if (detail.canPack && detail.canCancel)
                  const SizedBox(height: 10),
                if (detail.canCancel)
                  OutlinedButton.icon(
                    onPressed: _busy ? null : _confirmCancel,
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.red,
                      side: const BorderSide(color: AppColors.red),
                      minimumSize: const Size.fromHeight(50),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(16),
                      ),
                    ),
                    icon: const Icon(LucideIcons.xCircle),
                    label: const Text('Cancelar pedido'),
                  ),
              ],
            ],
          );
        },
      ),
    );
  }
}

class _InfoCard extends StatelessWidget {
  const _InfoCard({required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: context.palette.surface,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: context.palette.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: children,
      ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow({required this.icon, required this.label});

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

class _ItemRow extends StatelessWidget {
  const _ItemRow({required this.item});

  final OrderLine item;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: 42,
          height: 42,
          decoration: BoxDecoration(
            color: context.palette.purpleSoft,
            borderRadius: BorderRadius.circular(12),
          ),
          child: const Icon(
            LucideIcons.shirt,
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
                item.name,
                style: const TextStyle(
                  fontWeight: FontWeight.w600,
                  fontSize: 13.5,
                ),
              ),
              Text(
                [
                  if (item.size != null) 'Talla ${item.size}',
                  if (item.sku != null) item.sku!,
                  'x${item.quantity}',
                ].join(' · '),
                style: TextStyle(fontSize: 11.5, color: context.palette.muted),
              ),
            ],
          ),
        ),
        const SizedBox(width: 8),
        Text(
          formatMoney(item.subtotal),
          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
        ),
      ],
    );
  }
}

class _TotalRow extends StatelessWidget {
  const _TotalRow({
    required this.label,
    required this.value,
    this.bold = false,
  });

  final String label;
  final double value;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    final style = TextStyle(
      fontSize: bold ? 15 : 13.5,
      fontWeight: bold ? FontWeight.w800 : FontWeight.w500,
    );

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        children: [
          Text(label, style: style),
          const Spacer(),
          Text(formatMoney(value), style: style),
        ],
      ),
    );
  }
}
