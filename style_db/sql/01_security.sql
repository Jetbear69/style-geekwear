/*
===============================================================================
MÓDULO: SEGURIDAD
TABLA: users
DESCRIPCIÓN:
Almacena los usuarios internos del sistema Style.
No almacena clientes de la tienda virtual.
===============================================================================
*/

CREATE TABLE users (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    first_name VARCHAR(100) NOT NULL COMMENT 'Nombre del usuario',

    last_name VARCHAR(100) NOT NULL COMMENT 'Apellidos del usuario',

    username VARCHAR(50) NULL COMMENT 'Usuario opcional para futuras versiones',

    email VARCHAR(150) NOT NULL COMMENT 'Correo corporativo',

    password VARCHAR(255) NOT NULL COMMENT 'Contraseña encriptada',

    remember_token VARCHAR(100) NULL,

    phone VARCHAR(20) NULL COMMENT 'Teléfono',

    profile_photo VARCHAR(255) NULL COMMENT 'Ruta de la fotografía',

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE'
        COMMENT 'Estado del usuario',

    last_login_at TIMESTAMP NULL COMMENT 'Último acceso',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT uk_users_email UNIQUE (email),

    CONSTRAINT uk_users_username UNIQUE (username),

    INDEX idx_users_status (status)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

/*
===============================================================================
MÓDULO: SEGURIDAD
TABLA: roles

DESCRIPCIÓN:
Almacena los roles disponibles para los usuarios internos del sistema.
===============================================================================
*/

CREATE TABLE roles (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(50) NOT NULL,

    description VARCHAR(255) NULL,

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT uk_roles_name UNIQUE(name),

    INDEX idx_roles_status(status)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

/*
===============================================================================
MÓDULO: SEGURIDAD
TABLA: permissions

DESCRIPCIÓN:
Almacena los permisos que pueden asignarse a los diferentes roles del sistema.
===============================================================================
*/

CREATE TABLE permissions (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(100) NOT NULL COMMENT 'Nombre único del permiso',

    description VARCHAR(255) NULL COMMENT 'Descripción del permiso',

    module VARCHAR(50) NOT NULL COMMENT 'Módulo al que pertenece el permiso',

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE'
        COMMENT 'Estado del permiso',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT uk_permissions_name UNIQUE(name),

    INDEX idx_permissions_module(module),

    INDEX idx_permissions_status(status)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

/*
===============================================================================
MÓDULO: SEGURIDAD
TABLA: user_roles

DESCRIPCIÓN:
Relaciona los usuarios internos con los roles asignados dentro del sistema.
Permite que un usuario tenga uno o varios roles y un rol pueda ser asignado
a múltiples usuarios.
===============================================================================
*/

CREATE TABLE user_roles (

    user_id BIGINT UNSIGNED NOT NULL
        COMMENT 'Usuario al que se asigna el rol',

    role_id BIGINT UNSIGNED NOT NULL
        COMMENT 'Rol asignado al usuario',

    assigned_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        COMMENT 'Fecha en que se asignó el rol',

    PRIMARY KEY (user_id, role_id),

    CONSTRAINT fk_user_roles_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_user_roles_role
        FOREIGN KEY (role_id)
        REFERENCES roles(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

/*
===============================================================================
MÓDULO: SEGURIDAD
TABLA: role_permissions

DESCRIPCIÓN:
Relaciona los roles del sistema con los permisos disponibles.
Permite definir qué acciones puede realizar cada rol dentro de la aplicación.
===============================================================================
*/

CREATE TABLE role_permissions (

    role_id BIGINT UNSIGNED NOT NULL
        COMMENT 'Rol al que pertenece el permiso',

    permission_id BIGINT UNSIGNED NOT NULL
        COMMENT 'Permiso asignado al rol',

    assigned_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        COMMENT 'Fecha en que se asignó el permiso al rol',

    PRIMARY KEY (role_id, permission_id),

    CONSTRAINT fk_role_permissions_role
        FOREIGN KEY (role_id)
        REFERENCES roles(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_role_permissions_permission
        FOREIGN KEY (permission_id)
        REFERENCES permissions(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;