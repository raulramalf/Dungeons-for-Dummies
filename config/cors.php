<?php

/*
| CORS: la app «Gestor de batalla» vive en otro dominio y necesita llamar a la API y leer las imágenes.
| Por seguridad, por defecto NO se permite ningún origen: define CORS_ALLOWED_ORIGINS con los dominios de la app
| separados por comas (p. ej. "https://batalla.ejemplo.com,http://localhost:5173").
| No se usan cookies (la API va con token Bearer), así que supports_credentials es false.
*/
return [
    'paths' => ['api/*', 'archivos/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept'],
    'exposed_headers' => [],
    'max_age' => 600,
    'supports_credentials' => false,
];
