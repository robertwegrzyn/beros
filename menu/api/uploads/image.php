<?php
declare(strict_types=1);

/**
 * Bezpieczny upload grafik (plakaty i zdjęcia promocyjne) — JPG, PNG, WebP.
 * POST multipart/form-data (pole: file) — wyłącznie dla admin i editor.
 */

require_once dirname(__DIR__) . '/lib/bootstrap.php';

initApi('POST, OPTIONS');
requireMethod('POST');
requireAuth(['admin', 'editor']);

if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
    jsonError(400, 'NO_FILE', 'Nie przesłano żadnego pliku.');
}

$file = $_FILES['file'];
$uploadErr = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
if ($uploadErr !== UPLOAD_ERR_OK) {
    jsonError(400, 'UPLOAD_ERROR', 'Błąd przesyłania pliku (kod ' . $uploadErr . ').');
}

$maxBytes = 10 * 1024 * 1024; // 10 MB
$size = (int) ($file['size'] ?? 0);
if ($size <= 0 || $size > $maxBytes) {
    jsonError(400, 'FILE_TOO_LARGE', 'Maksymalny rozmiar obrazka to 10 MB.');
}

$tmpPath = (string) ($file['tmp_name'] ?? '');
if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
    jsonError(400, 'INVALID_UPLOAD', 'Nieprawidłowy plik tymczasowy.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) $finfo->file($tmpPath);
$allowedMimes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

if (!isset($allowedMimes[$mime])) {
    jsonError(400, 'UNSUPPORTED_TYPE', 'Dozwolone formaty obrazków to JPG, PNG oraz WebP.');
}

$imageInfo = @getimagesize($tmpPath);
if ($imageInfo === false) {
    jsonError(400, 'INVALID_IMAGE', 'Przesłany plik nie jest poprawnym obrazkiem.');
}

$uploadsDir = dirname(__DIR__, 2) . '/uploads';
if (!is_dir($uploadsDir) && !@mkdir($uploadsDir, 0755, true)) {
    jsonError(500, 'UPLOAD_DIR_ERROR', 'Nie udało się utworzyć katalogu uploads na serwerze.');
}

// Zabezpieczenie katalogu uploads przed uruchamianiem skryptów PHP na Apache
$htaccessPath = $uploadsDir . '/.htaccess';
if (!is_file($htaccessPath)) {
    $rules = "Options -Indexes\n<FilesMatch \"\\.ph(p[0-9]?|tml|ar)$\">\n  Require all denied\n</FilesMatch>\n";
    @file_put_contents($htaccessPath, $rules);
}

$ext = $allowedMimes[$mime];
$filename = date('Ymd_His_') . bin2hex(random_bytes(8)) . '.' . $ext;
$targetPath = $uploadsDir . '/' . $filename;

if (!move_uploaded_file($tmpPath, $targetPath)) {
    jsonError(500, 'MOVE_FAILED', 'Nie udało się zapisać pliku na serwerze.');
}

jsonResponse([
    'ok' => true,
    'url' => '/beros/menu/uploads/' . $filename,
    'width' => (int) ($imageInfo[0] ?? 0),
    'height' => (int) ($imageInfo[1] ?? 0),
    'size' => $size,
], 201);
