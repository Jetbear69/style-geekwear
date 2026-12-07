/*
===============================================================================
MÓDULO: DATOS INICIALES
ARCHIVO: 13_seeders.sql

DESCRIPCIÓN:
Inserta información base necesaria para el funcionamiento inicial del sistema
Style.

Incluye:
- Roles administrativos.
- Usuarios del sistema (admin, gerencia, ventas, inventario).
- Configuración inicial.
- Catálogos principales (categorías, colores, colecciones).
- Tallas.
- Productos de ejemplo.
- Inventarios.
- Servicios.
===============================================================================
*/


/*
===============================================================================
SECCIÓN 1: ROLES ADMINISTRATIVOS
===============================================================================
*/

INSERT INTO roles
(
name,
description
)
VALUES

(
'ADMIN',
'Administrador con acceso completo al sistema'
),

(
'MANAGER',
'Administrador operativo del negocio'
),

(
'WAREHOUSE',
'Responsable del control de inventario'
),

(
'SALES',
'Responsable de ventas'
);



/*
===============================================================================
SECCIÓN 2: USUARIOS DEL SISTEMA
===============================================================================
*/

INSERT INTO users
(
    first_name,
    last_name,
    username,
    email,
    password,
    phone,
    profile_photo,
    status,
    created_at,
    updated_at
)
VALUES
(
'Admin',
'Demo',
'admin',
'admin@demo.local',
'$2y$12$ZekJ2c4iTFoVuUGt2Ybn4.IgQmblbrRwdpwnSJEISUb/thxRsq1WC',
'900000001',
NULL,
'ACTIVE',
NOW(),
NOW()
),

(
'Gerencia',
'Demo',
'gerencia',
'gerencia@demo.local',
'$2y$12$ZekJ2c4iTFoVuUGt2Ybn4.IgQmblbrRwdpwnSJEISUb/thxRsq1WC',
'900000002',
NULL,
'ACTIVE',
NOW(),
NOW()
),

(
'Ventas',
'Demo',
'ventas',
'ventas@demo.local',
'$2y$12$ZekJ2c4iTFoVuUGt2Ybn4.IgQmblbrRwdpwnSJEISUb/thxRsq1WC',
'900000003',
NULL,
'ACTIVE',
NOW(),
NOW()
),

(
'Inventario',
'Demo',
'inventario',
'inventario@demo.local',
'$2y$12$ZekJ2c4iTFoVuUGt2Ybn4.IgQmblbrRwdpwnSJEISUb/thxRsq1WC',
'900000004',
NULL,
'ACTIVE',
NOW(),
NOW()
),

(
'Servicios',
'Demo',
'servicios',
'servicios@demo.local',
'$2y$12$ZekJ2c4iTFoVuUGt2Ybn4.IgQmblbrRwdpwnSJEISUb/thxRsq1WC',
'900000005',
NULL,
'ACTIVE',
NOW(),
NOW()
);

/*
===============================================================================
SECCIÓN 3: ASIGNACIÓN DE ROLES
===============================================================================
*/

INSERT INTO user_roles
(
user_id,
role_id,
assigned_at
)
VALUES

(
1,
2,
NOW()
),

(
3,
1,
NOW()
),

(
4,
4,
NOW()
),

(
5,
3,
NOW()
),

(
8,
5,
NOW()
);


/*
===============================================================================
SECCIÓN 4: CONFIGURACIÓN GENERAL
===============================================================================
*/


INSERT INTO settings
(
config_key,
config_value,
description
)
VALUES

(
'company_name',
'Style',
'Nombre comercial'
),

(
'country',
'Perú',
'País de operación'
),

(
'city',
'Lima',
'Ciudad principal'
),

(
'currency',
'PEN',
'Moneda utilizada'
);





/*
===============================================================================
SECCIÓN 5: CATEGORÍAS
===============================================================================
*/


INSERT INTO categories
(
name,
slug,
status,
created_at,
updated_at
)
VALUES

('Anillos','anillos','ACTIVE',NOW(),NOW()),

('Collares','collares','ACTIVE',NOW(),NOW()),

('Pulseras','pulseras','ACTIVE',NOW(),NOW()),

('Aretes','aretes','ACTIVE',NOW(),NOW());





/*
===============================================================================
SECCIÓN 6: COLORES
===============================================================================
*/

INSERT INTO colors
(
name,
status,
created_at,
updated_at
)
VALUES

('Negro','ACTIVE',NOW(),NOW()),

('Blanco','ACTIVE',NOW(),NOW()),

('Gris','ACTIVE',NOW(),NOW()),

('Azul','ACTIVE',NOW(),NOW()),

('Rojo','ACTIVE',NOW(),NOW()),

('Verde','ACTIVE',NOW(),NOW()),

('Rosa','ACTIVE',NOW(),NOW()),

('Beige','ACTIVE',NOW(),NOW());

/*
===============================================================================
SECCIÓN 7: COLECCIONES
===============================================================================
*/

INSERT INTO collections
(
name,
slug,
description,
status,
created_at,
updated_at
)
VALUES

(
'Clásica',
'clasica',
'Diseños tradicionales y elegantes',
'ACTIVE',
NOW(),
NOW()
);


/*
===============================================================================
SECCIÓN 8: PRODUCTOS
===============================================================================
*/

INSERT INTO products
(
category_id,
collection_id,
color_id,
sku,
name,
slug,
short_description,
gender,
price,
cost,
featured,
status,
created_at,
updated_at
)
VALUES

(1,
1,
3,
'ST-AN-00001',
'Anillo Corona Rosa',
'anillo-corona-rosa',
'Dale un toque de brillo rosado a tu estilo. Este anillo bañado en oro rosa de 14k presenta un gran cristal rosa engastado en garra, y está acabado con circonitas cúbicas transparentes incrustadas en la banda.',
'WOMAN',
'479.00',
'250.00',
'TRUE',
'ACTIVE',
NOW(),
NOW()
),

(2,
5,
4,
'ST-CO-00001',
'Collar Corazón Rosa',
'collar-corazon-rosa',
'Adopta un toque de color cálido con el collar Corazón rosa. Elaborado en plata de primera ley, este collar se centra en un colgante de gema rosa brillante en forma de coração.',
'WOMAN',
'429.00',
'260.00',
'TRUE',
'ACTIVE',
NOW(),
NOW()
),


/*
===============================================================================
SECCIÓN 9: INVENTARIOS
===============================================================================
*/

INSERT INTO inventories
(
product_id,
current_stock,
minimum_stock,
maximum_stock,
created_at,
updated_at
)
VALUES

(
7,
10,
15,
30,
NOW(),
NOW()
),

(
8,
10,
5,
50,
NOW(),
NOW()
);


/*
===============================================================================
SECCIÓN 10: TALLAS
===============================================================================
*/


INSERT INTO sizes
(
name,
status,
created_at,
updated_at
)
VALUES

('S','ACTIVE',NOW(),NOW()),

('M','ACTIVE',NOW(),NOW()),

('L','ACTIVE',NOW(),NOW()),

('XL','ACTIVE',NOW(),NOW());

/*
===============================================================================
SECCIÓN 11: PRODUCTOS - TALLAS
===============================================================================
*/

INSERT INTO product_sizes
(
product_id,
size_id
)
VALUES

(1,1),
(1,2),
(1,3),
(1,4),

(2,1),
(2,2),
(2,3),
(2,4);