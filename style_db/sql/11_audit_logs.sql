/*
===============================================================================
MÓDULO: AUDITORÍA
TABLA: audit_logs
DESCRIPCIÓN:
Registra las acciones realizadas por los usuarios dentro del sistema para
mantener trazabilidad y control de cambios.
===============================================================================
*/

CREATE TABLE audit_logs (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id BIGINT UNSIGNED NOT NULL,

    action VARCHAR(50) NOT NULL,

    table_name VARCHAR(100) NOT NULL,

    record_id BIGINT UNSIGNED NOT NULL,

    old_values JSON NULL,

    new_values JSON NULL,

    ip_address VARCHAR(45) NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,


    CONSTRAINT fk_audit_logs_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_audit_logs_user(user_id),

    INDEX idx_audit_logs_table_record(table_name, record_id),

    INDEX idx_audit_logs_created_at(created_at)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;