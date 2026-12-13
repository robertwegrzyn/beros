<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';

initApi('GET, OPTIONS');
requireMethod('GET');

$config = apiConfig();
$clientId = trim((string) ($config['google']['client_id'] ?? ''));
$isConfigured = $clientId !== ''
    && !str_contains($clientId, 'GOOGLE_OAUTH_CLIENT_ID')
    && !str_contains($clientId, 'UZUPELNIMY');

jsonResponse([
    'google_client_id' => $isConfigured ? $clientId : null,
    'configured' => $isConfigured,
]);
