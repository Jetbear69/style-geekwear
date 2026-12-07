/*
===============================================================================
MÓDULO: CONFIGURACIÓN
TABLA: settings
DESCRIPCIÓN:
Almacena la configuración general del sistema, incluyendo datos de la
empresa y parámetros modificables desde el panel administrativo.
===============================================================================
*/

CREATE TABLE settings (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    config_key VARCHAR(100) NOT NULL,
    config_value TEXT NULL,
    description VARCHAR(255) NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uk_settings_config_key UNIQUE (config_key)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;