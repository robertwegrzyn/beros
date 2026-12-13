<?php
declare(strict_types=1);

/**
 * Szablon konfiguracji backendu PHP.
 * Skopiuj ten plik jako `config.php` bezpośrednio na serwer (lub lokalnie do testów).
 * Plik `config.php` jest w `.gitignore` i jest wykluczony z nadpisywania podczas deployu FTP.
 */
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'NAZWA_BAZY',
        'user' => 'UZYTKOWNIK_BAZY',
        'pass' => 'HASLO_DO_BAZY',
        'charset' => 'utf8mb4',
    ],
    'google' => [
        'client_id' => 'GOOGLE_OAUTH_CLIENT_ID',
    ],
    'app' => [
        'base_url' => 'https://wegrzyn.online/beros/menu',
        'env' => 'production',
    ],
];
