# 🛍️ Style Geek Wear

### E-commerce de ropa geek/anime + backoffice ERP + app móvil de gestión con IA

<p align="center">
  <img src="style/public/images/logo.png" alt="Style Geek Wear" width="220">
</p>

<p align="center">
  <a href="https://stylegeekwear.com"><strong>🌐 Demo en vivo</strong></a> ·
  <a href="#-instalación">Instalación</a> ·
  <a href="#-app-flutter-styleia">App móvil</a> ·
  <a href="#-capturas">Capturas</a>
</p>

<p align="center">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white">
  <img alt="MySQL" src="https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white">
  <img alt="Tailwind" src="https://img.shields.io/badge/Tailwind_CSS-38B2AC?logo=tailwindcss&logoColor=white">
  <img alt="Flutter" src="https://img.shields.io/badge/Flutter-3-02569B?logo=flutter&logoColor=white">
</p>

<p align="center">
  <a href="https://github.com/Jetbear69/style-geekwear/actions/workflows/ci.yml"><img alt="CI" src="https://github.com/Jetbear69/style-geekwear/actions/workflows/ci.yml/badge.svg"></a>
  <a href="https://github.com/Jetbear69/style-geekwear/releases"><img alt="Release" src="https://img.shields.io/github/v/release/Jetbear69/style-geekwear?color=7c3aed"></a>
  <a href="https://github.com/Jetbear69/style-geekwear/stargazers"><img alt="Stars" src="https://img.shields.io/github/stars/Jetbear69/style-geekwear?color=yellow"></a>
  <a href="https://github.com/Jetbear69/style-geekwear/issues"><img alt="Issues" src="https://img.shields.io/github/issues/Jetbear69/style-geekwear"></a>
  <img alt="Licencia" src="https://img.shields.io/badge/Licencia-MIT-22c55e">
</p>

---

**Style Geek Wear** es una plataforma completa para una tienda de polos y ropa de cultura geek/anime. Incluye una tienda online responsive, un panel administrativo tipo ERP y una aplicación móvil (Flutter) con un asistente de negocio con IA llamado **StyleIA**.

Este repositorio funciona como **plantilla educativa y base para proyectos reales**: código limpio, separación por módulos, documentación en español y un despliegue pensado para hosting compartido.

> 🎓 Proyecto desarrollado como trabajo final de sustentación y publicado como referencia para la comunidad.

---

## ✨ Características principales

### 🛒 Tienda online (Laravel + Blade)
- Catálogo con categorías, colecciones, colores y tallas.
- Búsqueda, filtros colapsables y grillas adaptadas a celular y tablet.
- Ficha de producto con galería, zoom, selector de talla y stock en tiempo real.
- Carrito persistente por sesión y por cliente autenticado.
- **Cupones de descuento con vigencia configurable** (`STYLE10` → 10%).
- Checkout con envío, cupón y pago mediante **Mercado Pago (modo sandbox)**.
- Cuenta de cliente: pedidos, favoritos, direcciones y configuración.
- Formulario de contacto y recuperación de contraseña con correo real (SMTP).
- Diseño responsive con menú móvil, tipografías fluidas y barra de compra flotante.

### 📊 Backoffice / ERP
- Dashboard con ventas del día, semana y mes, ticket promedio y gráficos.
- Gestión de pedidos, pagos, envíos y estados.
- Catálogo, inventario, movimientos y alertas de stock bajo.
- Clientes, reportes y configuración de la tienda.
- Auditoría de acciones y notificaciones.

### 📱 App Flutter — Style Ops
- Panel móvil para el administrador: ventas, pedidos, envíos y stock.
- **StyleIA**: asistente con IA que responde usando datos reales del negocio.
- Notificaciones push con Firebase Cloud Messaging.
- Autenticación con token (Laravel Sanctum).
- Tema claro/oscuro y UI optimizada para uso con teclado en pantalla.

---

## 🖼️ Capturas

| Portada | Catálogo |
| :---: | :---: |
| ![Portada](docs/screenshots/home.jpeg) | ![Catálogo](docs/screenshots/catalogo.jpeg) |

| Detalle de producto |
| :---: |
| ![Producto](docs/screenshots/producto.jpeg) |

> 💡 Para el README de tu propio fork, reemplaza estas imágenes en `docs/screenshots/`.

---

## 🏗️ Arquitectura

```
style-geekwear/
├── style/        # Backend + tienda + panel admin (Laravel 13 / PHP 8.4)
├── style_ops/    # App móvil de gestión (Flutter 3)
├── style_db/     # Esquema SQL, datos iniciales y documentación de la BD
├── docs/         # Capturas y documentación adicional
└── README.md
```

**Flujo general**

```
Cliente  ──► Tienda (Blade) ──► Laravel ──► MySQL
Admin    ──► Panel web      ──► Laravel ──► MySQL
Admin    ──► App Flutter    ──► API Sanctum ──► MySQL
Admin    ──► StyleIA        ──► Laravel ──► Groq / Gemini
```

### Stack

| Capa | Tecnología |
| --- | --- |
| Backend | Laravel 13, PHP 8.4 |
| Vistas | Blade, Tailwind CSS, Alpine.js |
| Assets | Vite |
| Base de datos | MySQL 8 |
| Pagos | Mercado Pago SDK (sandbox) |
| Correo | SMTP / Resend |
| IA | Groq / Google Gemini |
| Push | Firebase Cloud Messaging |
| App móvil | Flutter 3, Riverpod, Dio, Secure Storage |

---

## 🚀 Instalación

### Requisitos
- PHP 8.3+ con las extensiones habituales de Laravel
- Composer 2
- Node.js 20+ y npm
- MySQL 8
- Flutter 3 (solo para la app móvil)

### 1. Clonar el repositorio

```bash
git clone https://github.com/TU-USUARIO/style-geekwear.git
cd style-geekwear/style
```

### 2. Backend Laravel

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Configura tu base de datos en `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=style_db
DB_USERNAME=root
DB_PASSWORD=
```

Crea la base de datos e importa el esquema:

```bash
mysql -u root -p -e "CREATE DATABASE style_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# Opción A: migraciones de Laravel
php artisan migrate
# Opción B: scripts SQL del repositorio
cat ../style_db/sql/*.sql | mysql -u root -p style_db
```

Genera enlaces y assets:

```bash
php artisan storage:link
npm run build
php artisan serve
```

La tienda queda en `http://localhost:8000` y el panel admin en `/admin`.

### 👤 Usuarios demo (script `13_seeders.sql`)

| Rol | Correo | Contraseña |
| --- | --- | --- |
| Admin | `admin@demo.local` | `Demo1234!` |
| Gerencia | `gerencia@demo.local` | `Demo1234!` |
| Ventas | `ventas@demo.local` | `Demo1234!` |
| Inventario | `inventario@demo.local` | `Demo1234!` |

> ⚠️ Cambia estas credenciales antes de usar el proyecto en producción.

### 3. Imágenes de productos

Los archivos subidos por el administrador viven en `style/storage/app/public` y **no se versionan**. Después de clonar:

```bash
php artisan storage:link
# Copia tus imágenes en storage/app/public/products-photos
```

---

## 🔐 Variables de entorno destacadas

| Variable | Descripción |
| --- | --- |
| `APP_URL` | URL pública del proyecto |
| `DB_*` | Conexión MySQL |
| `MAIL_*` | Servidor SMTP para correos reales |
| `CONTACT_MAIL_TO` | Buzón que recibe el formulario de contacto |
| `MERCADOPAGO_ACCESS_TOKEN` | Token de Mercado Pago |
| `MERCADOPAGO_PUBLIC_KEY` | Llave pública de Mercado Pago |
| `MERCADOPAGO_MODE` | `sandbox` o `production` |
| `GROQ_API_KEY` / `GEMINI_API_KEY` | Proveedores de IA para StyleIA |
| `FIREBASE_CREDENTIALS` | Ruta al service account de Firebase (solo servidor) |

**Nunca subas** tu `.env`, `firebase-service-account.json`, `google-services.json` ni llaves privadas. Ya están cubiertos por `.gitignore`.

---

## 📱 App Flutter (Style Ops)

```bash
cd style_ops
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000
```

Para compilar el APK apuntando a tu backend:

```bash
flutter build apk --release --dart-define=API_BASE_URL=https://tu-dominio.com
```

- La app consume la API en `/api/app/*` con tokens de Sanctum.
- Para notificaciones push necesitas tu propio `android/app/google-services.json` (no incluido).
- El asistente **StyleIA** requiere `GROQ_API_KEY` o `GEMINI_API_KEY` en el backend.

---

## ☁️ Despliegue (resumen)

El proyecto está pensado para funcionar en hosting compartido con SSH (probado en Hostinger Premium):

1. Subir `style/` a la carpeta de la aplicación y apuntar el dominio a `public/`.
2. Configurar `.env` de producción (base de datos, correo, Mercado Pago, IA).
3. Ejecutar:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan storage:link
   npm ci && npm run build
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. Configurar el cron del scheduler:
   ```cron
   * * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
   ```
5. (Opcional) Compilar el APK de la app y distribuirlo internamente.

> 📌 La carpeta `deploy/` con datos reales del servidor **no se publica** en este repositorio.

---

## 🧪 Tests

```bash
cd style
php artisan test
```

El proyecto incluye pruebas de carrito, cupones, checkout, sesiones y flujo de pagos.

---

## 🗺️ Roadmap

- [ ] Panel de reportes exportables (PDF/Excel).
- [ ] Multi-tienda / multi-moneda.
- [ ] Integración con más pasarelas de pago.
- [ ] Notificaciones push segmentadas desde el panel.
- [ ] App móvil para clientes finales.
- [ ] Docker Compose para levantar todo en un comando.

Las contribuciones son bienvenidas: abre un issue o un pull request.

---

## 🤝 Contribuir

1. Haz un fork del proyecto.
2. Crea una rama: `git checkout -b feature/mi-mejora`.
3. Realiza tus cambios y ejecuta los tests.
4. Abre un Pull Request describiendo el cambio.

Lee [`CONTRIBUTING.md`](CONTRIBUTING.md) para el entorno, convenciones de commits y checklist del PR.

Al participar aceptas el [`CODE_OF_CONDUCT.md`](CODE_OF_CONDUCT.md).

### 📚 Documentación del repositorio

| Documento | Contenido |
| --- | --- |
| [`CONTRIBUTING.md`](CONTRIBUTING.md) | Cómo preparar el entorno y enviar cambios |
| [`CODE_OF_CONDUCT.md`](CODE_OF_CONDUCT.md) | Normas de convivencia de la comunidad |
| [`SECURITY.md`](SECURITY.md) | Cómo reportar vulnerabilidades |
| [`CHANGELOG.md`](CHANGELOG.md) | Historial de versiones |
| [`style_db/docs`](style_db/docs) | Documentación de la base de datos |
| [`LICENSE`](LICENSE) | Licencia MIT |

---

## 📄 Licencia

Distribuido bajo la licencia **MIT**. Consulta [`LICENSE`](LICENSE) para más detalles.

Las marcas, personajes e ilustraciones de anime pertenecen a sus respectivos autores y se usan únicamente con fines demostrativos/educativos.

---

## 👤 Autor

**Style Geek Wear** — Proyecto de e-commerce, ERP y app móvil con IA.

Si este proyecto te sirvió como plantilla o inspiración, ¡déjale una ⭐ al repositorio!

---

<details>
<summary><strong>🇬🇧 English summary</strong></summary>

**Style Geek Wear** is a full-stack anime/geek clothing store built with Laravel 13, Tailwind CSS and MySQL, plus a Flutter admin app with an AI business assistant (StyleIA). It includes a responsive storefront, coupons with expiry, Mercado Pago sandbox checkout, an ERP-style admin panel, inventory management, Firebase push notifications and AI-powered insights. Clone it, configure `.env`, import `style_db/sql`, and follow the setup steps above. Licensed under MIT.

</details>
