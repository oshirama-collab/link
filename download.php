<?php
require __DIR__ . '/db.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM files WHERE id = :id');
$stmt->execute([':id' => $id]);
$file = $stmt->fetch();

if (!$file || ((int) $file['is_visible'] !== 1 && !is_admin())) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$path = FILES_DIR . DIRECTORY_SEPARATOR . basename((string) $file['stored_name']);
if (!is_file($path)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$name = str_replace(["\r", "\n", '"', '\\'], '', basename((string) $file['original_name']));
if ($name === '') {
    $name = 'berkas';
}

$fallback = preg_replace('/[^\x20-\x7E]/', '_', $name);
if ($fallback === '' || $fallback === null) {
    $fallback = 'berkas';
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');

readfile($path);
exit;
