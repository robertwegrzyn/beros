<?php
declare(strict_types=1);

/**
 * Zarządzanie użytkownikami i rolami (wyłącznie dla roli admin).
 * GET / POST / PUT / DELETE /beros/menu/api/users/index.php
 */

require_once dirname(__DIR__) . '/lib/bootstrap.php';

initApi('GET, POST, PUT, DELETE, OPTIONS');
$currentUser = requireAuth(['admin']);
$pdo = apiPdo();
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

$allowedRoles = ['admin', 'editor', 'viewer'];

if ($method === 'GET') {
    $stmt = $pdo->query(
        'SELECT id, email, role, name, avatar_url, is_active, last_login_at, created_at
         FROM users
         ORDER BY FIELD(role, "admin", "editor", "viewer"), email ASC'
    );
    $users = array_map(static fn (array $r): array => [
        'id' => (int) $r['id'],
        'email' => (string) $r['email'],
        'role' => (string) $r['role'],
        'name' => $r['name'] !== null ? (string) $r['name'] : null,
        'avatar_url' => $r['avatar_url'] !== null ? (string) $r['avatar_url'] : null,
        'is_active' => (int) $r['is_active'] === 1,
        'last_login_at' => $r['last_login_at'] !== null ? (string) $r['last_login_at'] : null,
        'created_at' => (string) $r['created_at'],
    ], $stmt->fetchAll());

    jsonResponse(['users' => $users]);
}

if ($method === 'POST') {
    $body = readJsonBody();
    $email = strtolower(trim((string) ($body['email'] ?? '')));
    $role = trim((string) ($body['role'] ?? 'viewer'));
    $name = trim((string) ($body['name'] ?? ''));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError(400, 'INVALID_EMAIL', 'Podaj poprawny adres e-mail Google.');
    }
    if (!in_array($role, $allowedRoles, true)) {
        jsonError(400, 'INVALID_ROLE', 'Nieprawidłowa rola użytkownika.');
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO users (email, role, name, is_active) VALUES (:email, :role, :name, 1)'
        );
        $stmt->execute([
            ':email' => $email,
            ':role' => $role,
            ':name' => $name !== '' ? $name : null,
        ]);
        $id = (int) $pdo->lastInsertId();
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            jsonError(409, 'EMAIL_EXISTS', 'Użytkownik z tym adresem e-mail już istnieje.');
        }
        jsonError(500, 'DB_ERROR', 'Nie udało się dodać użytkownika.');
    }

    jsonResponse(['id' => $id, 'ok' => true], 201);
}

if ($method === 'PUT') {
    $body = readJsonBody();
    $id = (int) ($body['id'] ?? 0);
    $role = trim((string) ($body['role'] ?? ''));
    $isActive = isset($body['is_active']) ? (bool) $body['is_active'] : true;
    $name = isset($body['name']) ? trim((string) $body['name']) : null;

    if ($id <= 0) {
        jsonError(400, 'INVALID_ID', 'Brak identyfikatora użytkownika.');
    }
    if (!in_array($role, $allowedRoles, true)) {
        jsonError(400, 'INVALID_ROLE', 'Nieprawidłowa rola użytkownika.');
    }
    if ($id === $currentUser['id'] && ($role !== 'admin' || !$isActive)) {
        jsonError(400, 'CANNOT_LOCK_SELF', 'Nie możesz odebrać sobie roli administratora ani dezaktywować własnego konta.');
    }

    $stmt = $pdo->prepare(
        'UPDATE users
         SET role = :role,
             is_active = :is_active,
             name = COALESCE(:name, name)
         WHERE id = :id'
    );
    $stmt->execute([
        ':role' => $role,
        ':is_active' => $isActive ? 1 : 0,
        ':name' => ($name !== null && $name !== '') ? $name : null,
        ':id' => $id,
    ]);

    jsonResponse(['ok' => true]);
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? (readJsonBody()['id'] ?? 0));
    if ($id <= 0) {
        jsonError(400, 'INVALID_ID', 'Brak identyfikatora użytkownika.');
    }
    if ($id === $currentUser['id']) {
        jsonError(400, 'CANNOT_DELETE_SELF', 'Nie możesz usunąć własnego konta.');
    }

    $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);

    jsonResponse(['ok' => true]);
}

jsonError(405, 'METHOD_NOT_ALLOWED', 'Niedozwolona metoda HTTP.');
