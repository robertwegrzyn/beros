<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$configPath = __DIR__ . '/config.php';
$configPresent = is_file($configPath);

$response = [
    'status' => 'ok',
    'service' => 'beros-menu-api',
    'php_version' => PHP_VERSION,
    'timestamp' => gmdate('c'),
    'config_present' => $configPresent,
    'db' => [
        'connected' => false,
    ],
];

if ($configPresent) {
    $config = require $configPath;
    $db = $config['db'] ?? [];

    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            (string) ($db['host'] ?? 'localhost'),
            (int) ($db['port'] ?? 3306),
            (string) ($db['name'] ?? ''),
            (string) ($db['charset'] ?? 'utf8mb4')
        );

        $pdo = new PDO(
            $dsn,
            (string) ($db['user'] ?? ''),
            (string) ($db['pass'] ?? ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 3,
            ]
        );

        $version = $pdo->query('SELECT VERSION()')->fetchColumn();
        $response['db'] = [
            'connected' => true,
            'version' => is_string($version) ? $version : null,
        ];
    } catch (Throwable $e) {
        $response['status'] = 'degraded';
        $response['db'] = [
            'connected' => false,
            'error_code' => $e->getCode(),
        ];
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
