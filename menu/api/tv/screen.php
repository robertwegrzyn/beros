<?php
declare(strict_types=1);

/**
 * Publiczny endpoint dla aplikacji TV.
 * GET /beros/menu/api/tv/screen.php?code=ekran-1&v=<ostatni_hash>
 */

require_once dirname(__DIR__) . '/lib/bootstrap.php';

initApi('GET, OPTIONS');
requireMethod('GET');

$code = strtolower(trim((string) ($_GET['code'] ?? '')));
$clientVersion = trim((string) ($_GET['v'] ?? ''));

$pdo = apiPdo();

$hasWeather = false;
try {
    $hasWeather = (bool) $pdo->query("SHOW COLUMNS FROM screens LIKE 'weather_enabled'")->fetch();
} catch (Throwable) {
    $hasWeather = false;
}

$cols = $hasWeather
    ? 'id, code, name, description, location_name, latitude, longitude, weather_enabled, is_default, is_active, refresh_interval_sec'
    : 'id, code, name, description, is_default, is_active, refresh_interval_sec';

try {
    $screen = null;
    if ($code !== '') {
        $stmt = $pdo->prepare(
            "SELECT {$cols} FROM screens WHERE LOWER(code) = :code AND is_active = 1 LIMIT 1"
        );
        $stmt->execute([':code' => $code]);
        $screen = $stmt->fetch() ?: null;
    }

    if ($screen === null && $code === '') {
        $stmt = $pdo->query(
            "SELECT {$cols} FROM screens WHERE is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1"
        );
        $screen = $stmt->fetch() ?: null;
    }

    if ($screen === null) {
        jsonError(404, 'SCREEN_NOT_FOUND', 'Nie znaleziono aktywnego monitora o podanym kodzie.');
    }

    $slidesStmt = $pdo->prepare(
        'SELECT ss.id AS playlist_item_id,
                ss.sort_order,
                ss.duration_sec,
                sl.id AS slide_id,
                sl.title,
                sl.type,
                sl.content_json,
                sl.updated_at
         FROM screen_slides ss
         INNER JOIN slides sl ON sl.id = ss.slide_id
         WHERE ss.screen_id = :screen_id
           AND ss.is_enabled = 1
           AND sl.is_active = 1
         ORDER BY ss.sort_order ASC, ss.id ASC'
    );
    $slidesStmt->execute([':screen_id' => (int) $screen['id']]);
    $rows = $slidesStmt->fetchAll();
} catch (PDOException $e) {
    if ($e->getCode() === '42S02') {
        jsonError(503, 'SCHEMA_MISSING', 'Tabele systemu menu nie istnieją. Uruchom migrację database/002_menu_system.sql.');
    }
    jsonError(500, 'DB_QUERY_ERROR', 'Błąd podczas pobierania konfiguracji ekranu.');
}

$slides = [];
foreach ($rows as $row) {
    $content = json_decode((string) $row['content_json'], true);
    $slides[] = [
        'playlist_item_id' => (int) $row['playlist_item_id'],
        'id' => (int) $row['slide_id'],
        'title' => (string) $row['title'],
        'type' => (string) $row['type'],
        'duration_sec' => max(3, (int) $row['duration_sec']),
        'sort_order' => (int) $row['sort_order'],
        'content' => is_array($content) ? $content : new stdClass(),
    ];
}

$payload = [
    'screen' => [
        'id' => (int) $screen['id'],
        'code' => (string) $screen['code'],
        'name' => (string) $screen['name'],
        'refresh_interval_sec' => max(5, min(300, (int) $screen['refresh_interval_sec'])),
        'weather_enabled' => $hasWeather ? ((int) $screen['weather_enabled'] === 1) : false,
        'location_name' => $hasWeather && $screen['location_name'] !== null ? (string) $screen['location_name'] : '',
        'latitude' => $hasWeather && $screen['latitude'] !== null ? (float) $screen['latitude'] : null,
        'longitude' => $hasWeather && $screen['longitude'] !== null ? (float) $screen['longitude'] : null,
    ],
    'slides' => $slides,
];

$version = hash('sha256', (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

if ($clientVersion !== '' && hash_equals($version, $clientVersion)) {
    jsonResponse([
        'changed' => false,
        'version' => $version,
        'server_time' => gmdate('c'),
    ]);
}

jsonResponse([
    'changed' => true,
    'version' => $version,
    'server_time' => gmdate('c'),
    'screen' => $payload['screen'],
    'slides' => $payload['slides'],
]);
