# Style Database

## Proyecto

# Style Suite - ERP para Tienda de Polos Anime

## Versión

1.13

## Estado

En desarrollo activo

## Motor de Base de Datos

MySQL 8

## Framework Backend

Laravel 13 / PHP 8.4

## Arquitectura

Relacional normalizada

## Autor

Equipo Style Geek Wear

## Arquitecto de Software

Proyecto diseñado siguiendo buenas prácticas de arquitectura, normalización de datos y compatibilidad con Laravel.

---

## Objetivo

Diseñar una base de datos robusta, escalable y preparada para soportar un sistema ERP Lite para la Joyería Style, incluyendo:

- Tienda virtual
- Panel administrativo
- Gestión de inventario
- Gestión de pedidos
- Gestión de pagos
- Reportes
- Integración con chatbot IA
- Aplicación móvil para seguimiento de pedidos

## Avances del Proyecto

### Backend (Laravel 13)

- ✅ Dashboard con métricas en tiempo real
- ✅ Sistema de autenticación y roles (Spatie Laravel Permission)
- ✅ Módulo de Usuarios (lista, búsqueda, filtros, exportación)
- ✅ Módulo de Productos y categorías (CRUD completo)
- ✅ Sistema de inventario con alertas y movimientos
- ✅ Gestión de pedidos
- ✅ Módulo de Pagos (Yape, Plin, Transferencia, Efectivo)
- ✅ Módulo de Envíos con tracking
- ✅ Módulo de Configuración (settings)
- ✅ Módulo de Reportes
- ✅ Módulo de Auditoría (audit_logs)
- ✅ Sidebar navigation con Alpine.js (SPA)
- ✅ Diseño SaaS ERP con Tailwind CSS
- ✅ Búsqueda de clientes en modal Nuevo Pedido (API + Alpine.js)
- ✅ Notificaciones en tiempo real

### Base de Datos

- ✅ Schema completo definido en `/sql/`
- ✅ Tablas de seguridad (users, roles, permissions, user_roles, role_permissions)
- ✅ Catálogo completo (products, categories, colors, collections, sizes, product_sizes, product_images)
- ✅ Inventario y movimientos (inventories, inventory_movements)
- ✅ Pedidos, pagos, envíos (orders, order_items, order_status_history, payments, shipments)
- ✅ Clientes (customers, addresses)
- ✅ Carrito de compras (shopping_carts, shopping_cart_items)
- ✅ Configuración (settings)
- ✅ Auditoría (audit_logs)

## Estructura de Archivos

```
style_db/
├── sql/                    # Scripts SQL ordenados por módulo
│   ├── 00_database_config.sql   # Configuración BD
│   ├── 01_security.sql          # Usuarios, roles, permisos
│   ├── 02_customers.sql         # Clientes y direcciones
│   ├── 03_catalog.sql           # Catálogo (categorías, colecciones, colores, productos)
│   ├── 04_inventory.sql         # Inventario y movimientos
│   ├── 05_cart.sql              # Carrito de compras
│   ├── 06_orders.sql            # Pedidos
│   ├── 07_payments.sql          # Pagos
│   ├── 08_shipments.sql         # Envíos
│   ├── 09_settings.sql          # Configuración
│   ├── 11_audit_logs.sql        # Auditoría
│   └── 13_seeders.sql           # Datos iniciales (v1.13)
├── docs/                   # Documentación técnica
│   ├── README.md
│   ├── DiccionarioDatos.md
│   ├── Arquitectura.md
│   └── Cambios.md
└── Style_v1.0.sql          # Script completo consolidado
```
