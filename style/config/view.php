<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | View Storage Paths
    |--------------------------------------------------------------------------
    |
    | Where Blade template files are stored. The first path is used for
    | storage of compiled views, and the second for locating views.
    |
    */

    'paths' => [
        resource_path('views'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Compiled View Path
    |--------------------------------------------------------------------------
    |
    | Where compiled Blade templates are stored on disk. By default this is
    | the `bootstrap/framework/views` directory. You may change this path
    | if the framework is not able to write to this location.
    |
    */

    'compiled' => storage_path('framework/views'),

];
