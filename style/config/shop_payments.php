<?php

/*
|--------------------------------------------------------------------------
| Datos de pago manuales (Yape / Plin / transferencia)
|--------------------------------------------------------------------------
|
| Reemplaza estos valores por los de tu tienda. Los de ejemplo son
| placeholders para que el proyecto funcione como plantilla.
|
*/

return [
    'holder' => 'Tienda Demo',
    'phone' => '999 999 999',

    'wallets' => [
        'yape' => [
            'label' => 'Yape',
            'qr' => 'images/payments/qr-yape.jpg',
        ],
        'plin' => [
            'label' => 'Plin',
            'qr' => 'images/payments/qr-plin.jpg',
        ],
    ],

    'banks' => [
        'BCP' => [
            'logo' => 'images/payments/bcp.png',
            'account' => '00000000000000',
            'cci' => '00000000000000000000',
        ],
        'Interbank' => [
            'logo' => 'images/payments/interbank.png',
            'account' => '0000000000000',
            'cci' => '000-000-000000000000-00',
        ],
    ],
];
