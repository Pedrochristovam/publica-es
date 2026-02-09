<?php
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'ia_connect',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        // Base URL opcional (ex.: http://localhost/ia-connect/public)
        'base_url' => rtrim(getenv('APP_BASE_URL') ?: '', '/'),
    ],
];
