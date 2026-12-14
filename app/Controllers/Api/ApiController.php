<?php

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Helpers\ImageUploader;
use App\Helpers\RateLimiter;
use App\Helpers\SecurityLogger;
use App\Models\AcademicPeriod;
use App\Models\ProjectGroup;
use App\Models\Semester;
use App\Models\User;

/**
 * Base Controller untuk seluruh endpoint REST API mobile (/api.php).
 *
 * Menggunakan autentikasi stateless HMAC-SHA256 Bearer Token dengan:
 * - Secret key dari APP_KEY di .env
 * - Verifikasi password signature (token lama otomatis gugur saat password diubah/direset)
 * - Revocation store berbasis file untuk logout instan tanpa perlu tabel DB baru
 */
abstract class ApiController
{
    protected const TOKEN_TTL_SECONDS = 604800; // 7 hari
    private const REVOKED_FILE = 'revoked_tokens.json';

    private ?array $authUser = null;
    private ?array $tokenPayload = null;
    private ?array $jsonBodyCache = null;

    protected function json(array $data, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header('Pragma: no-cache');
        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        exit;
    }

    protected function error(string $message, int $statusCode = 400, array $extra = []): never
    {
        $this->json(array_merge([
            'success' => false,
            'message' => $message,
        ], $extra), $statusCode);
    }

    protected function ok(array $payload = [], string $message = 'OK', int $statusCode = 200): never
    {
        $this->json(array_merge([
            'success' => true,
            'message' => $message,
        ], $payload), $statusCode);
    }

    /**
     * Ambil secret key dari .env (wajib minimal 32 karakter).
     */
    private function appSecret(): string
    {
        $secret = trim((string) (getenv('APP_KEY') ?: ($_ENV['APP_KEY'] ?? '')));
        if (strlen($secret) < 32) {
            throw new \RuntimeException('APP_KEY belum dikonfigurasi dengan aman di .env.');
        }
        return $secret;
    }

    private static function base64UrlEncode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $encoded): ?string
    {
        $pad = strlen($encoded) % 4;
        if ($pad > 0) {
            $encoded .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);
        return is_string($decoded) ? $decoded : null;
    }

    protected function issueToken(array $user): string
    {
        $now = time();
        $ttl = max(300, (int) (getenv('API_TOKEN_TTL') ?: self::TOKEN_TTL_SECONDS));
        $payload = [
            'iss'  => 'tif-hub-api',
            'sub'  => (int) $user['id'],
            'role' => (string) ($user['role'] ?? 'mahasiswa'),
            'pw'   => substr(Auth::passwordSignature((string) ($user['password'] ?? '')), 0, 24),
            'jti'  => bin2hex(random_bytes(16)),
            'iat'  => $now,
            'exp'  => $now + $ttl,
        ];

        $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if (!is_string($payloadJson)) {
            throw new \RuntimeException('Gagal menyusun token autentikasi.');
        }

        $body = self::base64UrlEncode($payloadJson);
        $sig = self::base64UrlEncode(hash_hmac('sha256', 'v1.' . $body, $this->appSecret(), true));
        return 'v1.' . $body . '.' . $sig;
    }

    private function extractBearerToken(): ?string
    {
        $candidates = [
            $_SERVER['HTTP_AUTHORIZATION'] ?? null,
            $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null,
        ];

        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $k => $v) {
                    if (strcasecmp((string) $k, 'Authorization') === 0) {
                        $candidates[] = $v;
                    }
                }
            }
        }

        foreach ($candidates as $header) {
            if (!is_string($header)) {
                continue;
            }
            if (preg_match('/^\s*Bearer\s+([A-Za-z0-9._-]+)\s*$/i', $header, $m)) {
                return $m[1];
            }
        }
        return null;
    }

    private function verifyTokenString(string $token): ?array
    {
        if (strlen($token) > 2048 || !preg_match('/^v1\.([A-Za-z0-9_-]+)\.([A-Za-z0-9_-]+)$/', $token, $m)) {
            return null;
        }

        $bodyB64 = $m[1];
        $sigB64  = $m[2];
        $expectedSig = self::base64UrlEncode(
            hash_hmac('sha256', 'v1.' . $bodyB64, $this->appSecret(), true)
        );
        if (!hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $json = self::base64UrlDecode($bodyB64);
        if ($json === null) {
            return null;
        }
        $payload = json_decode($json, true);
        if (!is_array($payload)) {
            return null;
        }

        $now = time();
        $iat = (int) ($payload['iat'] ?? 0);
        $exp = (int) ($payload['exp'] ?? 0);
        if (($payload['iss'] ?? '') !== 'tif-hub-api'
            || (int) ($payload['sub'] ?? 0) <= 0
            || $iat <= 0
            || $iat > ($now + 60)
            || $exp <= $now
            || ($exp - $iat) > (86400 * 31)
            || empty($payload['jti'])
            || !is_string($payload['jti'])
            || empty($payload['pw'])
            || !is_string($payload['pw'])) {
            return null;
        }

        if ($this->isTokenRevoked($payload['jti'])) {
            return null;
        }

        return $payload;
    }

    private function revokedStorePath(): string
    {
        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tokens' . DIRECTORY_SEPARATOR . self::REVOKED_FILE;
    }

    private function ensureRevokedDir(string $dir): void
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $ht = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_dir($dir) && !is_file($ht)) {
            @file_put_contents($ht, "Options -Indexes\nRequire all denied\n", LOCK_EX);
        }
    }

    private function isTokenRevoked(string $jti): bool
    {
        $path = $this->revokedStorePath();
        if (!is_file($path)) {
            return false;
        }

        $key = hash('sha256', $jti);
        $fh = @fopen($path, 'rb');
        if (!$fh) {
            return false;
        }
        $revoked = false;
        if (@flock($fh, LOCK_SH)) {
            $raw = stream_get_contents($fh);
            @flock($fh, LOCK_UN);
            $map = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($map) && isset($map[$key]) && (int) $map[$key] > time()) {
                $revoked = true;
            }
        }
        fclose($fh);
        return $revoked;
    }

    protected function revokeCurrentToken(): void
    {
        if (!$this->tokenPayload || empty($this->tokenPayload['jti'])) {
            return;
        }
        $this->revokeTokenJti(
            (string) $this->tokenPayload['jti'],
            (int) ($this->tokenPayload['exp'] ?? (time() + self::TOKEN_TTL_SECONDS))
        );
    }

    protected function revokeTokenJti(string $jti, int $exp): void
    {
        $path = $this->revokedStorePath();
        $this->ensureRevokedDir(dirname($path));

        $fh = @fopen($path, 'c+b');
        if (!$fh) {
            return;
        }
        if (@flock($fh, LOCK_EX)) {
            $raw = stream_get_contents($fh);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            $now = time();
            $map = [];
            if (is_array($decoded)) {
                foreach ($decoded as $k => $ts) {
                    if (is_string($k) && (int) $ts > $now) {
                        $map[$k] = (int) $ts;
                    }
                }
            }
            $map[hash('sha256', $jti)] = max($now + 60, $exp);
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, (string) json_encode($map));
            fflush($fh);
            @flock($fh, LOCK_UN);
        }
        fclose($fh);
    }

    /**
     * Pastikan request memiliki Bearer token yang sah dan akun masih aktif.
     */
    protected function requireAuth(): array
    {
        if ($this->authUser !== null) {
            return $this->authUser;
        }

        $token = $this->extractBearerToken();
        if ($token === null) {
            $this->error('Autentikasi diperlukan. Silakan login kembali.', 401);
        }

        $payload = $this->verifyTokenString($token);
        if ($payload === null) {
            SecurityLogger::log('api.token_invalid', ['ip' => RateLimiter::clientIp()], 'warn');
            $this->error('Sesi login tidak valid atau telah berakhir. Silakan login kembali.', 401);
        }

        $user = (new User())->find((int) $payload['sub']);
        if (!$user
            || ($user['status'] ?? '') !== 'active'
            || !in_array($user['role'] ?? '', ['mahasiswa', 'admin'], true)
            || ($user['role'] ?? '') !== ($payload['role'] ?? '')) {
            $this->error('Akun tidak lagi aktif atau tidak memiliki akses.', 401);
        }

        $currentPwSig = substr(Auth::passwordSignature((string) ($user['password'] ?? '')), 0, 24);
        if (!hash_equals($currentPwSig, (string) $payload['pw'])) {
            SecurityLogger::log('api.token_pw_mismatch', ['user_id' => (int) $user['id']], 'warn');
            $this->error('Password akun telah berubah. Silakan login kembali.', 401);
        }

        (new AcademicPeriod())->current();
        if (($user['role'] ?? '') === 'mahasiswa') {
            $user = (new User())->find((int) $user['id']) ?: $user;
        }

        $this->tokenPayload = $payload;
        $this->authUser = $user;
        return $this->authUser;
    }

    protected function authUser(): ?array
    {
        return $this->authUser;
    }

    protected function authTokenPayload(): ?array
    {
        return $this->tokenPayload;
    }

    /**
     * Format data pengguna untuk respons JSON API (tanpa hash password).
     */
    protected function serializeUser(array $user): array
    {
        $isStudent = ($user['role'] ?? '') === 'mahasiswa';
        $studentSemester = $isStudent ? (new Semester())->forStudent((int) $user['id']) : null;
        $group = $isStudent ? (new ProjectGroup())->resolveLoginGroup((int) $user['id']) : null;

        return [
            'id'                   => (int) $user['id'],
            'nim'                  => isset($user['nim']) && $user['nim'] !== '' ? (string) $user['nim'] : null,
            'name'                 => (string) ($user['name'] ?? ''),
            'email'                => (string) ($user['email'] ?? ''),
            'role'                 => (string) ($user['role'] ?? 'mahasiswa'),
            'class'                => isset($user['class']) && $user['class'] !== '' ? (string) $user['class'] : null,
            'program'              => isset($user['program']) && $user['program'] !== '' ? (string) $user['program'] : null,
            'admission_year'       => !empty($user['admission_year']) ? (int) $user['admission_year'] : null,
            'semester_number'      => isset($studentSemester['number']) ? (int) $studentSemester['number'] : null,
            'semester_id'          => !empty($studentSemester['id']) ? (int) $studentSemester['id'] : null,
            'semester_label'       => $studentSemester['name'] ?? ($isStudent ? null : 'Administrator'),
            'semester_status'      => $studentSemester['status'] ?? null,
            'avatar_url'           => ImageUploader::avatarUrl($user['avatar'] ?? null),
            'group_id'             => $group ? (int) $group['id'] : null,
            'group_name'           => $group ? (string) $group['name'] : null,
            'must_change_password' => !empty($user['must_change_password']),
        ];
    }

    protected function body(): array
    {
        if ($this->jsonBodyCache !== null) {
            return $this->jsonBodyCache;
        }

        $raw = file_get_contents('php://input', false, null, 0, 65536);
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                $this->error('Format JSON request tidak valid.', 400);
            }
            return $this->jsonBodyCache = $decoded;
        }

        return $this->jsonBodyCache = is_array($_POST) ? $_POST : [];
    }

    protected function bodyString(string $key, string $default = ''): string
    {
        $val = $this->body()[$key] ?? $default;
        return is_scalar($val) ? trim((string) $val) : $default;
    }

    protected function bodyRawString(string $key, string $default = ''): string
    {
        $val = $this->body()[$key] ?? $default;
        return is_string($val) ? $val : $default;
    }

    protected function queryString(string $key, string $default = ''): string
    {
        $val = $_GET[$key] ?? $default;
        return is_scalar($val) ? trim((string) $val) : $default;
    }

    protected function queryInt(string $key, int $default = 0): int
    {
        $val = $_GET[$key] ?? $default;
        return is_scalar($val) ? (int) $val : $default;
    }
}
