<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\User;
use App\Models\ProjectGroup;

/**
 * Auth Controller
 * Login, Register, Logout
 */
class AuthController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Tampilkan halaman login
     */
    public function showLogin(): void
    {
        if (Auth::check()) {
            Auth::redirectByRole();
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
        $email    = trim($this->input('email', ''));
        $password = $this->input('password', '');

        if (empty($email) || empty($password)) {
            Session::flash('error', 'Email/NIM dan password wajib diisi.');
            Session::flash('old_email', $email);
            $this->redirect('/login');
        }

        $user = strpos($email, '@') !== false
            ? $this->userModel->findByEmail($email)
            : $this->userModel->findByNim($email);

        if (!$user) {
            Session::flash('error', 'Email/NIM atau password salah.');
            Session::flash('old_email', $email);
            $this->redirect('/login');
        }

        if (($user['status'] ?? 'active') !== 'active') {
            Session::flash('error', 'Akun Anda tidak aktif. Hubungi administrator.');
            $this->redirect('/login');
        }

        if (!$this->userModel->verifyPassword($password, $user['password'])) {
            Session::flash('error', 'Email/NIM atau password salah.');
            Session::flash('old_email', $email);
            $this->redirect('/login');
        }

        if (($user['role'] ?? '') === 'mahasiswa') {
            $group = (new ProjectGroup())->resolveLoginGroup((int) $user['id']);
            $user['group_id'] = $group ? (int) $group['id'] : null;
        }

        Auth::login($user);
        Session::flash('welcome', $user['name']);
        Auth::redirectByRole();
    }

    /**
     * Logout
     */
    public function logout(): void
    {
        Auth::logout();
        Session::flash('success', 'Anda berhasil logout.');
        $this->redirect('/login');
    }
}