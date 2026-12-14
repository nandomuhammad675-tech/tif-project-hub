<?php

namespace App\Controllers\Api;

use App\Helpers\RateLimiter;
use App\Helpers\SecurityLogger;
use App\Models\ProjectClaim;
use App\Models\ProjectGroup;
use App\Models\Semester;
use App\Models\User;
use App\Models\WarSetting;

/**
 * Auth API Controller untuk aplikasi mobile TIF Hub.
 * Menangani login (email/NIM), profil sesi aktif, ganti password, & logout.
 */
class AuthController extends ApiController
{
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    private ?User $userModel = null;

    private function userModel(): User
    {
        return $this->userModel ??= new User();
    }

    public function login(): never
    {
        $email    = $this->bodyString('email', '');
        $password = $this->bodyRawString('password', '');

        if ($email === '' || $password === '') {
            $this->error('Email atau NIM dan password wajib diisi.', 422);
        }
        if (mb_strlen($email, 'UTF-8') > 150 || strlen($password) > 255) {
            $this->error('Email/NIM atau password salah.', 401);
        }

        // Rate limiting brute-force identik dengan web
        $ip = RateLimiter::clientIp();
        $idKey = 'api_login:id:' . $ip . '|' . mb_strtolower($email, 'UTF-8');
        $ipKey = 'api_login:ip:' . $ip;
        $window = 600;
        $idLimit = RateLimiter::check($idKey, 6, $window);
        $ipLimit = RateLimiter::check($ipKey, 20, $window);
        if ($idLimit['blocked'] || $ipLimit['blocked']) {
            $retrySec = max($idLimit['retry_after'], $ipLimit['retry_after']);
            $mins = max(1, (int) ceil($retrySec / 60));
            SecurityLogger::log('api.login_rate_limited', [
                'identifier'  => mb_strtolower($email, 'UTF-8'),
                'retry_after' => $retrySec,
            ], 'alert');
            $this->error("Terlalu banyak percobaan login gagal. Coba lagi dalam {$mins} menit.", 429, [
                'retry_after' => $retrySec,
            ]);
        }

        $userModel = $this->userModel();
        $user = str_contains($email, '@')
            ? $userModel->findByEmail(strtolower($email))
            : $userModel->findByNim($email);

        $hash = $user ? (string) ($user['password'] ?? self::DUMMY_HASH) : self::DUMMY_HASH;
        $passwordOk = $userModel->verifyPassword($password, $hash);

        if (!$user || !$passwordOk) {
            RateLimiter::hit($idKey, $window);
            RateLimiter::hit($ipKey, $window);
            SecurityLogger::log('api.login_failed', [
                'identifier' => mb_strtolower($email, 'UTF-8'),
                'reason'     => 'invalid_credentials',
            ], 'warn');
            $this->error('Email/NIM atau password salah.', 401);
        }

        if (($user['status'] ?? 'active') !== 'active') {
            RateLimiter::hit($idKey, $window);
            SecurityLogger::log('api.login_failed', [
                'identifier' => mb_strtolower($email, 'UTF-8'),
                'target_id'  => (int) $user['id'],
                'reason'     => 'inactive_account',
            ], 'warn');
            $this->error('Akun Anda tidak aktif. Hubungi administrator.', 403);
        }

        if (!in_array($user['role'] ?? '', ['mahasiswa', 'admin'], true)) {
            $this->error('Role akun tidak didukung pada aplikasi mobile.', 403);
        }

        RateLimiter::clear($idKey);

        $token = $this->issueToken($user);
        SecurityLogger::log('api.login_success', [
            'user_id' => (int) $user['id'],
            'role'    => (string) $user['role'],
        ], 'info');

        $this->ok(array_merge([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => max(300, (int) (getenv('API_TOKEN_TTL') ?: self::TOKEN_TTL_SECONDS)),
        ], $this->buildSessionSnapshot($user)), 'Login berhasil.');
    }

    public function me(): never
    {
        $user = $this->requireAuth();
        $this->ok($this->buildSessionSnapshot($user), 'Sesi aktif valid.');
    }

    public function changePassword(): never
    {
        $user = $this->requireAuth();
        $userId = (int) $user['id'];

        $rateKey = 'api_pw:' . $userId . '|' . RateLimiter::clientIp();
        $window  = 600;
        $limit   = RateLimiter::check($rateKey, 6, $window);
        if ($limit['blocked']) {
            $mins = max(1, (int) ceil($limit['retry_after'] / 60));
            SecurityLogger::log('api.password_rate_limited', ['user_id' => $userId], 'alert');
            $this->error("Terlalu banyak percobaan ganti password gagal. Coba lagi dalam {$mins} menit.", 429);
        }

        $current = $this->bodyRawString('current_password', '');
        $newPw   = $this->bodyRawString('new_password', '');
        $confirm = $this->bodyRawString('new_password_confirm', '');

        $userModel = $this->userModel();
        if ($current === '' || strlen($current) > 255 || !$userModel->verifyPassword($current, (string) $user['password'])) {
            RateLimiter::hit($rateKey, $window);
            SecurityLogger::log('api.password_change_failed', ['user_id' => $userId], 'warn');
            $this->error('Password saat ini salah.', 422);
        }
        if (mb_strlen($newPw, 'UTF-8') < 8) {
            $this->error('Password baru minimal 8 karakter.', 422);
        }
        if (strlen($newPw) > 255) {
            $this->error('Password baru maksimal 255 karakter.', 422);
        }
        if ($userModel->verifyPassword($newPw, (string) $user['password'])) {
            $this->error('Password baru tidak boleh sama dengan yang lama.', 422);
        }
        if ($newPw !== $confirm) {
            $this->error('Konfirmasi password tidak cocok.', 422);
        }

        RateLimiter::clear($rateKey);
        if (($user['role'] ?? '') === 'mahasiswa') {
            $userModel->updateStudentPassword($userId, $newPw);
        } else {
            $userModel->update($userId, [
                'password'             => $userModel->hashPassword($newPw),
                'must_change_password' => 0,
                'updated_at'           => date('Y-m-d H:i:s'),
            ]);
        }

        $fresh = $userModel->find($userId);
        if (!$fresh || !$userModel->verifyPassword($newPw, (string) $fresh['password'])) {
            $this->error('Gagal memperbarui password. Silakan coba lagi.', 500);
        }

        $this->revokeCurrentToken();
        $newToken = $this->issueToken($fresh);
        SecurityLogger::log('api.password_changed', [
            'user_id' => $userId,
            'role'    => (string) ($fresh['role'] ?? ''),
        ], 'info');

        $this->ok(array_merge([
            'token'      => $newToken,
            'token_type' => 'Bearer',
        ], $this->buildSessionSnapshot($fresh)), 'Password berhasil diperbarui.');
    }

    public function logout(): never
    {
        $user = $this->requireAuth();
        $this->revokeCurrentToken();
        SecurityLogger::log('api.logout', [
            'user_id' => (int) $user['id'],
            'role'    => (string) ($user['role'] ?? ''),
        ], 'info');
        $this->ok([], 'Logout berhasil.');
    }

    private function buildSessionSnapshot(array $user): array
    {
        $warModel = new WarSetting();
        $war = $warModel->current();
        $warActive = $warModel->isWarActive($war);
        $warStatus = $warModel->statusLabel($war);

        $activeClaim = null;
        if (($user['role'] ?? '') === 'mahasiswa') {
            $studentSemester = (new Semester())->forStudent((int) $user['id']);
            $studentSemesterId = (int) ($studentSemester['id'] ?? 0);
            $group = (new ProjectGroup())->resolveLoginGroup((int) $user['id']);
            $groupId = (int) ($group['id'] ?? 0);
            $claimRow = (new ProjectClaim())->findForStudentAndSemester((int) $user['id'], $groupId, $studentSemesterId);
            if ($claimRow) {
                $activeClaim = [
                    'id'            => (int) $claimRow['id'],
                    'project_id'    => (int) $claimRow['project_id'],
                    'project_title' => (string) ($claimRow['project_title'] ?? ''),
                    'ticket_code'   => (string) ($claimRow['ticket_code'] ?? ''),
                    'semester_name' => (string) ($claimRow['semester_name'] ?? ''),
                    'claimed_at'    => $claimRow['claimed_at'] ?? null,
                    'status'        => (string) ($claimRow['status'] ?? 'claimed'),
                ];
            }
        }

        return [
            'user'         => $this->serializeUser($user),
            'active_claim' => $activeClaim,
            'war'          => [
                'is_active'          => $warActive,
                'status'             => $warStatus,
                'active_semester_id' => !empty($war['active_semester_id']) ? (int) $war['active_semester_id'] : null,
                'semester_name'      => $war['semester_name'] ?? null,
                'starts_at'          => $war['starts_at'] ?? null,
                'ends_at'            => $war['ends_at'] ?? null,
            ],
        ];
    }
}
