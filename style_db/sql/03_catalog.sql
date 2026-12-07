/*
===============================================================================
MÓDULO: CATÁLOGO
TABLA: categories
DESCRIPCIÓN:
Clasificación principal de los productos de la joyería.
===============================================================================
*/

CREATE TABLE categories (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(100) NOT NULL COMMENT 'Nombre de la categoría',

    slug VARCHAR(120) NOT NULL COMMENT 'Slug para URL',

    description VARCHAR(255) NULL COMMENT 'Descripción',

    image VARCHAR(255) NULL COMMENT 'Imagen representativa',

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT uk_categories_name UNIQUE(name),

    CONSTRAINT uk_categories_slug UNIQUE(slug),

    INDEX idx_categories_status(status)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

/*
===============================================================================
MÓDULO: CATÁLOGO
TABLA: collections
DESCRIPCIÓN:
Colecciones comerciales de Style.
===============================================================================
*/

CREATE TABLE collections (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(100) NOT NULL,

    slug VARCHAR(120) NOT NULL,

    description VARCHAR(255) NULL,

    image VARCHAR(255) NULL,

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT uk_collections_name UNIQUE(name),

    CONSTRAINT uk_collections_slug UNIQUE(slug),

    INDEX idx_collections_status(status)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

/*
===============================================================================
MÓDULO: CATÁLOGO
TABLA: colors
DESCRIPCIÓN:
Colores disponibles para los productos.
===============================================================================
*/

CREATE TABLE colors (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(100) NOT NULL,

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT uk_colors_name UNIQUE(name),

    INDEX idx_colors_status(status)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

/*
===============================================================================
MÓDULO: CATÁLOGO
TABLA: products
DESCRIPCIÓN:
Almacena todos los productos comercializados por Style.
===============================================================================
*/

CREATE TABLE products (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    category_id BIGINT UNSIGNED NOT NULL,

    collection_id BIGINT UNSIGNED NULL,

    color_id BIGINT UNSIGNED NULL,

    sku VARCHAR(50) NOT NULL COMMENT 'Código único del producto',

    name VARCHAR(150) NOT NULL,

    slug VARCHAR(180) NOT NULL,

    short_description VARCHAR(255) NULL,

    gender ENUM('WOMAN','MAN','KIDS')
    NULL DEFAULT NULL,

    price DECIMAL(10,2) NOT NULL,

    cost DECIMAL(10,2) NOT NULL,

    featured BOOLEAN NOT NULL DEFAULT FALSE,

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT uk_products_sku UNIQUE(sku),

    CONSTRAINT uk_products_slug UNIQUE(slug),

    CONSTRAINT fk_products_category
        FOREIGN KEY(category_id)
        REFERENCES categories(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_products_collection
        FOREIGN KEY(collection_id)
        REFERENCES collections(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_products_color
        FOREIGN KEY(color_id)
        REFERENCES colors(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_products_category(category_id),

    INDEX idx_products_collection(collection_id),

    INDEX idx_products_color(color_id),

    INDEX idx_products_status(status),

    INDEX idx_products_featured(featured),

    INDEX idx_products_price(price),

    INDEX idx_products_name(name)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

/*
===============================================================================
TABLA: product_images
===============================================================================
*/

CREATE TABLE product_images (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    product_id BIGINT UNSIGNED NOT NULL,

    image_path VARCHAR(255) NOT NULL,

    sort_order INT NOT NULL DEFAULT 1,

    is_primary TINYINT(1) NOT NULL DEFAULT 0,

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_product_images_product
        FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_product_images_product_id (product_id),
    INDEX idx_product_images_primary (is_primary)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;

/*
===============================================================================
TABLA: sizes
===============================================================================
*/

CREATE TABLE sizes (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(20) NOT NULL,

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE',

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    deleted_at TIMESTAMP NULL,

    CONSTRAINT uk_sizes_name UNIQUE(name)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;

/*
===============================================================================
TABLA: product_sizes
===============================================================================
*/

CREATE TABLE product_sizes (

    product_id BIGINT UNSIGNED NOT NULL,

    size_id BIGINT UNSIGNED NOT NULL,

    stock INT NOT NULL DEFAULT 0 COMMENT 'Stock actual por talla',

    minimum_stock INT NOT NULL DEFAULT 0 COMMENT 'Stock mínimo por talla',

    status ENUM('ACTIVE','INACTIVE')
        NOT NULL DEFAULT 'ACTIVE',

    created_at TIMESTAMP NULL DEFAULT NULL COMMENT 'Fecha de creación de la variante',

    updated_at TIMESTAMP NULL DEFAULT NULL,

    PRIMARY KEY(product_id,size_id),

    CONSTRAINT fk_product_sizes_product
        FOREIGN KEY(product_id)
        REFERENCES products(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_product_sizes_size
        FOREIGN KEY(size_id)
        REFERENCES sizes(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;