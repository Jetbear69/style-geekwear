/*
===============================================================================
MÓDULO: ENVÍOS
TABLA: shipments
DESCRIPCIÓN:
Almacena la información logística de envío y entrega de los pedidos.
===============================================================================
*/

CREATE TABLE shipments (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    order_id BIGINT UNSIGNED NOT NULL,

    tracking_code VARCHAR(100) NOT NULL,

    carrier_tracking VARCHAR(100) NULL
        COMMENT 'Código de seguimiento del courier (solo COURIER)',

    courier_name VARCHAR(120) NULL
        COMMENT 'Nombre de la agencia o courier (solo COURIER)',

    delivery_person VARCHAR(120) NULL,

    vehicle VARCHAR(50) NULL,

    shipped_at TIMESTAMP NULL
        COMMENT 'Fecha de envío (programable)',

    delivered_at TIMESTAMP NULL,

    ready_for_pickup_at TIMESTAMP NULL
        COMMENT 'Fecha real en que el pedido quedó listo para recojo (solo COURIER)',

    estimated_delivery DATE NULL
        COMMENT 'Entrega estimada',

    notes TEXT NULL
        COMMENT 'Observaciones del envío',

    shipment_status ENUM(

        'PREPARING',

        'PACKED',

        'SHIPPING',

        'READY_FOR_PICKUP',

        'DELIVERED',

        'CANCEL'

    ) NOT NULL DEFAULT 'PREPARING',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_shipments_order
        FOREIGN KEY(order_id)
        REFERENCES orders(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uk_tracking UNIQUE(tracking_code),

    CONSTRAINT uk_shipment_order UNIQUE(order_id),

    INDEX idx_shipment_status(shipment_status)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;