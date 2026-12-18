<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const ADMIN_USERNAME = 'unser';
const ADMIN_PASSWORD_HASH = '$2y$10$l2MGebo54rXfi9wuKNZhA.WlpOl3j.M0PSr9BYuoo87qOZ.NzQyCm';
const MAX_UPLOAD_BYTES = 200 * 1024 * 1024;
const FILES_DIR = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'files';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dataDir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0775, true);
    }

    $pdo = new PDO('sqlite:' . $dataDir . DIRECTORY_SEPARATOR . 'links.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS links (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            url TEXT NOT NULL,
            is_visible INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\', \'localtime\'))
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS files (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            original_name TEXT NOT NULL,
            stored_name TEXT NOT NULL,
            mime_type TEXT NOT NULL,
            size INTEGER NOT NULL,
            is_visible INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\', \'localtime\'))
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS notes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            content TEXT NOT NULL,
            is_public INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\', \'localtime\')),
            updated_at TEXT
        )'
    );

    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function asset(string $path): string
{
    $file = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    $version = is_file($file) ? (int) filemtime($file) : 1;

    return $path . '?v=' . $version;
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function is_admin(): bool
{
    return !empty($_SESSION['admin_logged_in']);
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('login');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Sesi tidak valid. Silakan muat ulang halaman.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

function normalize_url(string $url): string
{
    $url = trim($url);

    if ($url !== '' && !preg_match('~^[a-z][a-z0-9+.-]*://~i', $url)) {
        $url = 'https://' . $url;
    }

    return $url;
}

function validate_link_input(array $input): array
{
    $title = trim((string) ($input['title'] ?? ''));
    $url = normalize_url((string) ($input['url'] ?? ''));
    $errors = [];

    if ($title === '') {
        $errors[] = 'Judul wajib diisi.';
    } elseif (mb_strlen($title) > 120) {
        $errors[] = 'Judul maksimal 120 karakter.';
    }

    if ($url === '') {
        $errors[] = 'URL wajib diisi.';
    } elseif (mb_strlen($url) > 2048) {
        $errors[] = 'URL terlalu panjang.';
    } elseif (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $url)) {
        $errors[] = 'URL tidak valid. Gunakan alamat seperti https://contoh.com.';
    }

    return ['title' => $title, 'url' => $url, 'errors' => $errors];
}

function validate_note_input(array $input): array
{
    $title = trim((string) ($input['title'] ?? ''));
    $content = trim((string) ($input['content'] ?? ''));
    $isPublic = !empty($input['is_public']);
    $errors = [];

    if ($title === '') {
        $errors[] = 'Judul catatan wajib diisi.';
    } elseif (mb_strlen($title) > 120) {
        $errors[] = 'Judul catatan maksimal 120 karakter.';
    }

    if ($content === '') {
        $errors[] = 'Isi catatan wajib diisi.';
    } elseif (mb_strlen($content) > 20000) {
        $errors[] = 'Isi catatan maksimal 20.000 karakter.';
    }

    return ['title' => $title, 'content' => $content, 'is_public' => $isPublic, 'errors' => $errors];
}

function format_file_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0, ',', '.') . ' KB';
    }

    return $bytes . ' B';
}

function file_extension(string $name): string
{
    $extension = pathinfo($name, PATHINFO_EXTENSION);

    return $extension !== '' ? strtoupper(substr($extension, 0, 8)) : 'FILE';
}

function upload_error_message(int $code): string
{
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'Ukuran berkas melebihi batas maksimal 200 MB.';
        case UPLOAD_ERR_PARTIAL:
            return 'Berkas hanya terunggah sebagian. Silakan coba lagi.';
        case UPLOAD_ERR_NO_TMP_DIR:
        case UPLOAD_ERR_CANT_WRITE:
            return 'Server tidak dapat menyimpan berkas. Silakan hubungi pengelola server.';
        case UPLOAD_ERR_EXTENSION:
            return 'Unggahan berkas dihentikan oleh server.';
        default:
            return 'Berkas gagal diunggah. Silakan coba lagi.';
    }
}

function format_date_id(string $datetime, bool $withTime = false): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $formatted = date('d', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);

    if ($withTime) {
        $formatted .= ', ' . date('H:i', $timestamp);
    }

    return $formatted;
}
