/*
===============================================================================
MÓDULO: CARRITO DE COMPRAS
TABLA: shopping_carts
DESCRIPCIÓN:
Almacena el carrito de compras activo de cada cliente antes de generar un
pedido.
===============================================================================
*/

CREATE TABLE shopping_carts (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    customer_id BIGINT UNSIGNED NOT NULL,

    status ENUM(
        'ACTIVE',
        'ABANDONED',
        'COMPLETED'
    ) NOT NULL DEFAULT 'ACTIVE',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_cart_customer
        FOREIGN KEY(customer_id)
        REFERENCES customers(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_cart_customer(customer_id),

    INDEX idx_cart_status(status)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/*
===============================================================================
MÓDULO: CARRITO DE COMPRAS
TABLA: shopping_cart_items
DESCRIPCIÓN:
Almacena los productos agregados al carrito de compras por cada cliente,
incluyendo cantidad y precio al momento de la selección.
===============================================================================
*/

CREATE TABLE shopping_cart_items (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    shopping_cart_id BIGINT UNSIGNED NOT NULL,

    product_id BIGINT UNSIGNED NOT NULL,

    size_id BIGINT UNSIGNED NULL,

    quantity INT NOT NULL DEFAULT 1,

    unit_price DECIMAL(10,2) NOT NULL,

    subtotal DECIMAL(10,2) NOT NULL,

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_cart_items_cart
        FOREIGN KEY(shopping_cart_id)
        REFERENCES shopping_carts(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_cart_items_product
        FOREIGN KEY(product_id)
        REFERENCES products(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_cart_items_size
        FOREIGN KEY(size_id)
        REFERENCES sizes(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    INDEX idx_cart_items_cart(shopping_cart_id),

    INDEX idx_cart_items_product(product_id),

    INDEX idx_cart_items_size(size_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;