/*
===============================================================================
MÓDULO: NOTIFICACIONES
TABLA: notifications
===============================================================================
Almacena las alertas generadas por el sistema.
Cada notificación representa un evento o condición detectada
(stock bajo, producto agotado, etc.).
===============================================================================
*/

CREATE TABLE notifications (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    type VARCHAR(30) NOT NULL
        COMMENT 'Tipo de notificación: LOW_STOCK, OUT_OF_STOCK',

    title VARCHAR(100) NOT NULL
        COMMENT 'Título breve de la notificación',

    message VARCHAR(255) NOT NULL
        COMMENT 'Mensaje descriptivo de la notificación',

    data JSON NULL
        COMMENT 'Datos adicionales: product_id, affected_sizes, etc.',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_notifications_type (type),
    INDEX idx_notifications_created (created_at)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


/*
===============================================================================
MÓDULO: NOTIFICACIONES
TABLA: notification_user
===============================================================================
Pivote que determina qué usuarios reciben cada notificación
y controla individualmente el estado de lectura y resolución.

- read_at:    cuándo el usuario abrió/hizo click en la notificación
- resolved_at: cuándo la condición se resolvió (stock restaurado, producto inactivo)
===============================================================================
*/

CREATE TABLE notification_user (

    notification_id BIGINT UNSIGNED NOT NULL,

    user_id BIGINT UNSIGNED NOT NULL,

    read_at TIMESTAMP NULL
        COMMENT 'Fecha en que el usuario leyó la notificación',

    resolved_at TIMESTAMP NULL
        COMMENT 'Fecha en que la condición se resolvió',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY(notification_id, user_id),

    CONSTRAINT fk_notif_user_notification
        FOREIGN KEY(notification_id)
        REFERENCES notifications(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_notif_user_user
        FOREIGN KEY(user_id)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    INDEX idx_notif_user_user (user_id),
    INDEX idx_notif_user_read (read_at),
    INDEX idx_notif_user_resolved (resolved_at)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;
