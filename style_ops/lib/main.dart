import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'src/app.dart';
import 'src/core/notifications/push_notifications.dart';
import 'src/core/preferences/app_preferences.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('es');

  final preferences = await SharedPreferences.getInstance();
  final notificationsEnabled =
      preferences.getBool(AppPreferences.notificationsPreferenceKey) ?? true;

  try {
    await PushNotifications.initialize(enabled: notificationsEnabled);
  } catch (error) {
    debugPrint('No se pudo inicializar Firebase: $error');
  }

  runApp(const ProviderScope(child: StyleOpsApp()));
}
