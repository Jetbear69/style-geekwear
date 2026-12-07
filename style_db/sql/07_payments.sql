/*
===============================================================================
MÓDULO: PAGOS
TABLA: payments
DESCRIPCIÓN:
Registra las transacciones de pago asociadas a una venta o servicio.
===============================================================================
*/

CREATE TABLE payments (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    order_id BIGINT UNSIGNED NOT NULL,

    transaction_code VARCHAR(20) NOT NULL UNIQUE,

    payment_method ENUM(
        'YAPE',
        'PLIN',
        'TRANSFER',
        'CARD',
        'CASH'
    ) NOT NULL,

    amount DECIMAL(10,2) NOT NULL,

    payment_status ENUM(
        'APPROVED',
        'REJECTED',
        'REFUNDED'
    ) NOT NULL DEFAULT 'APPROVED',

    paid_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_payments_order
        FOREIGN KEY(order_id)
        REFERENCES orders(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_payments_order(order_id),

    INDEX idx_payments_status(payment_status),

    INDEX idx_payments_method(payment_method)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;