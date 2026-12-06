<?php

namespace App\Core;

/**
 * Authentication & Authorization
 * 
 * Menangani login, logout, dan pengecekan role.
 */
class Auth
{
    /**
     * Cek apakah user sedang login
     */
    public static function check(): bool
    {
        return Session::has('user_id');
    }

    /**
     * Ambil data user yang sedang login
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        // Foto profil dimuat sekali dari database lalu disimpan di session
        if (!Session::has('user_avatar')) {
            $avatar = '';
            try {
                $row = (new \App\Models\User())->find((int) Session::get('user_id'));
                $avatar = (string) ($row['avatar'] ?? '');
            } catch (\Throwable $e) {
                // abaikan: tampilkan inisial saja
            }
            Session::set('user_avatar', $avatar);
        }

        $semester = null;
        if (self::isStudent()) {
            $semester = (new \App\Models\Semester())->forStudent((int) Session::get('user_id'));
        }

        return [
            'id'       => Session::get('user_id'),
            'nim'      => Session::get('user_nim'),
            'name'     => Session::get('user_name'),
            'email'    => Session::get('user_email'),
            'role'     => Session::get('user_role'),
            'class'    => Session::get('user_class'),
            'must_change_password' => (bool) Session::get('must_change_password', false),
            'semester' => $semester !== null && array_key_exists('number', $semester)
                ? $semester['number']
                : (self::isStudent() ? null : Session::get('user_semester')),
            'semester_label' => $semester['name'] ?? null,
            'avatar'   => Session::get('user_avatar') ?: null,
            'group_id' => Session::get('group_id'),
        ];
    }

    /**
     * Ambil ID user yang login
     */
    public static function id(): ?int
    {
        return Session::get('user_id');
    }

    public static function groupId(): ?int
    {
        $groupId = Session::get('group_id');
        return $groupId === null ? null : (int) $groupId;
    }

    /**
     * Cek apakah user memiliki role tertentu
     */
    public static function hasRole(string $role): bool
    {
        return self::check() && Session::get('user_role') === $role;
    }

    /**
     * Cek apakah user adalah admin
     */
    public static function isAdmin(): bool
    {
        return self::hasRole('admin');
    }

    /**
     * Cek apakah user adalah mahasiswa
     */
    public static function isStudent(): bool
    {
        return self::hasRole('mahasiswa');
    }

    public static function passwordSignature(?string $passwordHash): string
    {
        return hash('sha256', (string) ($passwordHash ?? ''));
    }

    public static function refreshPasswordSignature(?string $passwordHash): void
    {
        Session::set('_pw_sig', self::passwordSignature($passwordHash));
    }

    /**
     * Login user (simpan ke session)
     */
    public static function login(array $user): void
    {
        Session::remove('user_id');
        Session::remove('group_id');
        Session::remove('user_nim');
        Session::remove('user_name');
        Session::remove('user_email');
        Session::remove('user_role');
        Session::remove('user_class');
        Session::remove('user_semester');
        Session::remove('user_avatar');
        Session::remove('must_change_password');
        Session::remove('_pw_sig');
        Session::set('user_id', $user['id']);
        if (($user['role'] ?? '') === 'mahasiswa' && !empty($user['group_id'])) {
            Session::set('group_id', (int) $user['group_id']);
        }
        Session::set('user_nim', $user['nim'] ?? null);
        Session::set('user_name', $user['name']);
        Session::set('user_email', $user['email']);
        Session::set('user_role', $user['role']);
        Session::set('user_class', $user['class'] ?? null);
        Session::set('user_semester', $user['semester'] ?? null);
        Session::set('must_change_password', !empty($user['must_change_password']));
        if (array_key_exists('password', $user)) {
            Session::set('_pw_sig', self::passwordSignature((string) $user['password']));
        }

        // Regenerasi session ID & rotasi token CSRF untuk mencegah session fixation / CSRF replay
        session_regenerate_id(true);
        Session::generateCsrfToken();
    }

    /**
     * Logout user
     */
    public static function logout(): void
    {
        Session::destroy();
    }

    /**
     * Middleware: wajib login
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            Session::flash('error', 'Silakan login terlebih dahulu.');
            header('Location: /login');
            exit;
        }
    }

    /**
     * Middleware: wajib role admin
     */
    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            Session::flash('error', 'Anda tidak memiliki akses ke halaman ini.');
            header('Location: /');
            exit;
        }

        $user = (new \App\Models\User())->find((int) Session::get('user_id'));
        $storedSig = Session::get('_pw_sig');
        $currentSig = $user ? self::passwordSignature((string) ($user['password'] ?? '')) : '';
        $sigMismatch = is_string($storedSig) && $storedSig !== '' && !hash_equals($storedSig, $currentSig);
        if (!$user || ($user['role'] ?? '') !== 'admin' || ($user['status'] ?? 'active') !== 'active' || $sigMismatch) {
            \App\Helpers\SecurityLogger::log('auth.session_invalidated', [
                'scope'  => 'admin',
                'reason' => $sigMismatch ? 'password_changed' : 'account_invalid',
            ], 'warn');
            self::logout();
            Session::flash('error', 'Sesi akun administrator tidak lagi valid. Silakan login kembali.');
            header('Location: /login');
            exit;
        }
        if (!is_string($storedSig) || $storedSig === '') {
            Session::set('_pw_sig', $currentSig);
        }

        if (!headers_sent()) {
            header('Cache-Control: private, no-store, max-age=0');
            header('Pragma: no-cache');
        }
    }

    /**
     * Middleware: wajib role mahasiswa
     */
    public static function requireStudent(): void
    {
        self::requireLogin();
        if (!self::isStudent()) {
            Session::flash('error', 'Anda tidak memiliki akses ke halaman ini.');
            header('Location: /admin');
            exit;
        }

        $user = (new \App\Models\User())->find((int) Session::get('user_id'));
        $storedSig = Session::get('_pw_sig');
        $currentSig = $user ? self::passwordSignature((string) ($user['password'] ?? '')) : '';
        $sigMismatch = is_string($storedSig) && $storedSig !== '' && !hash_equals($storedSig, $currentSig);
        if (!$user || ($user['role'] ?? '') !== 'mahasiswa' || ($user['status'] ?? '') !== 'active' || $sigMismatch) {
            \App\Helpers\SecurityLogger::log('auth.session_invalidated', [
                'scope'  => 'student',
                'reason' => $sigMismatch ? 'password_changed' : 'account_invalid',
            ], 'warn');
            self::logout();
            Session::flash('error', 'Sesi akun tidak lagi valid. Silakan login kembali.');
            header('Location: /login');
            exit;
        }
        if (!is_string($storedSig) || $storedSig === '') {
            Session::set('_pw_sig', $currentSig);
        }

        $mustChange = !empty($user['must_change_password']);
        Session::set('must_change_password', $mustChange);
        if ($mustChange) {
            $path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';
            $allowedPaths = ['/profile/edit', '/profile/password', '/change-password', '/logout', '/notifications/fetch'];
            if (!in_array($path, $allowedPaths, true)) {
                Session::flash('error', 'Demi keamanan akun, wajib ganti password awal (NIM) terlebih dahulu sebelum melanjutkan.');
                Session::flash('tab', 'security');
                header('Location: /profile/edit#security');
                exit;
            }
        }
        (new \App\Models\AcademicPeriod())->current();
        if (!headers_sent()) {
            header('Cache-Control: private, no-store, max-age=0');
            header('Pragma: no-cache');
        }
    }

    /**
     * Redirect berdasarkan role setelah login
     */
    public static function redirectByRole(): void
    {
        if (self::isAdmin()) {
            header('Location: /admin');
        } else {
            header('Location: /');
        }
        exit;
    }
}