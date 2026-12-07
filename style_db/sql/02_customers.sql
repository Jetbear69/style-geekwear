/*
===============================================================================
MÓDULO: CLIENTES
TABLA: customers
DESCRIPCIÓN:
Almacena la información de los clientes registrados en la tienda virtual.
===============================================================================
*/

CREATE TABLE customers (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    first_name VARCHAR(100) NOT NULL COMMENT 'Nombre del cliente',

    last_name VARCHAR(100) NOT NULL COMMENT 'Apellidos del cliente',

    dni VARCHAR(8) NULL UNIQUE COMMENT 'Documento de identidad',

    email VARCHAR(150) NOT NULL COMMENT 'Correo electrónico',

    password VARCHAR(255) NOT NULL COMMENT 'Contraseña cifrada',

    phone VARCHAR(20) NULL COMMENT 'Número de teléfono',

    profile_photo VARCHAR(255) NULL COMMENT 'Foto de perfil',

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE'
        COMMENT 'Estado del cliente',

    email_verified_at TIMESTAMP NULL
        COMMENT 'Fecha de verificación del correo',

    remember_token VARCHAR(100) NULL,

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT uk_customers_email UNIQUE (email),

    INDEX idx_customers_status (status)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

/*
===============================================================================
MÓDULO: CLIENTES
TABLA: addresses
DESCRIPCIÓN:
Almacena las direcciones registradas por los clientes.
===============================================================================
*/

CREATE TABLE addresses (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    customer_id BIGINT UNSIGNED NOT NULL,

    alias VARCHAR(50) NOT NULL
        COMMENT 'Casa, Trabajo, etc.',

    recipient_name VARCHAR(150) NOT NULL,

    phone VARCHAR(20) NOT NULL,

    district VARCHAR(100) NOT NULL,

    address_line VARCHAR(255) NOT NULL,

    reference VARCHAR(255) NULL,

    is_default BOOLEAN NOT NULL DEFAULT FALSE,

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT fk_addresses_customer
        FOREIGN KEY (customer_id)
        REFERENCES customers(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_addresses_customer(customer_id)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;