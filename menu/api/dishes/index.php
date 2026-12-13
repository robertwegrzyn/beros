<?php
declare(strict_types=1);

/**
 * Katalog zapisanych dań (biblioteka do wyboru 1 kliknięciem).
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
$allowedCategories = ['danie_glowne', 'zupa', 'dowolne'];

try {
    if ($method === 'GET') {
        $stmt = $pdo->query(
            'SELECT id, category, name, subtitle, default_price, is_wege, updated_at
             FROM dishes_catalog
             ORDER BY category ASC, name ASC'
        );
        $dishes = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'category' => (string) $r['category'],
            'name' => (string) $r['name'],
            'subtitle' => $r['subtitle'] !== null ? (string) $r['subtitle'] : '',
            'default_price' => (string) $r['default_price'],
            'is_wege' => (int) $r['is_wege'] === 1,
            'updated_at' => (string) $r['updated_at'],
        ], $stmt->fetchAll());

        jsonResponse(['dishes' => $dishes]);
    }

    if ($method === 'POST') {
        $body = readJsonBody();
        $name = trim((string) ($body['name'] ?? ''));
        $subtitle = trim((string) ($body['subtitle'] ?? ''));
        $price = trim((string) ($body['default_price'] ?? ''));
        $category = trim((string) ($body['category'] ?? 'danie_glowne'));
        $isWege = !empty($body['is_wege']);

        if ($name === '') {
            jsonError(400, 'INVALID_NAME', 'Nazwa dania jest wymagana.');
        }
        if (!in_array($category, $allowedCategories, true)) {
            $category = 'danie_glowne';
        }

        $stmt = $pdo->prepare(
            'INSERT INTO dishes_catalog (category, name, subtitle, default_price, is_wege)
             VALUES (:category, :name, :subtitle, :default_price, :is_wege)'
        );
        $stmt->execute([
            ':category' => $category,
            ':name' => mb_substr($name, 0, 255),
            ':subtitle' => $subtitle !== '' ? mb_substr($subtitle, 0, 255) : null,
            ':default_price' => mb_substr($price, 0, 32),
            ':is_wege' => $isWege ? 1 : 0,
        ]);

        jsonResponse(['id' => (int) $pdo->lastInsertId(), 'ok' => true], 201);
    }

    if ($method === 'PUT') {
        $body = readJsonBody();
        $id = (int) ($body['id'] ?? 0);
        $name = trim((string) ($body['name'] ?? ''));
        $subtitle = trim((string) ($body['subtitle'] ?? ''));
        $price = trim((string) ($body['default_price'] ?? ''));
        $category = trim((string) ($body['category'] ?? 'danie_glowne'));
        $isWege = !empty($body['is_wege']);

        if ($id <= 0 || $name === '') {
            jsonError(400, 'INVALID_DATA', 'Wymagane ID oraz nazwa dania.');
        }
        if (!in_array($category, $allowedCategories, true)) {
            $category = 'danie_glowne';
        }

        $stmt = $pdo->prepare(
            'UPDATE dishes_catalog
             SET category = :category,
                 name = :name,
                 subtitle = :subtitle,
                 default_price = :default_price,
                 is_wege = :is_wege
             WHERE id = :id'
        );
        $stmt->execute([
            ':category' => $category,
            ':name' => mb_substr($name, 0, 255),
            ':subtitle' => $subtitle !== '' ? mb_substr($subtitle, 0, 255) : null,
            ':default_price' => mb_substr($price, 0, 32),
            ':is_wege' => $isWege ? 1 : 0,
            ':id' => $id,
        ]);

        jsonResponse(['ok' => true]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? (readJsonBody()['id'] ?? 0));
        if ($id <= 0) {
            jsonError(400, 'INVALID_ID', 'Brak ID dania.');
        }
        $stmt = $pdo->prepare('DELETE FROM dishes_catalog WHERE id = :id');
        $stmt->execute([':id' => $id]);

        jsonResponse(['ok' => true]);
    }
} catch (PDOException $e) {
    if ($e->getCode() === '42S02') {
        jsonError(503, 'SCHEMA_MISSING', 'Tabela dishes_catalog nie istnieje. Uruchom migrację database/002_menu_system.sql.');
    }
    jsonError(500, 'DB_ERROR', 'Błąd bazy danych przy obsłudze katalogu dań.');
}

jsonError(405, 'METHOD_NOT_ALLOWED', 'Niedozwolona metoda HTTP.');
