<?php
declare(strict_types=1);

/**
 * Zarządzanie slajdami (obiady_domowe, promocja, plakat).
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
$allowedTypes = ['obiady_domowe', 'promocja', 'plakat'];

try {
    if ($method === 'GET') {
        $stmt = $pdo->query(
            'SELECT id, title, type, content_json, is_active, created_at, updated_at
             FROM slides
             ORDER BY id ASC'
        );
        $slides = [];
        foreach ($stmt->fetchAll() as $r) {
            $decoded = json_decode((string) $r['content_json'], true);
            $slides[] = [
                'id' => (int) $r['id'],
                'title' => (string) $r['title'],
                'type' => (string) $r['type'],
                'content' => is_array($decoded) ? $decoded : new stdClass(),
                'is_active' => (int) $r['is_active'] === 1,
                'created_at' => (string) $r['created_at'],
                'updated_at' => (string) $r['updated_at'],
            ];
        }

        jsonResponse(['slides' => $slides]);
    }

    if ($method === 'POST') {
        $body = readJsonBody();
        $title = trim((string) ($body['title'] ?? ''));
        $type = trim((string) ($body['type'] ?? 'obiady_domowe'));
        $content = $body['content'] ?? [];
        $isActive = isset($body['is_active']) ? (bool) $body['is_active'] : true;

        if ($title === '') {
            jsonError(400, 'INVALID_TITLE', 'Nazwa slajdu jest wymagana.');
        }
        if (!in_array($type, $allowedTypes, true)) {
            jsonError(400, 'INVALID_TYPE', 'Nieprawidłowy typ slajdu.');
        }
        if (!is_array($content)) {
            jsonError(400, 'INVALID_CONTENT', 'Nieprawidłowa zawartość slajdu.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO slides (title, type, content_json, is_active)
             VALUES (:title, :type, :content_json, :is_active)'
        );
        $stmt->execute([
            ':title' => mb_substr($title, 0, 160),
            ':type' => $type,
            ':content_json' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':is_active' => $isActive ? 1 : 0,
        ]);

        jsonResponse(['id' => (int) $pdo->lastInsertId(), 'ok' => true], 201);
    }

    if ($method === 'PUT') {
        $body = readJsonBody();
        $id = (int) ($body['id'] ?? 0);
        $title = trim((string) ($body['title'] ?? ''));
        $type = trim((string) ($body['type'] ?? ''));
        $content = $body['content'] ?? null;
        $isActive = isset($body['is_active']) ? (bool) $body['is_active'] : true;

        if ($id <= 0 || $title === '' || !is_array($content)) {
            jsonError(400, 'INVALID_DATA', 'Wymagane ID, nazwa oraz zawartość slajdu.');
        }
        if ($type !== '' && !in_array($type, $allowedTypes, true)) {
            jsonError(400, 'INVALID_TYPE', 'Nieprawidłowy typ slajdu.');
        }

        if ($type !== '') {
            $stmt = $pdo->prepare(
                'UPDATE slides
                 SET title = :title,
                     type = :type,
                     content_json = :content_json,
                     is_active = :is_active
                 WHERE id = :id'
            );
            $stmt->execute([
                ':title' => mb_substr($title, 0, 160),
                ':type' => $type,
                ':content_json' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':is_active' => $isActive ? 1 : 0,
                ':id' => $id,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE slides
                 SET title = :title,
                     content_json = :content_json,
                     is_active = :is_active
                 WHERE id = :id'
            );
            $stmt->execute([
                ':title' => mb_substr($title, 0, 160),
                ':content_json' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':is_active' => $isActive ? 1 : 0,
                ':id' => $id,
            ]);
        }

        jsonResponse(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? (readJsonBody()['id'] ?? 0));
        if ($id <= 0) {
            jsonError(400, 'INVALID_ID', 'Brak ID slajdu.');
        }
        $stmt = $pdo->prepare('DELETE FROM slides WHERE id = :id');
        $stmt->execute([':id' => $id]);

        jsonResponse(['ok' => true]);
    }
} catch (PDOException $e) {
    if ($e->getCode() === '42S02') {
        jsonError(503, 'SCHEMA_MISSING', 'Tabela slides nie istnieje. Uruchom migrację database/002_menu_system.sql.');
    }
    jsonError(500, 'DB_ERROR', 'Błąd bazy danych przy obsłudze slajdów.');
}

jsonError(405, 'METHOD_NOT_ALLOWED', 'Niedozwolona metoda HTTP.');
