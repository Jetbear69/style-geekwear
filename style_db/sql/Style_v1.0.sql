/*
===============================================================================
Style Suite
VERSIÓN: 1.0
ARCHIVO MAESTRO DE INSTALACIÓN
Motor: MySQL 8
Framework: Laravel 12
Autor: Equipo Style Geek Wear
===============================================================================
*/

SOURCE 00_database_config.sql;

SOURCE 01_security.sql;
SOURCE 02_customers.sql;
SOURCE 03_catalog.sql;
SOURCE 04_inventory.sql;
SOURCE 05_cart.sql;
SOURCE 06_orders.sql;
SOURCE 07_payments.sql;
SOURCE 08_shipments.sql;
SOURCE 09_settings.sql;
SOURCE 10_services.sql;
SOURCE 11_audit_logs.sql;
SOURCE 12_notifications.sql;

SET FOREIGN_KEY_CHECKS = 1;

SOURCE 13_seeders.sql;

SELECT 'Style Suite V1.0 instalada correctamente.' AS Resultado;

/*
===============================================================================
INSTALACIÓN FINALIZADA
Style Suite V1.0
===============================================================================
*/