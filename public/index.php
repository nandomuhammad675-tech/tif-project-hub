<?php

/**
 * TIF Hub - Front Controller
 */

declare(strict_types=1);

// Load .env
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Jakarta');

// Nonce unik per-request untuk Content-Security-Policy ketat (tanpa script-src 'unsafe-inline')
$cspNonce = base64_encode(random_bytes(16));
if (!defined('CSP_NONCE')) {
    define('CSP_NONCE', $cspNonce);
}

// HTTP Security Headers (Clickjacking, MIME sniffing, Referrer, CSP ketat dengan nonce, hapus header versi PHP)
if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$cspNonce}'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob:; connect-src 'self'; object-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $trustProxy = getenv('TRUST_PROXY') === 'true'
        || ($remoteAddr !== '' && filter_var($remoteAddr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || ($trustProxy && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

if (getenv('APP_DEBUG') === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Penanganan error global: tidak ada lagi halaman putih kosong
set_exception_handler(function (Throwable $e): void {
    error_log('[TIF Hub] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
    }

    $debug = getenv('APP_DEBUG') === 'true';
    $msg = $e->getMessage();
    $hint = '';
    if ($e instanceof PDOException && stripos($msg, 'project_images') !== false) {
        $hint = 'Tabel galeri foto belum ada. Jalankan database/add_project_images.sql (atau import ulang migrations.sql).';
    } elseif ($e instanceof PDOException && stripos($msg, 'thumbnail') !== false) {
        $hint = 'Kolom projects.thumbnail belum ada. Import ulang database/migrations.sql.';
    } elseif ($e instanceof PDOException
        && (in_array(($e->errorInfo[0] ?? $e->getCode()), ['42S02', '42S22'], true)
            || in_array((int) ($e->errorInfo[1] ?? 0), [1054, 1146], true))) {
        $hint = 'Struktur database belum sesuai dengan versi aplikasi. Periksa migrasi yang belum diterapkan.';
    } elseif ($e instanceof PDOException) {
        $hint = 'Operasi database gagal. Periksa konfigurasi dan log aplikasi.';
    }

    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Terjadi kesalahan - TIF Hub</title>'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">'
        . '<style>body{font-family:"Plus Jakarta Sans","Segoe UI",system-ui,-apple-system,sans-serif;background:#f1f5f9;color:#0f172a;margin:0;display:grid;place-items:center;min-height:100vh;padding:1rem}'
        . '.box{background:#fff;border-radius:16px;padding:2rem;max-width:640px;box-shadow:0 10px 30px rgba(0,0,0,.08)}'
        . 'h1{margin:0 0 .5rem;font-size:1.4rem}p{color:#475569;line-height:1.6}'
        . 'pre{background:#0f172a;color:#e2e8f0;padding:1rem;border-radius:10px;overflow:auto;font-family:inherit;font-size:.8rem;white-space:pre-wrap}'
        . 'a{color:#037992;font-weight:600}</style></head><body><div class="box"><h1>Ups, terjadi kesalahan</h1>'
        . '<p>' . htmlspecialchars($hint ?: 'Halaman tidak dapat ditampilkan saat ini. Silakan coba lagi.', ENT_QUOTES, 'UTF-8') . '</p>';
    if ($debug) {
        echo '<pre>' . htmlspecialchars(get_class($e) . ': ' . $msg . "\n" . $e->getFile() . ':' . $e->getLine(), ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    echo '<p><a href="/">← Kembali ke beranda</a></p></div></body></html>';
});

// Composer autoload (PhpSpreadsheet untuk impor Excel)
$composerAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require $composerAutoload;
}

// Autoloader
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';
    if (!str_starts_with($class, $prefix)) return;
    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) require $file;
});

// Helpers
require dirname(__DIR__) . '/app/Helpers/helpers.php';

// Session
\App\Core\Session::start();

// Router
$router = new \App\Core\Router();
require dirname(__DIR__) . '/routes/web.php';
$router->dispatch();
