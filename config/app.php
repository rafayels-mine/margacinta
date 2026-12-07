<?php

use Illuminate\Support\Str;

return [

    'name' => env('APP_NAME', 'DESAMARGA'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    'asset_url' => env('ASSET_URL'),

    'timezone' => 'Asia/Jakarta',

    'locale' => 'id',

    'fallback_locale' => 'id',

    'faker_locale' => 'id_ID',

    'key' => env('APP_KEY'),

    'cipher' => 'AES-256-CBC',

    'maintenance' => [
        'driver' => env('MAINTENANCE_DRIVER', 'file'),
        'store' => env('MAINTENANCE_STORE', 'database'),
    ],

];
