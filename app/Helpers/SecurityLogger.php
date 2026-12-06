<?php

namespace App\Helpers;

use App\Core\Session;

/**
 * Audit Log Keamanan (NDJSON terstruktur di storage/logs/security.log).
 *
 * Mencatat peristiwa autentikasi & aksi sensitif Admin/Mahasiswa tanpa mengubah
 * skema database. Dilindungi storage/.htaccess & storage/logs/.htaccess,
 * rotasi otomatis per 5 MB, dan gagal-aman (tidak pernah memutus request utama).
 */
class SecurityLogger
{
    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB per file log
    private const MAX_FILES = 5;
    private const REDACTED_KEYS = ['password', 'new_password', 'current_password', 'token', '_token', 'csrf', 'secret'];

    public static function logDir(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
    }

    public static function logPath(): string
    {
        return self::logDir() . DIRECTORY_SEPARATOR . 'security.log';
    }

    /**
     * Catat satu event keamanan.
     *
     * @param string               $event    Nama event, mis. 'auth.login_failed', 'security.csrf_failed'
     * @param array<string, mixed> $meta     Metadata tambahan (tanpa password/token mentah)
     * @param string               $severity 'info' | 'warn' | 'alert'
     */
    public static function log(string $event, array $meta = [], string $severity = 'info'): void
    {
        try {
            $dir = self::logDir();
            if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
                return;
            }
            self::ensureHtaccess($dir);

            $file = self::logPath();
            self::rotateIfNeeded($file);

            $actorId = null;
            $actorRole = null;
            if (session_status() === PHP_SESSION_ACTIVE) {
                $actorId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
                $actorRole = isset($_SESSION['user_role']) ? (string) $_SESSION['user_role'] : null;
            }

            $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
            $path = parse_url($rawUri, PHP_URL_PATH);
            $ua = trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
            if (strlen($ua) > 180) {
                $ua = substr($ua, 0, 180);
            }

            $entry = [
                'ts'         => date('c'),
                'event'      => self::cleanString($event, 80),
                'severity'   => in_array($severity, ['info', 'warn', 'alert'], true) ? $severity : 'info',
                'ip'         => RateLimiter::clientIp(),
                'method'     => self::cleanString((string) ($_SERVER['REQUEST_METHOD'] ?? 'CLI'), 12),
                'path'       => self::cleanString(is_string($path) ? $path : '', 180),
                'actor_id'   => $actorId,
                'actor_role' => $actorRole,
                'ua'         => self::cleanString($ua, 180),
                'meta'       => self::sanitizeMeta($meta),
            ];

            $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($line === false) {
                return;
            }

            $fh = @fopen($file, 'ab');
            if (!$fh) {
                return;
            }
            if (@flock($fh, LOCK_EX)) {
                fwrite($fh, $line . "\n");
                fflush($fh);
                @flock($fh, LOCK_UN);
            }
            fclose($fh);
            @chmod($file, 0640);
        } catch (\Throwable $e) {
            // Jangan pernah mengganggu alur request pengguna
        }
    }

    private static function ensureHtaccess(string $dir): void
    {
        $ht = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Options -Indexes\nRequire all denied\n", LOCK_EX);
        }
    }

    private static function rotateIfNeeded(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        clearstatcache(true, $file);
        $size = @filesize($file);
        if ($size === false || $size < self::MAX_BYTES) {
            return;
        }

        for ($i = self::MAX_FILES - 1; $i >= 1; $i--) {
            $src = $file . '.' . $i;
            $dst = $file . '.' . ($i + 1);
            if (is_file($src)) {
                @rename($src, $dst);
            }
        }
        @rename($file, $file . '.1');
    }

    private static function cleanString(string $value, int $maxLen = 200): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]+/', ' ', trim($value)) ?? '';
        if (mb_strlen($clean, 'UTF-8') > $maxLen) {
            $clean = mb_substr($clean, 0, $maxLen, 'UTF-8');
        }
        return $clean;
    }

    private static function sanitizeMeta(array $meta, int $depth = 0): array
    {
        if ($depth > 3) {
            return [];
        }
        $out = [];
        foreach ($meta as $k => $v) {
            $key = self::cleanString((string) $k, 60);
            $lower = strtolower($key);
            foreach (self::REDACTED_KEYS as $secretKey) {
                if (str_contains($lower, $secretKey)) {
                    $out[$key] = '[REDACTED]';
                    continue 2;
                }
            }
            if (is_string($v)) {
                $out[$key] = self::cleanString($v, 200);
            } elseif (is_int($v) || is_float($v) || is_bool($v) || $v === null) {
                $out[$key] = $v;
            } elseif (is_array($v)) {
                $out[$key] = self::sanitizeMeta($v, $depth + 1);
            } else {
                $out[$key] = self::cleanString((string) $v, 100);
            }
        }
        return $out;
    }
}
