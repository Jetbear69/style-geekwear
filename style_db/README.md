# Style Database

Repositorio de **esquema, datos iniciales y documentación** de la base de datos del proyecto Style Suite.

> Este repositorio **no contiene datos reales de clientes** ni respaldos de producción. Los respaldos (`backups/`) están excluidos por `.gitignore`.

## Requisitos

- MySQL 8.x
- Cliente `mysql` en el PATH (o MySQL Workbench)

## Estructura

```
style_db/
├── sql/                      # Scripts ordenados por módulo
│   ├── 00_database_config.sql
│   ├── 01_security.sql
│   ├── 02_customers.sql
│   ├── 03_catalog.sql
│   ├── 04_inventory.sql
│   ├── 05_cart.sql
│   ├── 06_orders.sql
│   ├── 07_payments.sql
│   ├── 08_shipments.sql
│   ├── 09_settings.sql
│   ├── 10_services.sql
│   ├── 11_audit_logs.sql
│   ├── 12_notifications.sql
│   ├── 13_seeders.sql
│   └── Style_v1.0.sql      # Archivo maestro (ejecuta todo en orden)
├── docs/                     # Arquitectura, diccionario y cambios
└── backups/                  # Local, no versionado
```

## Instalación

Opción 1 — archivo maestro:

```bash
mysql -u root -p < sql/Style_v1.0.sql
```

Opción 2 — archivo por archivo (en orden numérico):

```bash
mysql -u root -p < sql/00_database_config.sql
mysql -u root -p style_db < sql/01_security.sql
# ... repetir hasta 13_seeders.sql
```

> `Style_v1.0.sql` usa `SOURCE`, por lo que debe ejecutarse desde el cliente `mysql`
> ubicado en la carpeta `sql/`, o ejecutarse abriendo el cliente interactivo.

## Estados del flujo de pedidos y envíos

```
PREPARING → PACKED → SHIPPING → READY_FOR_PICKUP → DELIVERED
```

- `READY_FOR_PICKUP` (“Listo para recojo”) aplica **solo a envíos COURIER**.
- `shipments.ready_for_pickup_at` guarda la fecha real en que el pedido quedó disponible.
- En COURIER no se puede pasar a `DELIVERED` sin haber pasado antes por `READY_FOR_PICKUP`.
- EXPRESS mantiene el flujo `SHIPPING → DELIVERED`.

## Buenas prácticas del repositorio

- El esquema debe mantenerse sincronizado con las migraciones de Laravel (fuente de verdad).
- No versionar respaldos, credenciales, `.env` ni volcados con datos personales.
- Los datos de ejemplo deben ser ficticios.
- Versionar cambios relevantes con etiquetas (`v1.0`, `v1.1`, …).

