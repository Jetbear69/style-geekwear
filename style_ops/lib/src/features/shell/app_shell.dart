import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/brand_mark.dart';
import '../assistant/assistant_sheet.dart';
import 'home_screen.dart';
import 'settings_screen.dart';

class AppShell extends ConsumerStatefulWidget {
  const AppShell({super.key});

  @override
  ConsumerState<AppShell> createState() => _AppShellState();
}

class _AppShellState extends ConsumerState<AppShell> {
  final _homeKey = GlobalKey<HomeScreenState>();

  void _openSettings() {
    Navigator.of(
      context,
    ).push(MaterialPageRoute(builder: (_) => const SettingsScreen()));
  }

  void _onDestination(int index) {
    if (index == 2) {
      _openAssistant();
      return;
    }

    if (index == 0) {
      _homeKey.currentState?.goToSection(0);
      return;
    }

    _homeKey.currentState?.openModule(index);
  }

  void _openAssistant() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      backgroundColor: Colors.transparent,
      builder: (_) => const AssistantSheet(),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      extendBody: true,
      body: SafeArea(
        bottom: false,
        child: HomeScreen(key: _homeKey, onOpenSettings: _openSettings),
      ),
      bottomNavigationBar: _FloatingNavBar(
        currentIndex: 0,
        onTap: _onDestination,
      ),
    );
  }
}

class _FloatingNavBar extends StatelessWidget {
  const _FloatingNavBar({required this.currentIndex, required this.onTap});

  final int currentIndex;
  final ValueChanged<int> onTap;

  static const _items = [
    (LucideIcons.home, 'Inicio'),
    (LucideIcons.receipt, 'Pedidos'),
    (LucideIcons.sparkles, 'StyleIA'),
    (LucideIcons.truck, 'Envíos'),
    (LucideIcons.package, 'Stock'),
  ];

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.paddingOf(context).bottom;

    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, 10 + bottomInset),
      child: Container(
        height: 68,
        decoration: BoxDecoration(
          color: Theme.of(context).brightness == Brightness.dark
              ? context.palette.panel
              : AppColors.ink,
          borderRadius: BorderRadius.circular(34),
          border: Theme.of(context).brightness == Brightness.dark
              ? Border.all(color: context.palette.line)
              : null,
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.22),
              blurRadius: 26,
              offset: const Offset(0, 10),
            ),
          ],
        ),
        child: Row(
          children: [
            for (var index = 0; index < _items.length; index++)
              Expanded(
                child: _NavItem(
                  icon: _items[index].$1,
                  label: _items[index].$2,
                  selected: index == currentIndex,
                  isAssistant: index == 2,
                  onTap: () => onTap(index),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _NavItem extends StatelessWidget {
  const _NavItem({
    required this.icon,
    required this.label,
    required this.selected,
    required this.isAssistant,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final bool selected;
  final bool isAssistant;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final color = selected
        ? (isDark ? context.palette.ink : Colors.white)
        : (isDark
              ? context.palette.muted
              : Colors.white.withValues(alpha: 0.55));

    return Semantics(
      button: true,
      selected: selected,
      label: isAssistant ? 'Abrir StyleIA' : label,
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: onTap,
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            if (isAssistant)
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: const LinearGradient(
                    colors: [AppColors.purple, AppColors.purpleDark],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.purple.withValues(alpha: 0.4),
                      blurRadius: 14,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: const BrandMark(size: 30, radius: 9),
              )
            else
              Icon(icon, color: color, size: 22),
            SizedBox(height: isAssistant ? 3 : 4),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                color: isAssistant
                    ? (isDark ? context.palette.ink : Colors.white)
                    : color,
                fontSize: 9.5,
                fontWeight: selected ? FontWeight.w600 : FontWeight.w500,
                height: 1,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
