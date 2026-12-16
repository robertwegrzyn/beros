<?php
declare(strict_types=1);

/**
 * Publiczny endpoint pogodowy dla ekranów TV (Open-Meteo + 15-minutowy cache na serwerze).
 * GET /beros/menu/api/tv/weather.php?code=ekran-1
 * lub /beros/menu/api/tv/weather.php?lat=50.061947&lon=19.936856&name=Kraków
 */

require_once dirname(__DIR__) . '/lib/bootstrap.php';

initApi('GET, OPTIONS');
requireMethod('GET');

function mapWmoWeather(int $code, bool $isDay): array
{
    if ($code === 0) {
        return [
            'condition' => $isDay ? 'sunny' : 'night',
            'label' => $isDay ? 'Słonecznie' : 'Bezchmurnie',
        ];
    }
    if ($code === 1 || $code === 2) {
        return [
            'condition' => $isDay ? 'partly_cloudy' : 'partly_cloudy_night',
            'label' => $code === 1 ? 'Przeważnie pogodnie' : 'Częściowe zachmurzenie',
        ];
    }
    if ($code === 3) {
        return ['condition' => 'cloudy', 'label' => 'Pochmurno'];
    }
    if ($code === 45 || $code === 48) {
        return ['condition' => 'fog', 'label' => 'Mgła'];
    }
    if (in_array($code, [51, 53, 55, 56, 57], true)) {
        return ['condition' => 'drizzle', 'label' => 'Mżawka'];
    }
    if (in_array($code, [61, 63, 65, 66, 67, 80, 81, 82], true)) {
        $label = match (true) {
            in_array($code, [61, 80], true) => 'Lekki deszcz',
            in_array($code, [65, 82], true) => 'Silny deszcz',
            in_array($code, [66, 67], true) => 'Marznący deszcz',
            default => 'Deszcz',
        };
        return ['condition' => 'rain', 'label' => $label];
    }
    if (in_array($code, [71, 73, 75, 77, 85, 86], true)) {
        return ['condition' => 'snow', 'label' => 'Śnieg'];
    }
    if (in_array($code, [95, 96, 99], true)) {
        return ['condition' => 'storm', 'label' => 'Burza'];
    }
    return ['condition' => 'cloudy', 'label' => 'Zmienna pogoda'];
}

$latParam = $_GET['lat'] ?? null;
$lonParam = $_GET['lon'] ?? null;
$locationName = trim((string) ($_GET['name'] ?? ''));

$lat = null;
$lon = null;

if ($latParam !== null && $lonParam !== null && is_numeric($latParam) && is_numeric($lonParam)) {
    $lat = round((float) $latParam, 6);
    $lon = round((float) $lonParam, 6);
} else {
    $code = strtolower(trim((string) ($_GET['code'] ?? '')));
    $pdo = apiPdo();
    try {
        if ($code !== '') {
            $stmt = $pdo->prepare(
                'SELECT location_name, latitude, longitude, weather_enabled
                 FROM screens
                 WHERE LOWER(code) = :code AND is_active = 1
                 LIMIT 1'
            );
            $stmt->execute([':code' => $code]);
            $row = $stmt->fetch();
        } else {
            $stmt = $pdo->query(
                'SELECT location_name, latitude, longitude, weather_enabled
                 FROM screens
                 WHERE is_active = 1
                 ORDER BY is_default DESC, id ASC
                 LIMIT 1'
            );
            $row = $stmt->fetch();
        }
    } catch (PDOException $e) {
        // Kolumny lokalizacji jeszcze nie dodane — zwróć cicho disabled
        jsonResponse(['enabled' => false, 'reason' => 'migration_pending']);
    }

    if (!$row || (int) ($row['weather_enabled'] ?? 0) !== 1 || $row['latitude'] === null || $row['longitude'] === null) {
        jsonResponse(['enabled' => false]);
    }

    $lat = round((float) $row['latitude'], 6);
    $lon = round((float) $row['longitude'], 6);
    $locationName = (string) ($row['location_name'] ?? '');
}

if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
    jsonError(400, 'INVALID_COORDS', 'Nieprawidłowe współrzędne geograficzne.');
}

// Cache na 15 minut w katalogu tymczasowym serwera
$cacheKey = sprintf('beros_weather_%.3f_%.3f.json', $lat, $lon);
$cacheFile = rtrim(sys_get_temp_dir(), '/\\') . '/' . $cacheKey;
$cacheTtl = 900; // 15 minut

$weatherData = null;
if (is_file($cacheFile)) {
    $cached = json_decode((string) file_get_contents($cacheFile), true);
    if (is_array($cached) && isset($cached['expires_at'], $cached['data']) && (int) $cached['expires_at'] > time()) {
        $weatherData = $cached['data'];
    }
}

if ($weatherData === null) {
    $url = 'https://api.open-meteo.com/v1/forecast?' . http_build_query([
        'latitude' => $lat,
        'longitude' => $lon,
        'current' => 'temperature_2m,apparent_temperature,weather_code,is_day,wind_speed_10m',
        'timezone' => 'auto',
    ]);

    $body = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $res = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($res !== false && $httpCode === 200) {
            $body = (string) $res;
        }
    } else {
        $ctx = stream_context_create(['http' => ['timeout' => 8]]);
        $res = @file_get_contents($url, false, $ctx);
        if ($res !== false) {
            $body = $res;
        }
    }

    if ($body === null) {
        jsonError(503, 'WEATHER_UNAVAILABLE', 'Nie udało się pobrać prognozy pogody.');
    }

    $decoded = json_decode($body, true);
    $current = is_array($decoded['current'] ?? null) ? $decoded['current'] : null;
    if ($current === null || !isset($current['temperature_2m'], $current['weather_code'])) {
        jsonError(502, 'WEATHER_INVALID', 'Nieprawidłowa odpowiedź z serwisu pogodowego.');
    }

    $wmoCode = (int) $current['weather_code'];
    $isDay = (int) ($current['is_day'] ?? 1) === 1;
    $mapped = mapWmoWeather($wmoCode, $isDay);

    $weatherData = [
        'temp' => (int) round((float) $current['temperature_2m']),
        'temp_exact' => round((float) $current['temperature_2m'], 1),
        'apparent_temp' => isset($current['apparent_temperature']) ? (int) round((float) $current['apparent_temperature']) : null,
        'wind_kmh' => isset($current['wind_speed_10m']) ? (int) round((float) $current['wind_speed_10m']) : null,
        'weather_code' => $wmoCode,
        'is_day' => $isDay,
        'condition' => $mapped['condition'],
        'label' => $mapped['label'],
        'fetched_at' => gmdate('c'),
    ];

    @file_put_contents($cacheFile, json_encode([
        'expires_at' => time() + $cacheTtl,
        'data' => $weatherData,
    ]), LOCK_EX);
}

jsonResponse([
    'enabled' => true,
    'location_name' => $locationName,
    'latitude' => $lat,
    'longitude' => $lon,
    'weather' => $weatherData,
]);
