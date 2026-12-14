<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Helpers\RateLimiter;
use App\Helpers\SecurityLogger;
use App\Models\User;
use App\Models\ProjectGroup;

/**
 * Auth Controller
 * Login, Register, Logout
 */
class AuthController extends Controller
{
    private ?User $userModel = null;
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    /**
     * Model user dibuat hanya saat benar-benar dibutuhkan (proses login).
     * Halaman login & logout tidak boleh bergantung pada koneksi database.
     */
    private function users(): User
    {
        return $this->userModel ??= new User();
    }

    /**
     * Tampilkan halaman login
     */
    public function showLogin(): void
    {
        if (Auth::check()) {
            Auth::redirectByRole();
        }

        // Halaman login tidak boleh disimpan di cache / bfcache browser.
        // Tanpa ini, tombol Back bisa menampilkan form login lama
        // padahal pengguna masih login (tidak ada request ke server).
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        $this->view('auth/login', [
            'title' => 'Login - TIF Hub',
            'csrf'  => Session::getCsrfToken(),
        ], null);
    }

    /**
     * Proses login
     */
    public function login(): void
    {
        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid. Silakan coba lagi.');
        }

        // Kolom "email" menerima email ATAU NIM (nama field tetap 'email' agar kompatibel)
        $rawEmail = $this->input('email', '');
        $rawPassword = $this->input('password', '');
        $email    = is_string($rawEmail) ? trim($rawEmail) : '';
        $password = is_string($rawPassword) ? $rawPassword : '';

        if ($email === '' || $password === '') {
            Session::flash('error', 'Email/NIM dan password wajib diisi.');
            Session::flash('old_email', $email);
            $this->redirect('/login');
        }
        if (mb_strlen($email) > 150 || strlen($password) > 255) {
            Session::flash('error', 'Email/NIM atau password salah.');
            $this->redirect('/login');
        }

        // Proteksi brute-force: batas percobaan gagal per akun+IP (6x / 10 menit) & per IP (20x / 10 menit)
        $ip = RateLimiter::clientIp();
        $idKey = 'login:id:' . $ip . '|' . mb_strtolower($email, 'UTF-8');
        $ipKey = 'login:ip:' . $ip;
        $window = 600;
        $idLimit = RateLimiter::check($idKey, 6, $window);
        $ipLimit = RateLimiter::check($ipKey, 20, $window);
        if ($idLimit['blocked'] || $ipLimit['blocked']) {
            $retrySec = max($idLimit['retry_after'], $ipLimit['retry_after']);
            $mins = max(1, (int) ceil($retrySec / 60));
            SecurityLogger::log('auth.login_rate_limited', [
                'identifier'  => mb_strtolower($email, 'UTF-8'),
                'retry_after' => $retrySec,
            ], 'alert');
            Session::flash('error', "Terlalu banyak percobaan login gagal. Coba lagi dalam {$mins} menit.");
            Session::flash('old_email', $email);
            $this->redirect('/login');
        }

        $user = strpos($email, '@') !== false
            ? $this->users()->findByEmail($email)
            : $this->users()->findByNim($email);

        // Verifikasi password sebelum cek status akun & jalankan dummy verify agar waktu respons seragam
        $hash = $user ? (string) ($user['password'] ?? self::DUMMY_HASH) : self::DUMMY_HASH;
        $passwordOk = $this->users()->verifyPassword($password, $hash);

        if (!$user || !$passwordOk) {
            RateLimiter::hit($idKey, $window);
            RateLimiter::hit($ipKey, $window);
            SecurityLogger::log('auth.login_failed', [
                'identifier' => mb_strtolower($email, 'UTF-8'),
                'reason'     => 'invalid_credentials',
            ], 'warn');
            Session::flash('error', 'Email/NIM atau password salah.');
            Session::flash('old_email', $email);
            $this->redirect('/login');
        }

        if (($user['status'] ?? 'active') !== 'active') {
            RateLimiter::hit($idKey, $window);
            SecurityLogger::log('auth.login_failed', [
                'identifier' => mb_strtolower($email, 'UTF-8'),
                'target_id'  => (int) $user['id'],
                'reason'     => 'inactive_account',
            ], 'warn');
            Session::flash('error', 'Akun Anda tidak aktif. Hubungi administrator.');
            $this->redirect('/login');
        }

        RateLimiter::clear($idKey);

        if (($user['role'] ?? '') === 'mahasiswa') {
            $group = (new ProjectGroup())->resolveLoginGroup((int) $user['id']);
            $user['group_id'] = $group ? (int) $group['id'] : null;
        }

        Auth::login($user);
        SecurityLogger::log('auth.login_success', [
            'user_id' => (int) $user['id'],
            'role'    => (string) ($user['role'] ?? ''),
        ], 'info');
        Session::flash('welcome', $user['name']);
        Auth::redirectByRole();
    }

    /**
     * Logout (wajib POST + token CSRF untuk mencegah Logout CSRF)
     */
    public function logout(): void
    {
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !$this->validateCsrf()) {
                SecurityLogger::log('auth.logout_rejected', [
                    'method' => (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
                ], 'warn');
                Session::flash('error', 'Gunakan tombol Keluar pada aplikasi untuk mengakhiri sesi.');
                Auth::redirectByRole(); // selalu exit
            }

            SecurityLogger::log('auth.logout', [
                'user_id' => Auth::id(),
                'role'    => Session::get('user_role'),
            ], 'info');
            Auth::logout();
            Session::flash('success', 'Anda berhasil logout.');
        } catch (\Throwable $e) {
            // Logout tidak boleh berhenti karena error tak terduga:
            // catat, bersihkan sesi, lalu tetap arahkan ke halaman login.
            SecurityLogger::log('auth.logout_error', [
                'error' => $e->getMessage(),
            ], 'alert');
            try {
                Auth::logout();
            } catch (\Throwable $ignored) {
            }
            if (!headers_sent()) {
                http_response_code(302);
            }
        }

        $this->redirect('/login');
    }
}