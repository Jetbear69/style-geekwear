/*
===============================================================================
MÓDULO: INVENTARIO
TABLA: inventories
DESCRIPCIÓN:
Almacena el stock actual, mínimo y máximo de cada producto disponible
para la venta.
===============================================================================
*/

CREATE TABLE inventories (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    product_id BIGINT UNSIGNED NOT NULL,

    current_stock INT NOT NULL DEFAULT 0,

    minimum_stock INT NOT NULL DEFAULT 5,

    maximum_stock INT NULL,

    availability ENUM('EN STOCK','STOCK BAJO','AGOTADO')
        NOT NULL DEFAULT 'EN STOCK',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_inventory_product
        FOREIGN KEY(product_id)
        REFERENCES products(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uk_inventory_product UNIQUE(product_id)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;

/*
===============================================================================
MÓDULO: INVENTARIO
TABLA: inventory_movements
DESCRIPCIÓN:
Registra todas las entradas, salidas y ajustes de inventario realizados
sobre los productos.
===============================================================================
*/

CREATE TABLE inventory_movements (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    inventory_id BIGINT UNSIGNED NOT NULL,

    size_id BIGINT UNSIGNED NULL,

    user_id BIGINT UNSIGNED NOT NULL,

    movement_type ENUM(

        'PURCHASE',

        'SALE',

        'ADJUSTMENT',

        'RETURN',

        'DAMAGED',
        
        'MANUFACTURE'

    ) NOT NULL,

    motivo VARCHAR(100) NULL,

    quantity INT NOT NULL,

    previous_stock INT NOT NULL,

    current_stock INT NOT NULL,

    observation VARCHAR(255) NULL,

    reference_type VARCHAR(50) NULL,

    reference_id BIGINT UNSIGNED NULL,

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_inventory_movements_inventory
        FOREIGN KEY(inventory_id)
        REFERENCES inventories(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_inventory_movements_size
        FOREIGN KEY(size_id)
        REFERENCES sizes(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_inventory_movements_user
        FOREIGN KEY(user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT,

    INDEX idx_inventory_movements_inventory(inventory_id),

    INDEX idx_inventory_movements_size(size_id),

    INDEX idx_inventory_movements_user(user_id),

    INDEX idx_inventory_movements_type(movement_type)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;