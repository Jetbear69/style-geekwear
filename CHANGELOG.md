# 📓 Changelog

Todos los cambios importantes de este proyecto se documentan en este archivo.

El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y el proyecto usa [Versionado Semántico](https://semver.org/lang/es/).

## [1.0.0] — 2026-12-06

### ✨ Añadido

- Tienda online responsive con catálogo, filtros, búsqueda y ficha de producto.
- Carrito persistente con cupones y validación de vigencia.
- Checkout con envío, cupón y pago vía Mercado Pago en modo sandbox.
- Panel administrativo tipo ERP: dashboard, pedidos, pagos, envíos, inventario y clientes.
- API con Laravel Sanctum para la app móvil.
- App Flutter **Style Ops** con asistente de negocio **StyleIA**.
- Notificaciones push con Firebase Cloud Messaging.
- Correos transaccionales por SMTP y formulario de contacto.
- Esquema SQL completo, seeders con datos demo y documentación de la base de datos.
- README bilingüe, capturas, licencia MIT y guías de contribución y seguridad.
- CI con GitHub Actions para validación de sintaxis PHP.

### 🔐 Seguridad

- Datos de producción reemplazados por placeholders (correos, teléfonos, RUC, cuentas bancarias).
- Exclusión de `.env`, credenciales de Firebase, `vendor/`, `node_modules/`, builds y respaldos.
- Historial de Git reiniciado para no publicar credenciales antiguas.

[1.0.0]: https://github.com/Jetbear69/style-geekwear/releases/tag/v1.0.0
