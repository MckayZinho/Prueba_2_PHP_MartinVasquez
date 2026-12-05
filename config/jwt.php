<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Configuración del token JWT de la API
    |--------------------------------------------------------------------------
    |
    | Se lee desde el archivo .env y se expone mediante configuración para
    | que funcione correctamente cuando la configuración está cacheada.
    |
    */

    'secret' => env('JWT_SECRET') ?: env('APP_KEY'),

    'ttl' => (int) env('JWT_TTL', 3600),

];
