import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

const adminNotificationsTopic = 'administradores';

/// Canal de Android donde se publican las alertas de la tienda.
/// Debe coincidir con el `default_notification_channel_id` del manifest.
const alertsChannelId = 'style_ops_alerts';
const alertsChannelName = 'Alertas de Style Ops';
const alertsChannelDescription =
    'Avisos de stock bajo, producto agotado, pagos y pedidos.';

@pragma('vm:entry-point')
Future<void> handleBackgroundMessage(RemoteMessage message) async {
  if (kIsWeb) {
    return;
  }
  await Firebase.initializeApp();
}

class PushNotifications {
  PushNotifications._();

  static final FlutterLocalNotificationsPlugin _local =
      FlutterLocalNotificationsPlugin();

  static bool _localReady = false;
  static bool _foregroundListening = false;

  static Future<void> initialize({bool enabled = true}) async {
    if (kIsWeb) {
      return;
    }

    FirebaseMessaging.onBackgroundMessage(handleBackgroundMessage);
    await Firebase.initializeApp();
    await _initLocalNotifications();
    _listenForeground();

    await setEnabled(enabled);
  }

  /// Prepara el plugin local y crea el canal de Android.
  ///
  /// El canal se crea siempre (aunque el usuario desactive las alertas) para
  /// que las notificaciones que llegan en segundo plano tengan un destino
  /// válido y no se pierdan.
  static Future<void> _initLocalNotifications() async {
    if (_localReady) {
      return;
    }

    const settings = InitializationSettings(
      android: AndroidInitializationSettings('@drawable/ic_stat_style'),
    );

    await _local.initialize(settings: settings);

    final android = _local
        .resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin
        >();

    await android?.createNotificationChannel(
      const AndroidNotificationChannel(
        alertsChannelId,
        alertsChannelName,
        description: alertsChannelDescription,
        importance: Importance.max,
        playSound: true,
      ),
    );

    _localReady = true;
  }

  /// Android no muestra las notificaciones que llegan con la app abierta:
  /// las entrega a la aplicación. Este listener las publica manualmente.
  static void _listenForeground() {
    if (_foregroundListening) {
      return;
    }

    FirebaseMessaging.onMessage.listen((message) async {
      final notification = message.notification;

      if (notification == null) {
        debugPrint(
          'StyleOps push: mensaje de datos en primer plano sin título/cuerpo.',
        );
        return;
      }

      await _show(
        notification.title,
        notification.body,
        message.data,
      );
    });

    _foregroundListening = true;
  }

  static Future<void> _show(
    String? title,
    String? body,
    Map<String, dynamic> data,
  ) async {
    final text = body ?? '';

    await _local.show(
      id: DateTime.now().millisecondsSinceEpoch.remainder(100000),
      title: (title == null || title.trim().isEmpty) ? 'Style Ops' : title,
      body: text,
      notificationDetails: NotificationDetails(
        android: AndroidNotificationDetails(
          alertsChannelId,
          alertsChannelName,
          channelDescription: alertsChannelDescription,
          importance: Importance.max,
          priority: Priority.high,
          icon: '@drawable/ic_stat_style',
          styleInformation: BigTextStyleInformation(text),
        ),
      ),
      payload: data['type'] as String?,
    );
  }

  static Future<void> setEnabled(bool enabled) async {
    if (kIsWeb) {
      return;
    }

    final messaging = FirebaseMessaging.instance;

    if (!enabled) {
      await messaging.unsubscribeFromTopic(adminNotificationsTopic);
      debugPrint('StyleOps push: desuscrito de $adminNotificationsTopic.');

      return;
    }

    final settings = await messaging.requestPermission(
      alert: true,
      badge: true,
      sound: true,
    );

    debugPrint(
      'StyleOps push: permiso de notificaciones = '
      '${settings.authorizationStatus.name}.',
    );

    await messaging.subscribeToTopic(adminNotificationsTopic);

    // `register()` reemplaza al obsoleto `getToken()`: garantiza que el
    // dispositivo quedó registrado en Firebase Cloud Messaging.
    await messaging.register();

    debugPrint(
      'StyleOps push: suscrito a $adminNotificationsTopic y registrado en FCM.',
    );
  }
}
