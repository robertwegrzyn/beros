<?php
declare(strict_types=1);

/**
 * Zarządzanie monitorami TV, ich lokalizacją (OSM / pogoda) i playlistami rotacji.
 * GET (wszyscy zalogowani) | POST / PUT / DELETE (admin, editor)
 */

require_once dirname(__DIR__) . '/lib/bootstrap.php';

initApi('GET, POST, PUT, DELETE, OPTIONS');
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET') {
    requireAuth(['admin', 'editor', 'viewer']);
} else {
    requireAuth(['admin', 'editor']);
}

$pdo = apiPdo();

function sanitizeScreenCode(string $raw): string
{
    $code = strtolower(trim($raw));
    $code = preg_replace('/[^a-z0-9_-]+/', '-', $code) ?? '';
    return trim($code, '-_');
}

function screensHasWeatherColumns(PDO $pdo): bool
{
    static $has = null;
    if ($has !== null) {
        return $has;
    }
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM screens LIKE 'weather_enabled'");
        $has = (bool) $stmt->fetch();
    } catch (Throwable) {
        $has = false;
    }
    return $has;
}

function parseCoord(mixed $val, float $min, float $max): ?float
{
    if ($val === null || $val === '') {
        return null;
    }
    if (!is_numeric($val)) {
        return null;
    }
    $f = round((float) $val, 6);
    if ($f < $min || $f > $max) {
        return null;
    }
    return $f;
}

try {
    $hasWeather = screensHasWeatherColumns($pdo);

    if ($method === 'GET') {
        $cols = $hasWeather
            ? 'id, code, name, description, location_name, latitude, longitude, weather_enabled, is_default, is_active, refresh_interval_sec, updated_at'
            : 'id, code, name, description, is_default, is_active, refresh_interval_sec, updated_at';

        $screensStmt = $pdo->query("SELECT {$cols} FROM screens ORDER BY is_default DESC, id ASC");
        $screenRows = $screensStmt->fetchAll();

        $playlistStmt = $pdo->query(
            'SELECT ss.id, ss.screen_id, ss.slide_id, ss.sort_order, ss.duration_sec, ss.is_enabled,
                    sl.title AS slide_title, sl.type AS slide_type, sl.is_active AS slide_active
             FROM screen_slides ss
             INNER JOIN slides sl ON sl.id = ss.slide_id
             ORDER BY ss.screen_id ASC, ss.sort_order ASC, ss.id ASC'
        );

        $byScreen = [];
        foreach ($playlistStmt->fetchAll() as $item) {
            $sid = (int) $item['screen_id'];
            $byScreen[$sid][] = [
                'id' => (int) $item['id'],
                'slide_id' => (int) $item['slide_id'],
                'slide_title' => (string) $item['slide_title'],
                'slide_type' => (string) $item['slide_type'],
                'slide_active' => (int) $item['slide_active'] === 1,
                'sort_order' => (int) $item['sort_order'],
                'duration_sec' => (int) $item['duration_sec'],
                'is_enabled' => (int) $item['is_enabled'] === 1,
            ];
        }

        $screens = [];
        foreach ($screenRows as $r) {
            $id = (int) $r['id'];
            $screens[] = [
                'id' => $id,
                'code' => (string) $r['code'],
                'name' => (string) $r['name'],
                'description' => $r['description'] !== null ? (string) $r['description'] : '',
                'location_name' => $hasWeather && $r['location_name'] !== null ? (string) $r['location_name'] : '',
                'latitude' => $hasWeather && $r['latitude'] !== null ? (float) $r['latitude'] : null,
                'longitude' => $hasWeather && $r['longitude'] !== null ? (float) $r['longitude'] : null,
                'weather_enabled' => $hasWeather ? ((int) $r['weather_enabled'] === 1) : false,
                'is_default' => (int) $r['is_default'] === 1,
                'is_active' => (int) $r['is_active'] === 1,
                'refresh_interval_sec' => (int) $r['refresh_interval_sec'],
                'updated_at' => (string) $r['updated_at'],
                'playlist' => $byScreen[$id] ?? [],
            ];
        }

        jsonResponse([
            'screens' => $screens,
            'weather_supported' => $hasWeather,
        ]);
    }

    if ($method === 'POST') {
        $body = readJsonBody();
        $code = sanitizeScreenCode((string) ($body['code'] ?? ''));
        $name = trim((string) ($body['name'] ?? ''));
        $description = trim((string) ($body['description'] ?? ''));
        $locationName = trim((string) ($body['location_name'] ?? ''));
        $lat = parseCoord($body['latitude'] ?? null, -90.0, 90.0);
        $lon = parseCoord($body['longitude'] ?? null, -180.0, 180.0);
        $weatherEnabled = isset($body['weather_enabled']) ? (bool) $body['weather_enabled'] : true;
        $isDefault = !empty($body['is_default']);
        $isActive = isset($body['is_active']) ? (bool) $body['is_active'] : true;
        $refresh = max(5, min(300, (int) ($body['refresh_interval_sec'] ?? 15)));

        if ($code === '' || $name === '') {
            jsonError(400, 'INVALID_DATA', 'Kod URL monitora (np. ekran-2) oraz nazwa są wymagane.');
        }

        $pdo->beginTransaction();
        try {
            if ($isDefault) {
                $pdo->exec('UPDATE screens SET is_default = 0');
            }
            if ($hasWeather) {
                $stmt = $pdo->prepare(
                    'INSERT INTO screens (code, name, description, location_name, latitude, longitude, weather_enabled, is_default, is_active, refresh_interval_sec)
                     VALUES (:code, :name, :description, :location_name, :lat, :lon, :weather_enabled, :is_default, :is_active, :refresh)'
                );
                $stmt->execute([
                    ':code' => mb_substr($code, 0, 64),
                    ':name' => mb_substr($name, 0, 160),
                    ':description' => $description !== '' ? mb_substr($description, 0, 255) : null,
                    ':location_name' => $locationName !== '' ? mb_substr($locationName, 0, 255) : null,
                    ':lat' => $lat,
                    ':lon' => $lon,
                    ':weather_enabled' => $weatherEnabled ? 1 : 0,
                    ':is_default' => $isDefault ? 1 : 0,
                    ':is_active' => $isActive ? 1 : 0,
                    ':refresh' => $refresh,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO screens (code, name, description, is_default, is_active, refresh_interval_sec)
                     VALUES (:code, :name, :description, :is_default, :is_active, :refresh)'
                );
                $stmt->execute([
                    ':code' => mb_substr($code, 0, 64),
                    ':name' => mb_substr($name, 0, 160),
                    ':description' => $description !== '' ? mb_substr($description, 0, 255) : null,
                    ':is_default' => $isDefault ? 1 : 0,
                    ':is_active' => $isActive ? 1 : 0,
                    ':refresh' => $refresh,
                ]);
            }
            $screenId = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                jsonError(409, 'CODE_EXISTS', 'Monitor o takim kodzie URL już istnieje.');
            }
            throw $e;
        }

        jsonResponse(['id' => $screenId, 'code' => $code, 'ok' => true], 201);
    }

    if ($method === 'PUT') {
        $body = readJsonBody();
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            jsonError(400, 'INVALID_ID', 'Brak ID monitora.');
        }

        $pdo->beginTransaction();
        try {
            if (isset($body['name']) || isset($body['code'])) {
                $code = sanitizeScreenCode((string) ($body['code'] ?? ''));
                $name = trim((string) ($body['name'] ?? ''));
                $description = trim((string) ($body['description'] ?? ''));
                $locationName = trim((string) ($body['location_name'] ?? ''));
                $lat = parseCoord($body['latitude'] ?? null, -90.0, 90.0);
                $lon = parseCoord($body['longitude'] ?? null, -180.0, 180.0);
                $weatherEnabled = isset($body['weather_enabled']) ? (bool) $body['weather_enabled'] : true;
                $isDefault = !empty($body['is_default']);
                $isActive = isset($body['is_active']) ? (bool) $body['is_active'] : true;
                $refresh = max(5, min(300, (int) ($body['refresh_interval_sec'] ?? 15)));

                if ($code === '' || $name === '') {
                    $pdo->rollBack();
                    jsonError(400, 'INVALID_DATA', 'Kod URL monitora oraz nazwa są wymagane.');
                }

                if ($isDefault) {
                    $pdo->exec('UPDATE screens SET is_default = 0');
                }

                if ($hasWeather) {
                    $stmt = $pdo->prepare(
                        'UPDATE screens
                         SET code = :code,
                             name = :name,
                             description = :description,
                             location_name = :location_name,
                             latitude = :lat,
                             longitude = :lon,
                             weather_enabled = :weather_enabled,
                             is_default = :is_default,
                             is_active = :is_active,
                             refresh_interval_sec = :refresh
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':code' => mb_substr($code, 0, 64),
                        ':name' => mb_substr($name, 0, 160),
                        ':description' => $description !== '' ? mb_substr($description, 0, 255) : null,
                        ':location_name' => $locationName !== '' ? mb_substr($locationName, 0, 255) : null,
                        ':lat' => $lat,
                        ':lon' => $lon,
                        ':weather_enabled' => $weatherEnabled ? 1 : 0,
                        ':is_default' => $isDefault ? 1 : 0,
                        ':is_active' => $isActive ? 1 : 0,
                        ':refresh' => $refresh,
                        ':id' => $id,
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE screens
                         SET code = :code,
                             name = :name,
                             description = :description,
                             is_default = :is_default,
                             is_active = :is_active,
                             refresh_interval_sec = :refresh
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':code' => mb_substr($code, 0, 64),
                        ':name' => mb_substr($name, 0, 160),
                        ':description' => $description !== '' ? mb_substr($description, 0, 255) : null,
                        ':is_default' => $isDefault ? 1 : 0,
                        ':is_active' => $isActive ? 1 : 0,
                        ':refresh' => $refresh,
                        ':id' => $id,
                    ]);
                }
            }

            if (isset($body['playlist']) && is_array($body['playlist'])) {
                $del = $pdo->prepare('DELETE FROM screen_slides WHERE screen_id = :screen_id');
                $del->execute([':screen_id' => $id]);

                $ins = $pdo->prepare(
                    'INSERT INTO screen_slides (screen_id, slide_id, sort_order, duration_sec, is_enabled)
                     VALUES (:screen_id, :slide_id, :sort_order, :duration_sec, :is_enabled)'
                );

                $order = 1;
                foreach ($body['playlist'] as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $slideId = (int) ($item['slide_id'] ?? 0);
                    if ($slideId <= 0) {
                        continue;
                    }
                    $duration = max(3, min(600, (int) ($item['duration_sec'] ?? 20)));
                    $enabled = isset($item['is_enabled']) ? (bool) $item['is_enabled'] : true;

                    $ins->execute([
                        ':screen_id' => $id,
                        ':slide_id' => $slideId,
                        ':sort_order' => $order++,
                        ':duration_sec' => $duration,
                        ':is_enabled' => $enabled ? 1 : 0,
                    ]);
                }
            }

            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                jsonError(409, 'CODE_EXISTS', 'Monitor o takim kodzie URL już istnieje.');
            }
            throw $e;
        }

        jsonResponse(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? (readJsonBody()['id'] ?? 0));
        if ($id <= 0) {
            jsonError(400, 'INVALID_ID', 'Brak ID monitora.');
        }

        $stmt = $pdo->prepare('DELETE FROM screens WHERE id = :id');
        $stmt->execute([':id' => $id]);

        jsonResponse(['ok' => true]);
    }
} catch (PDOException $e) {
    if ($e->getCode() === '42S02') {
        jsonError(503, 'SCHEMA_MISSING', 'Tabela screens nie istnieje. Uruchom migrację database/002_menu_system.sql.');
    }
    jsonError(500, 'DB_ERROR', 'Błąd bazy danych przy obsłudze monitorów.');
}

jsonError(405, 'METHOD_NOT_ALLOWED', 'Niedozwolona metoda HTTP.');
