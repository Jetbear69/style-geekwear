import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

class AppColors {
  static const Color bg = Color(0xFFF7F7F8);
  static const Color surface = Colors.white;
  static const Color panel = Color(0xFFF2F2F4);
  static const Color ink = Color(0xFF101012);
  static const Color inkSoft = Color(0xFF3F3F46);
  static const Color muted = Color(0xFF71717A);
  static const Color line = Color(0xFFE6E6E9);
  static const Color purple = Color(0xFF7C3AED);
  static const Color purpleDark = Color(0xFF4C1D95);
  static const Color purpleSoft = Color(0xFFF5F0FF);
  static const Color purpleLight = Color(0xFFEDE4FF);
  static const Color green = Color(0xFF16A34A);
  static const Color amber = Color(0xFFD97706);
  static const Color red = Color(0xFFDC2626);
  static const Color blue = Color(0xFF2563EB);

  /// Gris azulado neutro para "Pago pendiente". Debe coincidir con el
  /// badge web `bg-[#F1F5F9] text-[#334155]`.
  static const Color slate = Color(0xFF334155);
}

@immutable
class AppPalette extends ThemeExtension<AppPalette> {
  const AppPalette({
    required this.bg,
    required this.surface,
    required this.panel,
    required this.ink,
    required this.inkSoft,
    required this.muted,
    required this.line,
    required this.purpleSoft,
    required this.purpleLight,
  });

  static const light = AppPalette(
    bg: AppColors.bg,
    surface: AppColors.surface,
    panel: AppColors.panel,
    ink: AppColors.ink,
    inkSoft: AppColors.inkSoft,
    muted: AppColors.muted,
    line: AppColors.line,
    purpleSoft: AppColors.purpleSoft,
    purpleLight: AppColors.purpleLight,
  );

  static const dark = AppPalette(
    bg: Color(0xFF0B0B0F),
    surface: Color(0xFF151519),
    panel: Color(0xFF202027),
    ink: Color(0xFFF7F7FA),
    inkSoft: Color(0xFFD4D4D8),
    muted: Color(0xFFA1A1AA),
    line: Color(0xFF2B2B33),
    purpleSoft: Color(0xFF281A42),
    purpleLight: Color(0xFF3B2663),
  );

  final Color bg;
  final Color surface;
  final Color panel;
  final Color ink;
  final Color inkSoft;
  final Color muted;
  final Color line;
  final Color purpleSoft;
  final Color purpleLight;

  @override
  AppPalette copyWith({
    Color? bg,
    Color? surface,
    Color? panel,
    Color? ink,
    Color? inkSoft,
    Color? muted,
    Color? line,
    Color? purpleSoft,
    Color? purpleLight,
  }) {
    return AppPalette(
      bg: bg ?? this.bg,
      surface: surface ?? this.surface,
      panel: panel ?? this.panel,
      ink: ink ?? this.ink,
      inkSoft: inkSoft ?? this.inkSoft,
      muted: muted ?? this.muted,
      line: line ?? this.line,
      purpleSoft: purpleSoft ?? this.purpleSoft,
      purpleLight: purpleLight ?? this.purpleLight,
    );
  }

  @override
  AppPalette lerp(ThemeExtension<AppPalette>? other, double t) {
    if (other is! AppPalette) {
      return this;
    }

    return AppPalette(
      bg: Color.lerp(bg, other.bg, t)!,
      surface: Color.lerp(surface, other.surface, t)!,
      panel: Color.lerp(panel, other.panel, t)!,
      ink: Color.lerp(ink, other.ink, t)!,
      inkSoft: Color.lerp(inkSoft, other.inkSoft, t)!,
      muted: Color.lerp(muted, other.muted, t)!,
      line: Color.lerp(line, other.line, t)!,
      purpleSoft: Color.lerp(purpleSoft, other.purpleSoft, t)!,
      purpleLight: Color.lerp(purpleLight, other.purpleLight, t)!,
    );
  }
}

extension AppPaletteContext on BuildContext {
  AppPalette get palette =>
      Theme.of(this).extension<AppPalette>() ?? AppPalette.light;
}

class AppTheme {
  static ThemeData light() => _build(Brightness.light, AppPalette.light);

  static ThemeData dark() => _build(Brightness.dark, AppPalette.dark);

  static ThemeData _build(Brightness brightness, AppPalette palette) {
    final isDark = brightness == Brightness.dark;
    final scheme = ColorScheme.fromSeed(
      seedColor: AppColors.purple,
      brightness: brightness,
      primary: isDark ? AppColors.purple : AppColors.ink,
      onPrimary: Colors.white,
      secondary: AppColors.purple,
      surface: palette.surface,
      onSurface: palette.ink,
      outline: palette.line,
    );

    final base = ThemeData(
      useMaterial3: true,
      brightness: brightness,
      colorScheme: scheme,
      scaffoldBackgroundColor: palette.bg,
      visualDensity: VisualDensity.standard,
    );

    final textTheme = GoogleFonts.interTextTheme(
      base.textTheme,
    ).apply(bodyColor: palette.ink, displayColor: palette.ink);

    return base.copyWith(
      extensions: [palette],
      textTheme: textTheme,
      actionIconTheme: ActionIconThemeData(
        backButtonIconBuilder: (context) => const Icon(LucideIcons.arrowLeft),
        closeButtonIconBuilder: (context) => const Icon(LucideIcons.x),
        drawerButtonIconBuilder: (context) => const Icon(LucideIcons.menu),
      ),
      dividerTheme: DividerThemeData(
        color: palette.line,
        thickness: 1,
        space: 1,
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: palette.bg,
        foregroundColor: palette.ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleSpacing: 20,
        titleTextStyle: textTheme.titleLarge?.copyWith(
          fontWeight: FontWeight.w800,
          letterSpacing: -0.4,
        ),
      ),
      cardTheme: CardThemeData(
        color: palette.surface,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(18),
          side: BorderSide(color: palette.line),
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: palette.surface,
        elevation: 0,
        height: 68,
        indicatorColor: palette.purpleSoft,
        labelTextStyle: WidgetStatePropertyAll(
          textTheme.labelSmall?.copyWith(
            fontWeight: FontWeight.w600,
            color: palette.inkSoft,
          ),
        ),
        iconTheme: WidgetStateProperty.resolveWith((states) {
          final selected = states.contains(WidgetState.selected);
          return IconThemeData(
            size: 23,
            color: selected ? AppColors.purple : palette.muted,
          );
        }),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: palette.panel,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 16,
          vertical: 15,
        ),
        hintStyle: textTheme.bodyMedium?.copyWith(color: palette.muted),
        labelStyle: textTheme.bodyMedium?.copyWith(color: palette.muted),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: BorderSide.none,
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: BorderSide.none,
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: AppColors.purple, width: 1.4),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: AppColors.red),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: AppColors.red, width: 1.4),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: isDark ? AppColors.purple : AppColors.ink,
          foregroundColor: Colors.white,
          disabledBackgroundColor: palette.line,
          disabledForegroundColor: palette.muted,
          minimumSize: const Size.fromHeight(52),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
          ),
          textStyle: textTheme.titleSmall?.copyWith(
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: palette.ink,
          textStyle: textTheme.labelLarge?.copyWith(
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: palette.ink,
          side: BorderSide(color: palette.line),
          minimumSize: const Size.fromHeight(50),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
          ),
        ),
      ),
      chipTheme: base.chipTheme.copyWith(
        side: BorderSide(color: palette.line),
        backgroundColor: palette.surface,
        selectedColor: palette.purpleSoft,
        labelStyle: textTheme.labelMedium?.copyWith(color: palette.inkSoft),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
      ),
      snackBarTheme: SnackBarThemeData(
        backgroundColor: isDark ? palette.panel : AppColors.ink,
        contentTextStyle: textTheme.bodyMedium?.copyWith(color: Colors.white),
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: palette.surface,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: Colors.transparent,
        surfaceTintColor: Colors.transparent,
      ),
    );
  }
}
