<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';
require_once dirname(__DIR__) . '/lib/google_jwt.php';

initApi('POST, OPTIONS');
requireMethod('POST');

$body = readJsonBody();
$credential = trim((string) ($body['credential'] ?? ''));

if ($credential === '') {
    jsonError(400, 'MISSING_CREDENTIAL', 'Brak tokenu Google (credential).');
}

$clientId = trim((string) (apiConfig()['google']['client_id'] ?? ''));

try {
    $claims = verifyGoogleIdToken($credential, $clientId);
} catch (InvalidArgumentException $e) {
    jsonError(401, 'INVALID_GOOGLE_TOKEN', $e->getMessage());
} catch (Throwable $e) {
    jsonError(503, 'AUTH_VERIFICATION_ERROR', $e->getMessage());
}

$email = (string) $claims['email'];
$name = isset($claims['name']) ? trim((string) $claims['name']) : null;
$avatarUrl = isset($claims['picture']) ? trim((string) $claims['picture']) : null;
$googleSub = isset($claims['sub']) ? trim((string) $claims['sub']) : null;

$pdo = apiPdo();

try {
    $stmt = $pdo->prepare(
        'SELECT id, email, role, name, avatar_url, is_active, last_login_at FROM users WHERE LOWER(email) = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();
} catch (PDOException $e) {
    if ($e->getCode() === '42S02') {
        jsonError(503, 'USERS_TABLE_MISSING', 'Tabela users nie istnieje. Uruchom migrację database/001_users.sql w MySQL.');
    }
    jsonError(500, 'DB_QUERY_ERROR', 'Błąd podczas sprawdzania uprawnień użytkownika.');
}

if (!$row) {
    jsonError(403, 'NOT_AUTHORIZED', 'Ten adres e-mail nie ma dostępu do panelu.', ['email' => $email]);
}

if ((int) $row['is_active'] !== 1) {
    jsonError(403, 'ACCOUNT_INACTIVE', 'To konto zostało dezaktywowane.', ['email' => $email]);
}

$update = $pdo->prepare(
    'UPDATE users
     SET name = COALESCE(:name, name),
         avatar_url = COALESCE(:avatar_url, avatar_url),
         google_sub = COALESCE(:google_sub, google_sub),
         last_login_at = NOW()
     WHERE id = :id'
);
$update->execute([
    ':name' => ($name !== null && $name !== '') ? $name : null,
    ':avatar_url' => ($avatarUrl !== null && $avatarUrl !== '') ? $avatarUrl : null,
    ':google_sub' => ($googleSub !== null && $googleSub !== '') ? $googleSub : null,
    ':id' => (int) $row['id'],
]);

$reload = $pdo->prepare(
    'SELECT id, email, role, name, avatar_url, is_active, last_login_at FROM users WHERE id = :id LIMIT 1'
);
$reload->execute([':id' => (int) $row['id']]);
$updatedRow = $reload->fetch() ?: $row;

startApiSession();
session_regenerate_id(true);
$_SESSION['user_id'] = (int) $updatedRow['id'];

jsonResponse([
    'authenticated' => true,
    'user' => formatUserRow($updatedRow),
]);
