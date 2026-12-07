# Style Ops — App móvil de gestión (Flutter)

Aplicación móvil para administrar **Style Geek Wear** desde el celular.

- Flutter 3 · Riverpod · Dio
- Login con token (Laravel Sanctum)
- Dashboard de ventas, pedidos, envíos y stock
- **StyleIA**: asistente de negocio con IA sobre datos reales
- Notificaciones push con Firebase Cloud Messaging
- UI adaptada a teclado en pantalla y modo claro/oscuro

## Ejecutar

```bash
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000
```

## Compilar APK

```bash
flutter build apk --release --dart-define=API_BASE_URL=https://tu-dominio.com
```

## Firebase

El proyecto **no incluye** `android/app/google-services.json`. Crea tu propio proyecto en Firebase, agrega la app Android con el package `com.stylegeekwear.style_ops` y coloca el archivo en `android/app/`.

El backend necesita el service account de Firebase en `style/storage/app/firebase-service-account.json` (tampoco se versiona).

## Estructura

```
lib/
├── src/
│   ├── core/         # red, tema, widgets y utilidades
│   └── features/     # auth, shell, assistant, pedidos, stock...
└── main.dart
```
