# Style — Backend & tienda (Laravel)

Backend de **Style Geek Wear**: tienda online, panel administrativo y API para la app móvil.

- Laravel 13 · PHP 8.4 · MySQL 8
- Blade + Tailwind CSS + Alpine.js + Vite
- Mercado Pago (sandbox)
- API con Laravel Sanctum para `style_ops`
- Asistente IA (StyleIA) con Groq / Gemini

## Instalación rápida

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
npm run build
php artisan serve
```

Configura la base de datos en `.env` y revisa el README principal del repositorio para el paso a paso completo, usuarios demo y variables de entorno.

## Rutas principales

| Ruta | Descripción |
| --- | --- |
| `/` | Portada de la tienda |
| `/productos` | Catálogo |
| `/carrito` | Carrito y cupones |
| `/admin` | Panel administrativo |
| `/api/app/*` | API consumida por la app Flutter |

## Tests

```bash
php artisan test
```
