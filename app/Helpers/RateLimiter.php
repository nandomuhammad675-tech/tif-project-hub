<?php

namespace App\Helpers;

/**
 * Simple file-backed rate limiter (sliding window) untuk proteksi brute-force login.
 * Disimpan di storage/ratelimit dengan file locking (flock) agar aman dari race condition.
 */
class RateLimiter
{
    private static function dir(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'ratelimit';
    }

    private static function path(string $key): string
    {
        return self::dir() . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
    }

    /**
     * Cek apakah key sedang terkena batas percobaan.
     *
     * @return array{blocked: bool, retry_after: int, attempts: int}
     */
    public static function check(string $key, int $maxAttempts, int $windowSeconds): array
    {
        $file = self::path($key);
        if (!is_file($file)) {
            return ['blocked' => false, 'retry_after' => 0, 'attempts' => 0];
        }

        $now = time();
        $cutoff = $now - $windowSeconds;
        $fh = @fopen($file, 'rb');
        if (!$fh) {
            return ['blocked' => false, 'retry_after' => 0, 'attempts' => 0];
        }

        $timestamps = [];
        if (@flock($fh, LOCK_SH)) {
            $raw = stream_get_contents($fh);
            @flock($fh, LOCK_UN);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                foreach ($decoded as $ts) {
                    if (is_int($ts) && $ts > $cutoff) {
                        $timestamps[] = $ts;
                    }
                }
            }
        }
        fclose($fh);

        $count = count($timestamps);
        if ($count >= $maxAttempts) {
            $oldest = min($timestamps);
            $retryAfter = max(1, ($oldest + $windowSeconds) - $now);
            return ['blocked' => true, 'retry_after' => $retryAfter, 'attempts' => $count];
        }

        return ['blocked' => false, 'retry_after' => 0, 'attempts' => $count];
    }

    /**
     * Catat satu percobaan gagal.
     */
    public static function hit(string $key, int $windowSeconds): int
    {
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            return 0;
        }

        $file = self::path($key);
        $now = time();
        $cutoff = $now - $windowSeconds;

        $fh = @fopen($file, 'c+b');
        if (!$fh) {
            return 0;
        }

        $timestamps = [];
        if (@flock($fh, LOCK_EX)) {
            $raw = stream_get_contents($fh);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                foreach ($decoded as $ts) {
                    if (is_int($ts) && $ts > $cutoff) {
                        $timestamps[] = $ts;
                    }
                }
            }
            $timestamps[] = $now;
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, (string) json_encode($timestamps));
            fflush($fh);
            @flock($fh, LOCK_UN);
        }
        fclose($fh);

        return count($timestamps);
    }

    /**
     * Bersihkan catatan percobaan gagal (dipanggil saat login berhasil).
     */
    public static function clear(string $key): void
    {
        $file = self::path($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * Ambil alamat IP client secara aman (hanya REMOTE_ADDR agar tidak bisa dipalsukan via header X-Forwarded-For).
     */
    public static function clientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
        return $ip !== '' ? $ip : '0.0.0.0';
    }
}
