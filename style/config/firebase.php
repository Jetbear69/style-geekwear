<?php

return [
    'credentials' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase-service-account.json')),
    'admin_topic' => env('FIREBASE_ADMIN_TOPIC', 'administradores'),
];
