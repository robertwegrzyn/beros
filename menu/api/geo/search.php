<?php
declare(strict_types=1);

/**
 * Wyszukiwanie adresu przez OpenStreetMap (Nominatim) dla panelu administracyjnego.
 * GET /beros/menu/api/geo/search.php?q=Rynek+Główny+Kraków
 */

require_once dirname(__DIR__) . '/lib/bootstrap.php';

initApi('GET, OPTIONS');
requireMethod('GET');
requireAuth(['admin', 'editor']);

$query = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($query) < 2) {
    jsonError(400, 'QUERY_TOO_SHORT', 'Wpisz co najmniej 2 znaki adresu lub miasta.');
}

$url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
    'q' => $query,
    'format' => 'jsonv2',
    'limit' => 5,
    'addressdetails' => 1,
    'accept-language' => 'pl',
]);

$body = null;
$userAgent = 'BerosMenuTV/1.0 (+https://wegrzyn.online/beros/menu)';

if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => [
            'User-Agent: ' . $userAgent,
            'Accept: application/json',
        ],
    ]);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($res !== false && $code === 200) {
        $body = (string) $res;
    }
} else {
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 8,
            'header' => "User-Agent: {$userAgent}\r\nAccept: application/json\r\n",
        ],
    ]);
    $res = @file_get_contents($url, false, $ctx);
    if ($res !== false) {
        $body = $res;
    }
}

if ($body === null) {
    jsonError(503, 'OSM_UNAVAILABLE', 'Nie udało się połączyć z wyszukiwarką OpenStreetMap. Spróbuj ponownie za chwilę.');
}

$decoded = json_decode($body, true);
if (!is_array($decoded)) {
    jsonError(502, 'OSM_INVALID_RESPONSE', 'Nieprawidłowa odpowiedź z OpenStreetMap.');
}

$results = [];
foreach ($decoded as $item) {
    if (!is_array($item) || !isset($item['lat'], $item['lon'])) {
        continue;
    }
    $addr = is_array($item['address'] ?? null) ? $item['address'] : [];
    $city = $addr['city'] ?? $addr['town'] ?? $addr['village'] ?? $addr['municipality'] ?? '';
    $road = $addr['road'] ?? '';
    $house = $addr['house_number'] ?? '';
    $shortParts = [];
    if ($road !== '') {
        $shortParts[] = trim($road . ($house !== '' ? ' ' . $house : ''));
    }
    if ($city !== '') {
        $shortParts[] = $city;
    }
    $shortName = $shortParts !== [] ? implode(', ', $shortParts) : (string) ($item['display_name'] ?? '');

    $results[] = [
        'display_name' => (string) ($item['display_name'] ?? ''),
        'short_name' => mb_substr($shortName, 0, 200),
        'lat' => round((float) $item['lat'], 6),
        'lon' => round((float) $item['lon'], 6),
    ];
}

jsonResponse(['results' => $results]);
