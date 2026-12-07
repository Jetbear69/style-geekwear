import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AppPreferences {
  static const notificationsPreferenceKey = 'style_ops_notifications_enabled';

  const AppPreferences({
    this.notificationsEnabled = true,
    this.notifyOrders = true,
    this.notifyPayments = true,
    this.notifyStock = true,
    this.textScale = 1,
    this.themeMode = ThemeMode.light,
  });

  final bool notificationsEnabled;
  final bool notifyOrders;
  final bool notifyPayments;
  final bool notifyStock;
  final double textScale;
  final ThemeMode themeMode;

  AppPreferences copyWith({
    bool? notificationsEnabled,
    bool? notifyOrders,
    bool? notifyPayments,
    bool? notifyStock,
    double? textScale,
    ThemeMode? themeMode,
  }) {
    return AppPreferences(
      notificationsEnabled: notificationsEnabled ?? this.notificationsEnabled,
      notifyOrders: notifyOrders ?? this.notifyOrders,
      notifyPayments: notifyPayments ?? this.notifyPayments,
      notifyStock: notifyStock ?? this.notifyStock,
      textScale: textScale ?? this.textScale,
      themeMode: themeMode ?? this.themeMode,
    );
  }
}

final preferencesProvider =
    AsyncNotifierProvider<PreferencesController, AppPreferences>(
      PreferencesController.new,
    );

class PreferencesController extends AsyncNotifier<AppPreferences> {
  static const _notificationsKey = AppPreferences.notificationsPreferenceKey;
  static const _notifyOrdersKey = 'style_ops_notify_orders';
  static const _notifyPaymentsKey = 'style_ops_notify_payments';
  static const _notifyStockKey = 'style_ops_notify_stock';
  static const _textScaleKey = 'style_ops_text_scale';
  static const _themeModeKey = 'style_ops_theme_mode';

  @override
  Future<AppPreferences> build() async {
    final prefs = await SharedPreferences.getInstance();
    return AppPreferences(
      notificationsEnabled: prefs.getBool(_notificationsKey) ?? true,
      notifyOrders: prefs.getBool(_notifyOrdersKey) ?? true,
      notifyPayments: prefs.getBool(_notifyPaymentsKey) ?? true,
      notifyStock: prefs.getBool(_notifyStockKey) ?? true,
      textScale: prefs.getDouble(_textScaleKey) ?? 1,
      themeMode: _themeModeFromString(prefs.getString(_themeModeKey)),
    );
  }

  Future<void> setNotifications(bool value) async {
    final current = state.valueOrNull ?? const AppPreferences();
    state = AsyncData(current.copyWith(notificationsEnabled: value));
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_notificationsKey, value);
  }

  Future<void> setNotifyOrders(bool value) async {
    final current = state.valueOrNull ?? const AppPreferences();
    state = AsyncData(current.copyWith(notifyOrders: value));
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_notifyOrdersKey, value);
  }

  Future<void> setNotifyPayments(bool value) async {
    final current = state.valueOrNull ?? const AppPreferences();
    state = AsyncData(current.copyWith(notifyPayments: value));
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_notifyPaymentsKey, value);
  }

  Future<void> setNotifyStock(bool value) async {
    final current = state.valueOrNull ?? const AppPreferences();
    state = AsyncData(current.copyWith(notifyStock: value));
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_notifyStockKey, value);
  }

  Future<void> setThemeMode(ThemeMode value) async {
    final current = state.valueOrNull ?? const AppPreferences();
    state = AsyncData(current.copyWith(themeMode: value));
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_themeModeKey, value.name);
  }

  Future<void> setTextScale(double value) async {
    final current = state.valueOrNull ?? const AppPreferences();
    state = AsyncData(current.copyWith(textScale: value));
    final prefs = await SharedPreferences.getInstance();
    await prefs.setDouble(_textScaleKey, value);
  }
}

ThemeMode _themeModeFromString(String? value) {
  return switch (value) {
    'dark' => ThemeMode.dark,
    'system' => ThemeMode.system,
    _ => ThemeMode.light,
  };
}
