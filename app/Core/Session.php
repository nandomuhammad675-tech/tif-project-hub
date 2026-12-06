<?php

namespace App\Core;

/**
 * Session Helper
 * 
 * Wrapper sederhana untuk manajemen session PHP.
 */
class Session
{
    /**
     * Deteksi apakah request datang melalui HTTPS.
     * Header X-Forwarded-Proto hanya dipercaya jika berasal dari reverse proxy privat/lokal
     * atau TRUST_PROXY=true di .env (mencegah spoofing header over plain HTTP).
     */
    public static function isHttps(): bool
    {
        if ((!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)) {
            return true;
        }

        $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $trustProxy = getenv('TRUST_PROXY') === 'true'
            || ($remoteAddr !== '' && filter_var($remoteAddr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);

        return $trustProxy
            && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    /**
     * Mulai session jika belum dimulai
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $lifetime = max(300, (int) (getenv('SESSION_LIFETIME') ?: 7200));
            @ini_set('session.gc_maxlifetime', (string) $lifetime);
            session_start([
                'cookie_httponly'  => true,
                'cookie_secure'    => self::isHttps(),
                'cookie_samesite'  => 'Lax',
                'use_strict_mode'  => true,
                'use_only_cookies' => true,
            ]);

            // Idle session timeout sesuai SESSION_LIFETIME & batas absolut 12 jam
            $now = time();
            $maxAbsolute = max($lifetime, (int) (getenv('SESSION_MAX_LIFETIME') ?: 43200));
            $idleExpired = isset($_SESSION['_last_activity']) && ($now - (int) $_SESSION['_last_activity']) > $lifetime;
            $absExpired = isset($_SESSION['_created_at']) && ($now - (int) $_SESSION['_created_at']) > $maxAbsolute;
            if ($idleExpired || $absExpired) {
                $wasLoggedIn = isset($_SESSION['user_id']);
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['_created_at'] = $now;
                $_SESSION['_rotated_at'] = $now;
                if ($wasLoggedIn) {
                    $_SESSION['_flash_error'] = $absExpired
                        ? 'Sesi Anda telah mencapai batas waktu maksimum. Silakan login kembali.'
                        : 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.';
                }
            } else {
                if (!isset($_SESSION['_created_at'])) {
                    $_SESSION['_created_at'] = $now;
                }
                if (!isset($_SESSION['_rotated_at'])) {
                    $_SESSION['_rotated_at'] = $now;
                } elseif (isset($_SESSION['user_id']) && ($now - (int) $_SESSION['_rotated_at']) > 900) {
                    // Rotasi session ID berkala tiap 15 menit saat aktif
                    session_regenerate_id(true);
                    $_SESSION['_rotated_at'] = $now;
                }
            }
            $_SESSION['_last_activity'] = $now;
        }
    }

    /**
     * Set nilai session
     */
    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * Ambil nilai session
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Cek apakah key ada di session
     */
    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    /**
     * Hapus key dari session
     */
    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * Hapus seluruh session
     */
    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
    }

    /**
     * Flash message (muncul sekali lalu hilang)
     */
    public static function flash(string $key, mixed $value = null): mixed
    {
        if ($value !== null) {
            self::set('_flash_' . $key, $value);
            return null;
        }

        $value = self::get('_flash_' . $key);
        self::remove('_flash_' . $key);
        return $value;
    }

    /**
     * Generate & store CSRF token
     */
    public static function generateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        self::set('_csrf_token', $token);
        return $token;
    }

    /**
     * Ambil CSRF token yang ada (atau generate baru)
     */
    public static function getCsrfToken(): string
    {
        if (!self::has('_csrf_token')) {
            return self::generateCsrfToken();
        }
        return self::get('_csrf_token');
    }

    /**
     * Validasi CSRF token
     */
    public static function validateCsrfToken(?string $token): bool
    {
        $sessionToken = self::get('_csrf_token');
        if (!$sessionToken || !$token) {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }
}
