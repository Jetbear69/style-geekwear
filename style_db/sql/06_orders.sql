/*
===============================================================================
MÓDULO: PEDIDOS
TABLA: orders
DESCRIPCIÓN:
Almacena la información general de cada venta registrada en el sistema.
La orden puede provenir de la web o de la tienda física.
===============================================================================
*/

CREATE TABLE orders (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    customer_id BIGINT UNSIGNED NOT NULL,

    address_id BIGINT UNSIGNED NULL,

    order_number VARCHAR(30) NOT NULL,

    subtotal DECIMAL(10,2) NOT NULL,

    shipping_cost DECIMAL(10,2) NOT NULL DEFAULT 0,

    shipping_type ENUM(
        'COURIER',
        'EXPRESS'
    ) NOT NULL DEFAULT 'EXPRESS',

    total DECIMAL(10,2) NOT NULL,

    payment_status ENUM(
        'PAID',
        'REFUNDED'
    ) NOT NULL DEFAULT 'PAID',

    status ENUM(
        'PREPARING',
        'PACKED',
        'SHIPPING',
        'READY_FOR_PICKUP',
        'DELIVERED',
        'CANCEL'
    ) NOT NULL DEFAULT 'PREPARING',

    origin ENUM(
        'STORE',
        'WEB'
    ) NOT NULL DEFAULT 'STORE',

    type ENUM(
        'Venta',
        'Servicio'
    ) NOT NULL DEFAULT 'Venta'
        COMMENT 'Tipo de pedido: Venta o Servicio',

    payment_method VARCHAR(50) NULL
        COMMENT 'Método de pago (denormalizado desde payments)',

    notes TEXT NULL,

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uk_orders_number
        UNIQUE(order_number),

    CONSTRAINT fk_orders_customer
        FOREIGN KEY(customer_id)
        REFERENCES customers(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_orders_address
        FOREIGN KEY(address_id)
        REFERENCES addresses(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_orders_customer(customer_id),
    INDEX idx_orders_status(status),
    INDEX idx_orders_payment_status(payment_status),
    INDEX idx_orders_origin(origin)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/*
===============================================================================
MÓDULO: PEDIDOS
TABLA: order_items
DESCRIPCIÓN:
Registra el detalle de productos pertenecientes a cada pedido.
===============================================================================
*/

CREATE TABLE order_items (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    order_id BIGINT UNSIGNED NOT NULL,

    product_id BIGINT UNSIGNED NOT NULL,

    size_id BIGINT UNSIGNED NULL,

    quantity INT NOT NULL,

    unit_price DECIMAL(10,2) NOT NULL,

    subtotal DECIMAL(10,2) NOT NULL,

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_order_items_order
        FOREIGN KEY(order_id)
        REFERENCES orders(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_order_items_product
        FOREIGN KEY(product_id)
        REFERENCES products(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_order_items_size
        FOREIGN KEY(size_id)
        REFERENCES sizes(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    
    INDEX idx_order_items_order(order_id),

    INDEX idx_order_items_product(product_id),

    INDEX idx_order_items_size(size_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

