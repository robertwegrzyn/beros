<?php
declare(strict_types=1);

/**
 * Wspólny bootstrap dla endpointów API PHP 8.5+.
 */

function apiConfig(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $path = dirname(__DIR__) . '/config.php';
    if (!is_file($path)) {
        jsonError(503, 'CONFIG_MISSING', 'Brak pliku konfiguracyjnego api/config.php na serwerze.');
    }

    $loaded = require $path;
    if (!is_array($loaded)) {
        jsonError(500, 'CONFIG_INVALID', 'Nieprawidłowy format pliku api/config.php.');
    }

    $config = $loaded;
    return $config;
}

function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

function initApi(string $allowedMethods = 'GET, POST, OPTIONS'): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowedOrigins = [
        'https://wegrzyn.online',
        'http://localhost:5173',
        'http://localhost:5174',
        'http://127.0.0.1:5173',
    ];

    if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: ' . $allowedMethods);
        header('Access-Control-Allow-Headers: Content-Type');
        header('Vary: Origin');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function startApiSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $lifetime = 60 * 60 * 24 * 7; // 7 dni
    ini_set('session.gc_maxlifetime', (string) $lifetime);
    ini_set('session.use_strict_mode', '1');

    session_name('BEROS_MENU_SID');
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path' => '/beros/menu/',
        'domain' => '',
        'secure' => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function apiPdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db = apiConfig()['db'] ?? [];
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
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]
        );
        return $pdo;
    } catch (Throwable) {
        jsonError(503, 'DB_CONNECTION_ERROR', 'Nie udało się połączyć z bazą danych.');
    }
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        jsonError(400, 'INVALID_JSON', 'Nieprawidłowy format danych JSON.');
    }

    return $decoded;
}

function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    exit;
}

function jsonError(int $status, string $code, string $message, array $extra = []): never
{
    jsonResponse(array_merge([
        'error' => [
            'code' => $code,
            'message' => $message,
        ],
    ], $extra), $status);
}

function requireMethod(string $method): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== strtoupper($method)) {
        jsonError(405, 'METHOD_NOT_ALLOWED', 'Niedozwolona metoda HTTP.');
    }
}

function formatUserRow(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'email' => (string) $row['email'],
        'role' => (string) $row['role'],
        'name' => $row['name'] !== null ? (string) $row['name'] : null,
        'avatar_url' => $row['avatar_url'] !== null ? (string) $row['avatar_url'] : null,
        'last_login_at' => $row['last_login_at'] !== null ? (string) $row['last_login_at'] : null,
    ];
}

function getAuthenticatedUser(): ?array
{
    startApiSession();
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !ctype_digit((string) $userId)) {
        return null;
    }

    try {
        $stmt = apiPdo()->prepare(
            'SELECT id, email, role, name, avatar_url, is_active, last_login_at FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => (int) $userId]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            jsonError(503, 'USERS_TABLE_MISSING', 'Tabela users nie istnieje. Uruchom migrację database/001_users.sql.');
        }
        throw $e;
    }

    if (!$row || (int) $row['is_active'] !== 1) {
        $_SESSION = [];
        return null;
    }

    return formatUserRow($row);
}

/**
 * @param string[] $allowedRoles
 */
function requireAuth(array $allowedRoles = []): array
{
    $user = getAuthenticatedUser();
    if ($user === null) {
        jsonError(401, 'UNAUTHENTICATED', 'Wymagane zalogowanie.');
    }

    if ($allowedRoles !== [] && !in_array($user['role'], $allowedRoles, true)) {
        jsonError(403, 'FORBIDDEN', 'Brak wymaganych uprawnień.');
    }

    return $user;
}
