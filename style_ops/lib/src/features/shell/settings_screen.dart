import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/notifications/push_notifications.dart';
import '../../core/preferences/app_preferences.dart';
import '../../core/theme/app_theme.dart';
import '../../widgets/common_widgets.dart';
import '../auth/auth_controller.dart';

class SettingsScreen extends ConsumerStatefulWidget {
  const SettingsScreen({super.key});

  @override
  ConsumerState<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends ConsumerState<SettingsScreen> {
  Future<void> _logout() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Cerrar sesión'),
        content: const Text('¿Quieres salir de Style Ops?'),
        actions: [
          OutlinedButton(
            style: OutlinedButton.styleFrom(
              minimumSize: const Size(110, 50),
            ),
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Cancelar'),
          ),
          FilledButton(
            style: FilledButton.styleFrom(
              minimumSize: const Size(110, 50),
            ),
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Salir'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await ref.read(authControllerProvider.notifier).logout();
      if (!mounted) return;
      Navigator.of(context).popUntil((route) => route.isFirst);
    }
  }

  void _showAbout() {
    showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Style Ops'),
        content: const Text(
          'Aplicación interna de Style Geek Wear para gestionar ventas, pedidos, '
          'envíos, stock y consultas al asistente IA.\n\nVersión 1.0.0',
          style: TextStyle(height: 1.5),
        ),
        actions: [
          FilledButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Cerrar'),
          ),
        ],
      ),
    );
  }

  void _showGuide() {
    showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Guía rápida'),
        content: const Text(
          'En Inicio verás el resumen del negocio, los pedidos pendientes, los envíos y el estado del stock.\n\n'
          'Usa la barra inferior para abrir Pedidos, Envíos y Stock. Toca StyleIA en el centro para consultar al asistente con los datos reales de la tienda.\n\n'
          'Para editar productos, precios o configuración avanzada, usa el panel web administrativo.',
          style: TextStyle(height: 1.5),
        ),
        actions: [
          FilledButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Entendido'),
          ),
        ],
      ),
    );
  }

  void _showHelpCenter() {
    showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Centro de ayuda'),
        content: const Text(
          'Si necesitas ayuda con Style Ops, puedes contactarte al siguiente número:\n\n'
          'Soporte Style\n'
          'WhatsApp: +51 999 999 999',
          style: TextStyle(height: 1.5),
        ),
        actions: [
          FilledButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Cerrar'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(authControllerProvider).valueOrNull;
    final preferences =
        ref.watch(preferencesProvider).valueOrNull ?? const AppPreferences();

    return Scaffold(
      appBar: AppBar(title: const Text('Configuración')),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 32),
        children: [
          AppCard(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                _ProfileAvatar(
                  name: user?.name ?? 'Administrador',
                  photoUrl: user?.photoUrl,
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        user?.name ?? 'Administrador',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontWeight: FontWeight.w800,
                          fontSize: 15.5,
                          letterSpacing: -0.2,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        user?.email ?? 'Sin correo registrado',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 12,
                          color: context.palette.muted,
                        ),
                      ),
                      const SizedBox(height: 7),
                      const Text(
                        'Cuenta de administrador',
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w600,
                          color: AppColors.purple,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 28),
          const _GroupLabel('Preferencias'),
          const SizedBox(height: 8),
          AppCard(
            padding: EdgeInsets.zero,
            child: Column(
              children: [
                _PreferenceTile(
                  icon: LucideIcons.bell,
                  title: 'Notificaciones',
                  subtitle: 'Alertas de pedidos, pagos y stock en tu dispositivo',
                  value: preferences.notificationsEnabled,
                  onChanged: (value) async {
                    await ref
                        .read(preferencesProvider.notifier)
                        .setNotifications(value);
                    await PushNotifications.setEnabled(value);
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          const _GroupLabel('Apariencia'),
          const SizedBox(height: 8),
          AppCard(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    _TileIcon(LucideIcons.type),
                    SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Tamaño de texto',
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          SizedBox(height: 2),
                          Text(
                            'Elige el tamaño más cómodo para leer',
                            style: TextStyle(
                              fontSize: 11.5,
                              color: context.palette.muted,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                _TextSizeSelector(
                  value: preferences.textScale,
                  onChanged: ref
                      .read(preferencesProvider.notifier)
                      .setTextScale,
                ),
                const SizedBox(height: 22),
                Row(
                  children: [
                    _TileIcon(LucideIcons.moon),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Tema',
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Claro, oscuro o según el sistema',
                            style: TextStyle(
                              fontSize: 11.5,
                              color: context.palette.muted,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                SegmentedButton<ThemeMode>(
                  segments: const [
                    ButtonSegment(
                      value: ThemeMode.light,
                      icon: Icon(LucideIcons.sun, size: 16),
                      label: Text('Claro'),
                    ),
                    ButtonSegment(
                      value: ThemeMode.dark,
                      icon: Icon(LucideIcons.moon, size: 16),
                      label: Text('Oscuro'),
                    ),
                    ButtonSegment(
                      value: ThemeMode.system,
                      icon: Icon(LucideIcons.smartphone, size: 16),
                      label: Text('Auto'),
                    ),
                  ],
                  selected: {preferences.themeMode},
                  showSelectedIcon: false,
                  onSelectionChanged: (selection) => ref
                      .read(preferencesProvider.notifier)
                      .setThemeMode(selection.first),
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          const _GroupLabel('Aplicación'),
          const SizedBox(height: 8),
          AppCard(
            padding: EdgeInsets.zero,
            child: Column(
              children: [
                _SettingsTile(
                  icon: LucideIcons.bookOpen,
                  title: 'Guía rápida',
                  subtitle: 'Cómo usar Style Ops',
                  onTap: _showGuide,
                ),
                const Divider(height: 1, indent: 56),
                _SettingsTile(
                  icon: LucideIcons.helpCircle,
                  title: 'Centro de ayuda',
                  subtitle: 'Contacto y soporte',
                  onTap: _showHelpCenter,
                ),
                const Divider(height: 1, indent: 56),
                _SettingsTile(
                  icon: LucideIcons.info,
                  title: 'Acerca de Style Ops',
                  subtitle: 'Versión 1.0.0',
                  onTap: _showAbout,
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          AppCard(
            padding: EdgeInsets.zero,
            child: _SettingsTile(
              icon: LucideIcons.logOut,
              title: 'Cerrar sesión',
              subtitle: 'Salir de tu cuenta de administrador',
              color: AppColors.red,
              onTap: _logout,
            ),
          ),
          const SizedBox(height: 28),
          Text(
            'Style Geek Wear · Operaciones',
            textAlign: TextAlign.center,
            style: Theme.of(context).textTheme.labelSmall?.copyWith(
              color: context.palette.muted,
              fontSize: 10.5,
            ),
          ),
        ],
      ),
    );
  }
}

class _TextSizeSelector extends StatelessWidget {
  const _TextSizeSelector({required this.value, required this.onChanged});

  final double value;
  final ValueChanged<double> onChanged;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: _TextSizeOption(
            label: 'Normal',
            previewSize: 13,
            selected: value < 1.06,
            onTap: () => onChanged(1),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _TextSizeOption(
            label: 'Grande',
            previewSize: 17,
            selected: value >= 1.06,
            onTap: () => onChanged(1.12),
          ),
        ),
      ],
    );
  }
}

class _TextSizeOption extends StatelessWidget {
  const _TextSizeOption({
    required this.label,
    required this.previewSize,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final double previewSize;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      selected: selected,
      button: true,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(12),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 160),
            padding: const EdgeInsets.symmetric(vertical: 10),
            decoration: BoxDecoration(
              color: selected
                  ? context.palette.purpleSoft
                  : context.palette.panel,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: selected ? AppColors.purple : Colors.transparent,
              ),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(
                  'Aa',
                  style: TextStyle(
                    fontSize: previewSize,
                    fontWeight: FontWeight.w800,
                    color: selected ? AppColors.purple : context.palette.muted,
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w600,
                    color: selected
                        ? AppColors.purple
                        : context.palette.inkSoft,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _ProfileAvatar extends StatelessWidget {
  const _ProfileAvatar({required this.name, this.photoUrl});

  final String name;
  final String? photoUrl;

  @override
  Widget build(BuildContext context) {
    final fallback = Container(
      color: AppColors.ink,
      alignment: Alignment.center,
      child: Text(
        _initials(name),
        style: const TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.w800,
          fontSize: 16,
        ),
      ),
    );

    return ClipRRect(
      borderRadius: BorderRadius.circular(16),
      child: SizedBox(
        width: 52,
        height: 52,
        child: photoUrl == null || photoUrl!.isEmpty
            ? fallback
            : Image.network(
                photoUrl!,
                fit: BoxFit.cover,
                errorBuilder: (context, error, stackTrace) => fallback,
                loadingBuilder: (context, child, progress) =>
                    progress == null ? child : fallback,
              ),
      ),
    );
  }
}

class _PreferenceTile extends StatelessWidget {
  const _PreferenceTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.value,
    required this.onChanged,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final bool value;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 13, 12, 13),
      child: Row(
        children: [
          _TileIcon(icon),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: TextStyle(
                    fontSize: 11.5,
                    color: context.palette.muted,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          _AppSwitch(value: value, onChanged: onChanged),
        ],
      ),
    );
  }
}

class _AppSwitch extends StatelessWidget {
  const _AppSwitch({required this.value, required this.onChanged});

  final bool value;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      toggled: value,
      button: true,
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () => onChanged(!value),
        child: SizedBox(
          width: 48,
          height: 48,
          child: Center(
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 180),
              curve: Curves.easeOut,
              width: 46,
              height: 28,
              padding: const EdgeInsets.all(3),
              decoration: BoxDecoration(
                color: value ? AppColors.purple : context.palette.line,
                borderRadius: BorderRadius.circular(14),
                boxShadow: value
                    ? [
                        BoxShadow(
                          color: AppColors.purple.withValues(alpha: 0.25),
                          blurRadius: 8,
                          offset: const Offset(0, 2),
                        ),
                      ]
                    : null,
              ),
              child: AnimatedAlign(
                duration: const Duration(milliseconds: 180),
                curve: Curves.easeOut,
                alignment: value ? Alignment.centerRight : Alignment.centerLeft,
                child: Container(
                  width: 22,
                  height: 22,
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    shape: BoxShape.circle,
                    boxShadow: [
                      BoxShadow(
                        color: Color(0x22000000),
                        blurRadius: 3,
                        offset: Offset(0, 1),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

String _initials(String? name) {
  if (name == null || name.trim().isEmpty) {
    return 'SG';
  }
  final parts = name.trim().split(RegExp(r'\s+'));
  if (parts.length == 1) {
    return parts.first
        .substring(0, parts.first.length >= 2 ? 2 : 1)
        .toUpperCase();
  }
  return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
}

class _GroupLabel extends StatelessWidget {
  const _GroupLabel(this.label);

  final String label;

  @override
  Widget build(BuildContext context) {
    return Text(
      label.toUpperCase(),
      style: Theme.of(context).textTheme.labelSmall?.copyWith(
        color: context.palette.muted,
        fontWeight: FontWeight.w700,
        letterSpacing: 0.8,
        fontSize: 10.5,
      ),
    );
  }
}

class _TileIcon extends StatelessWidget {
  const _TileIcon(this.icon, {this.color});

  final IconData icon;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 36,
      height: 36,
      decoration: BoxDecoration(
        color: context.palette.panel,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Icon(icon, size: 18, color: color ?? context.palette.inkSoft),
    );
  }
}

class _SettingsTile extends StatelessWidget {
  const _SettingsTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
    this.color,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final foreground = color ?? context.palette.inkSoft;

    return ListTile(
      onTap: onTap,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      leading: _TileIcon(icon, color: color),
      title: Text(
        title,
        style: TextStyle(
          fontSize: 13.5,
          fontWeight: FontWeight.w600,
          color: foreground,
        ),
      ),
      subtitle: Text(
        subtitle,
        style: TextStyle(fontSize: 11.5, color: context.palette.muted),
      ),
      trailing: Icon(
        LucideIcons.chevronRight,
        size: 19,
        color: context.palette.muted,
      ),
    );
  }
}
