<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cupones de descuento de la tienda
    |--------------------------------------------------------------------------
    |
    | Fuente única de verdad para la vigencia de los cupones. La usan el
    | carrito (validación y descuento), el banner de la portada y StyleIA.
    | `expires_at` es la última fecha (inclusive) en la que el cupón es válido.
    |
    */

    'coupons' => [
        [
            'code' => 'STYLE10',
            'percent' => 10,
            'expires_at' => '2026-12-15',
        ],
    ],

];
