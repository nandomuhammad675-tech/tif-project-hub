<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\User;
use App\Models\Project;
use App\Models\Category;
use App\Models\Semester;
use App\Models\WarSetting;
use App\Models\ProjectClaim;
use App\Models\ClaimViolation;
use App\Models\IntegrityDocument;
use App\Helpers\ImageUploader;

class AdminController extends Controller
{
    private function projectSemesterSelection(): ?array
    {
        $value = $this->input('semester_id', '');
        if ($value === 'all') {
            return ['semester_id' => null, 'is_all_semesters' => 1];
        }
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $semesterId = filter_var($value, FILTER_VALIDATE_INT);
        if ($semesterId === false || $semesterId <= 0 || !(new Semester())->isValidId($semesterId)) {
            return null;
        }

        return ['semester_id' => $semesterId, 'is_all_semesters' => 0];
    }

    public function profile(): void
    {
        Auth::requireAdmin();
        $row = (new User())->find((int) Auth::id());
        if (!$row) {
            Session::flash('error', 'Profil administrator tidak ditemukan.');
            $this->redirect('/admin');
        }

        $this->view('admin/profile', [
            'title' => 'Profil Administrator - TIF Hub',
            'user'  => Auth::user(),
            'row'   => $row,
            'csrf'  => Session::getCsrfToken(),
        ]);
    }

    public function profileEdit(): void
    {
        Auth::requireAdmin();
        $row = (new User())->find((int) Auth::id());
        if (!$row) {
            Session::flash('error', 'Profil administrator tidak ditemukan.');
            $this->redirect('/admin');
        }

        $old = Session::flash('old');
        $errors = Session::flash('field_errors');
        $flashTab = Session::flash('tab');
        $queryTab = (string) $this->query('tab', '');
        $tab = is_string($flashTab) && $flashTab !== '' ? $flashTab : $queryTab;
        if (!in_array($tab, ['profile', 'security', 'avatar'], true)) {
            $tab = 'profile';
        }

        $this->view('admin/profile_edit', [
            'title'  => 'Edit Profil Administrator - TIF Hub',
            'user'   => Auth::user(),
            'row'    => $row,
            'old'    => is_array($old) ? $old : [],
            'errors' => is_array($errors) ? $errors : [],
            'tab'    => $tab,
            'csrf'   => Session::getCsrfToken(),
        ]);
    }

    public function profileUpdate(): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->profileError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.', '/admin/profile/edit');
        }

        $userId = (int) Auth::id();
        $userModel = new User();
        $name = trim((string) $this->input('name', ''));
        $email = trim((string) $this->input('email', ''));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama lengkap wajib diisi.';
        } elseif (mb_strlen($name) < 3) {
            $errors['name'] = 'Nama minimal 3 karakter.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Nama maksimal 100 karakter.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid.';
        } elseif (mb_strlen($email) > 150) {
            $errors['email'] = 'Email maksimal 150 karakter.';
        } else {
            $existing = $userModel->findByEmail($email);
            if ($existing && (int) $existing['id'] !== $userId) {
                $errors['email'] = 'Email ini sudah digunakan akun lain.';
            }
        }

        if ($errors) {
            Session::flash('error', 'Periksa kembali isian profil.');
            Session::flash('field_errors', $errors);
            Session::flash('old', ['name' => $name, 'email' => $email]);
            Session::flash('tab', 'profile');
            $this->redirect('/admin/profile/edit');
        }

        $userModel->update($userId, [
            'name' => $name,
            'email' => $email,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        Session::set('user_name', $name);
        Session::set('user_email', $email);
        $this->redirectWithSuccess('/admin/profile', 'Biodata administrator berhasil diperbarui.');
    }

    public function profilePasswordUpdate(): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->profileError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.', '/admin/profile/password');
        }

        $userId = (int) Auth::id();
        $userModel = new User();
        $row = $userModel->find($userId);
        if (!$row) {
            $this->profileError('Akun administrator tidak ditemukan.', '/admin/profile/password');
        }

        $currentPassword = (string) $this->input('current_password', '');
        $newPassword = (string) $this->input('new_password', '');
        $confirmPassword = (string) $this->input('new_password_confirmation', '');
        $errors = [];

        if ($currentPassword === '') {
            $errors['current_password'] = 'Kata sandi saat ini wajib diisi.';
        } elseif (!$userModel->verifyPassword($currentPassword, $row['password'] ?? '')) {
            $errors['current_password'] = 'Kata sandi saat ini tidak cocok.';
        }

        if ($newPassword === '') {
            $errors['new_password'] = 'Kata sandi baru wajib diisi.';
        } elseif (mb_strlen($newPassword) < 6) {
            $errors['new_password'] = 'Kata sandi baru minimal 6 karakter.';
        } elseif (mb_strlen($newPassword) > 255) {
            $errors['new_password'] = 'Kata sandi baru terlalu panjang.';
        } elseif ($currentPassword !== '' && hash_equals($currentPassword, $newPassword)) {
            $errors['new_password'] = 'Kata sandi baru tidak boleh sama dengan kata sandi lama.';
        }

        if ($confirmPassword === '') {
            $errors['new_password_confirmation'] = 'Konfirmasi kata sandi baru wajib diisi.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors['new_password_confirmation'] = 'Konfirmasi kata sandi tidak cocok dengan kata sandi baru.';
        }

        if ($errors) {
            Session::flash('error', 'Periksa kembali isian ubah kata sandi.');
            Session::flash('field_errors', $errors);
            Session::flash('tab', 'security');
            $this->redirect('/admin/profile/password');
        }

        $userModel->update($userId, [
            'password' => $userModel->hashPassword($newPassword),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        session_regenerate_id(true);

        $this->redirectWithSuccess('/admin/profile', 'Kata sandi administrator berhasil diperbarui.');
    }

    public function profileAvatarUpdate(): void
    {
        Auth::requireAdmin();
        $returnTo = $this->avatarReturnTarget('/admin/profile/avatar');
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->profileError('Ukuran foto melebihi batas server. Gunakan foto yang lebih kecil.', $returnTo);
        }
        if (!$this->validateCsrf()) {
            $this->profileError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.', $returnTo);
        }

        $result = ImageUploader::saveAvatar('avatar');
        if ($result['error'] !== null) {
            $this->profileError($result['error'], $returnTo);
        }

        $userId = (int) Auth::id();
        $userModel = new User();
        $old = $userModel->find($userId)['avatar'] ?? null;
        $userModel->update($userId, ['avatar' => $result['filename'], 'updated_at' => date('Y-m-d H:i:s')]);
        ImageUploader::deleteAvatar($old);
        Session::set('user_avatar', $result['filename']);
        $this->redirectWithSuccess($returnTo, 'Foto profil berhasil diperbarui.');
    }

    public function profileAvatarRemove(): void
    {
        Auth::requireAdmin();
        $returnTo = $this->avatarReturnTarget('/admin/profile/avatar');
        if (!$this->validateCsrf()) {
            $this->profileError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.', $returnTo);
        }

        $userId = (int) Auth::id();
        $userModel = new User();
        $old = $userModel->find($userId)['avatar'] ?? null;
        $userModel->update($userId, ['avatar' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        ImageUploader::deleteAvatar($old);
        Session::set('user_avatar', '');
        $this->redirectWithSuccess($returnTo, 'Foto profil berhasil dihapus.');
    }

    private function avatarReturnTarget(string $default = '/admin/profile/edit'): string
    {
        $target = (string) $this->input('_redirect', $default);
        return in_array($target, ['/admin/profile', '/admin/profile/edit', '/admin/profile/password', '/admin/profile/avatar'], true)
            ? $target
            : $default;
    }

    private function profileError(string $message, string $redirectTo = '/admin/profile/edit'): void
    {
        Session::flash('error', $message);
        $this->redirect($redirectTo);
    }

    public function profilePasswordPage(): void
    {
        Auth::requireAdmin();
        $row = (new User())->find((int) Auth::id());
        if (!$row) {
            Session::flash('error', 'Profil administrator tidak ditemukan.');
            $this->redirect('/admin/profile');
        }
        $errors = Session::flash('field_errors');
        $this->view('admin/profile_password', [
            'title'  => 'Ubah Kata Sandi - Admin - TIF Hub',
            'user'   => Auth::user(),
            'row'    => $row,
            'old'    => [],
            'errors' => is_array($errors) ? $errors : [],
            'tab'    => 'security',
            'csrf'   => Session::getCsrfToken(),
        ]);
    }

    public function profileAvatarPage(): void
    {
        Auth::requireAdmin();
        $row = (new User())->find((int) Auth::id());
        if (!$row) {
            Session::flash('error', 'Profil administrator tidak ditemukan.');
            $this->redirect('/admin/profile');
        }
        $this->view('admin/profile_avatar', [
            'title'  => 'Foto Profil - Admin - TIF Hub',
            'user'   => Auth::user(),
            'row'    => $row,
            'old'    => [],
            'errors' => [],
            'tab'    => 'avatar',
            'csrf'   => Session::getCsrfToken(),
        ]);
    }


    public function dashboard(): void
    {
        Auth::requireAdmin();

        $userModel    = new User();
        $projectModel = new Project();
        $claimModel   = new ProjectClaim();
        $warModel     = new WarSetting();

        $projectStats = $projectModel->dashboardStats();
        $warSettings  = $warModel->current();

        $this->view('admin/dashboard', [
            'title'          => 'Admin Dashboard - TIF Hub',
            'user'           => Auth::user(),
            'recentProjects' => $projectModel->getRecentWithLeader(6),
            'recentClaims'   => array_slice($claimModel->getAllAdmin(), 0, 5),
            'recentStudents' => $userModel->getRecentStudents(5),
            'byCategory'     => $projectModel->countByCategory(6),
            'bySemester'     => $projectModel->countBySemesterAdmin(),
            'war'            => [
                'settings' => $warSettings,
                'status'   => $warModel->statusLabel($warSettings),
            ],
            'stats' => [
                'students'        => $userModel->countStudents(),
                'with_project'    => $userModel->countStudentsWithProject(),
                'projects'        => $projectStats['total'],
                'published'       => $projectStats['published'],
                'taken'           => $projectStats['taken'],
                'free'            => max(0, $projectStats['total'] - $projectStats['taken']),
                'claims'          => $claimModel->count("status = 'claimed'"),
                'violations'      => (new ClaimViolation())->countPending(),
            ],
        ]);
    }

    // ========== STUDENTS ==========
    public function students(): void
    {
        Auth::requireAdmin();
        $userModel = new User();
        $allStudents = $userModel->getStudents();

        $perPageRaw = (string) $this->query('per_page', '10');
        $perPage = in_array($perPageRaw, ['10', '50', '100', 'all'], true) ? $perPageRaw : '10';
        $total = count($allStudents);
        $limit = $perPage === 'all' ? $total : (int) $perPage;
        $page = max(1, (int) $this->query('page', 1));
        $totalPages = $limit > 0 ? max(1, (int) ceil($total / $limit)) : 1;
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $limit;
        $students = $limit > 0 ? array_slice($allStudents, $offset, $limit) : [];

        $this->view('admin/students/index', [
            'title'       => 'Kelola Mahasiswa - TIF Hub',
            'user'        => Auth::user(),
            'students'    => $students,
            'totalStudents' => $total,
            'perPage'     => $perPage,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'firstShown'  => $total ? $offset + 1 : 0,
            'lastShown'   => $total ? min($offset + $limit, $total) : 0,
        ]);
    }

    public function studentShow(string $id): void
    {
        Auth::requireAdmin();
        $userModel = new User();
        $student = $userModel->find((int) $id);

        if (!$student || $student['role'] !== 'mahasiswa') {
            Session::flash('error', 'Mahasiswa tidak ditemukan.');
            $this->redirect('/admin/students');
            return;
        }

        $this->view('admin/students/show', [
            'title'   => 'Detail Mahasiswa - TIF Hub',
            'user'    => Auth::user(),
            'student' => $student,
        ]);
    }

    public function studentDelete(string $id): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token tidak valid.');
        }

        $userModel = new User();
        $student = $userModel->find((int) $id);
        if ($student && $student['role'] === 'mahasiswa') {
            $userModel->update((int) $id, ['status' => 'inactive', 'updated_at' => date('Y-m-d H:i:s')]);
            Session::flash('success', 'Akun mahasiswa dinonaktifkan. Riwayat dan tiket tetap tersimpan.');
        }
        $this->redirect('/admin/students');
    }

    public function studentActivate(string $id): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token tidak valid.');
            return;
        }

        $userModel = new User();
        $student = $userModel->find((int) $id);
        if ($student && $student['role'] === 'mahasiswa') {
            $userModel->update((int) $id, ['status' => 'active', 'updated_at' => date('Y-m-d H:i:s')]);
            Session::flash('success', 'Akun mahasiswa berhasil diaktifkan dan dapat login kembali.');
        } else {
            Session::flash('error', 'Mahasiswa tidak ditemukan.');
        }
        $this->redirect('/admin/students');
    }

    /**
     * Jika total upload melebihi post_max_size, PHP mengosongkan $_POST.
     * Tanpa pengecekan ini admin hanya melihat "Token tidak valid".
     */
    private function checkPostTooLarge(string $redirectTo): void
    {
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            Session::flash('error', 'Total ukuran foto terlalu besar (batas server ' . ini_get('post_max_size') . '). Kurangi jumlah/ukuran foto.');
            $this->redirect($redirectTo);
        }
    }

    /**
     * Proses upload foto + tampilkan pesan error bila ada yang ditolak
     */
    private function handleImageUpload(Project $projectModel, int $projectId): int
    {
        $result = ImageUploader::saveMany('images');
        if ($result['saved']) {
            $projectModel->addImages($projectId, $result['saved']);
        }
        if ($result['errors']) {
            Session::flash('error', implode(' ', $result['errors']));
        }
        return count($result['saved']);
    }

    // ========== PROJECTS ==========
    public function projects(): void
    {
        Auth::requireAdmin();
        $projectModel = new Project();

        $this->view('admin/projects/index', [
            'title'    => 'Kelola Proyek - TIF Hub',
            'user'     => Auth::user(),
            'projects' => $projectModel->getAllAdmin(),
        ]);
    }

    public function projectCreate(): void
    {
        Auth::requireAdmin();
        $activeWar = (new WarSetting())->current();
        $activeSemesterId = (int) ($activeWar['active_semester_id'] ?? 0);
        $activeSemester = null;
        if ($activeSemesterId > 0) {
            $activeSemester = (new Semester())->find($activeSemesterId);
        }
        $this->view('admin/projects/form', [
            'title'      => 'Tambah Proyek - TIF Hub',
            'user'       => Auth::user(),
            'project'    => null,
            'images'     => [],
            'members'    => [],
            'categories' => (new Category())->forProjects(),
            'semesters'  => (new Semester())->allOrdered(),
            'selectedSemester' => (string) ($activeSemester['id'] ?? ''),
            'students'   => (new User())->getStudents(),
            'assigned'   => (new Project())->getAssignedStudentMap(),
            'csrf'       => Session::getCsrfToken(),
        ]);
    }

    public function projectStore(): void
    {
        Auth::requireAdmin();
        $this->checkPostTooLarge('/admin/projects/create');
        if (!$this->validateCsrf()) {
            $this->backWithError('Token tidak valid.');
        }

        $semesterSelection = $this->projectSemesterSelection();
        if ($semesterSelection === null) {
            Session::flash('error', 'Pilih semester proyek yang valid atau Semua Semester.');
            $this->redirect('/admin/projects/create');
        }

        $projectModel = new Project();
        $data = [
            'title'         => trim($this->input('title', '')),
            'description'   => trim($this->input('description', '')),
            'short_desc'    => trim($this->input('short_desc', '')),
            'category_id'   => (int) $this->input('category_id', 0) ?: null,
            'semester_id'   => $semesterSelection['semester_id'],
            'is_all_semesters' => $semesterSelection['is_all_semesters'],
            'course_name'   => trim($this->input('course_name', '')),
            'technologies'  => trim($this->input('technologies', '')),
            'github_url'    => trim($this->input('github_url', '')),
            'demo_url'      => trim($this->input('demo_url', '')),
            'is_published'  => (int) $this->input('is_published', 1),
            'created_by'    => Auth::id(),
        ];

        if ($data['title'] === '' || $data['description'] === '') {
            Session::flash('error', 'Judul dan deskripsi wajib diisi.');
            $this->redirect('/admin/projects/create');
        }

        $id = $projectModel->createProject($data);

        $uploaded = $this->handleImageUpload($projectModel, $id);
        // Foto pertama yang diunggah otomatis menjadi cover.

        if (!Session::has('_flash_error')) {
            Session::flash('success', 'Proyek berhasil ditambahkan' . ($uploaded ? " dengan {$uploaded} foto." : '.'));
        }
        $this->redirect('/admin/projects');
    }

    public function projectEdit(string $id): void
    {
        Auth::requireAdmin();
        $projectModel = new Project();
        $project = $projectModel->findWithDetails((int) $id);

        if (!$project) {
            Session::flash('error', 'Proyek tidak ditemukan.');
            $this->redirect('/admin/projects');
        }

        $members = $projectModel->getMembers((int) $id);
        $memberIds = [];
        foreach ($members as $member) {
            if ($member['id'] !== null && $member['removed_at'] === null) {
                $memberIds[] = (int) $member['id'];
            }
        }
        $selectedSemester = !empty($project['is_all_semesters'])
            ? 'all'
            : (string) ($project['semester_id'] ?? '');

        $this->view('admin/projects/form', [
            'title'      => 'Edit Proyek - TIF Hub',
            'user'       => Auth::user(),
            'project'    => $project,
            'images'     => $projectModel->getImages((int) $id),
            'members'    => $memberIds,
            'categories' => (new Category())->forProjects(),
            'semesters'  => (new Semester())->allOrdered(),
            'selectedSemester' => $selectedSemester,
            'students'   => (new User())->getStudents(),
            'assigned'   => $projectModel->getAssignedStudentMap((int) $id),
            'csrf'       => Session::getCsrfToken(),
        ]);
    }

    public function projectUpdate(string $id): void
    {
        Auth::requireAdmin();
        $this->checkPostTooLarge('/admin/projects/' . (int) $id . '/edit');
        if (!$this->validateCsrf()) {
            $this->backWithError('Token tidak valid.');
        }

        $projectModel = new Project();
        $project = $projectModel->find((int) $id);
        if (!$project) {
            $this->redirect('/admin/projects');
        }

        $semesterSelection = $this->projectSemesterSelection();
        if ($semesterSelection === null) {
            Session::flash('error', 'Pilih semester proyek yang valid atau Semua Semester.');
            $this->redirect('/admin/projects/' . (int) $id . '/edit');
        }

        $data = [
            'title'         => trim($this->input('title', '')),
            'description'   => trim($this->input('description', '')),
            'short_desc'    => trim($this->input('short_desc', '')),
            'category_id'   => (int) $this->input('category_id', 0) ?: null,
            'semester_id'   => $semesterSelection['semester_id'],
            'is_all_semesters' => $semesterSelection['is_all_semesters'],
            'course_name'   => trim($this->input('course_name', '')),
            'technologies'  => trim($this->input('technologies', '')),
            'github_url'    => trim($this->input('github_url', '')),
            'demo_url'      => trim($this->input('demo_url', '')),
            'is_published'  => (int) $this->input('is_published', 1),
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        $projectModel->update((int) $id, $data);

        // Foto: hapus yang dicentang, tambah baru, lalu atur cover
        $projectModel->deleteImages((int) $id, (array) ($this->input('delete_images', []) ?: []));
        $projectModel->reorderImages((int) $id, (array) ($this->input('image_order', []) ?: []));
        $this->handleImageUpload($projectModel, (int) $id);
        $coverId = (int) $this->input('cover_image', 0);
        if ($coverId > 0) {
            $projectModel->setCover((int) $id, $coverId);
        }

        if (!Session::has('_flash_error')) {
            Session::flash('success', 'Proyek berhasil diperbarui.');
        }
        $this->redirect('/admin/projects');
    }

    public function projectDelete(string $id): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token tidak valid.');
        }

        $projectModel = new Project();
        $projectModel->deleteWithImages((int) $id);
        Session::flash('success', 'Proyek dihapus.');
        $this->redirect('/admin/projects');
    }

    // ========== PROJECT WAR ==========
    public function war(): void
    {
        Auth::requireAdmin();
        $warModel = new WarSetting();
        $claimModel = new ProjectClaim();
        $integrityModel = new IntegrityDocument();
        $war = $warModel->current();
        $semesterId = (int) ($war['active_semester_id'] ?? ((new Semester())->allOrdered()[0]['id'] ?? 1));
        $claimedCount = $semesterId ? $claimModel->countClaimedInSemester($semesterId) : 0;
        $availableCount = $semesterId ? count($claimModel->getAvailableProjects($semesterId)) : 0;
        $semesters = (new Semester())->allOrdered();
        $activeSemesterId = (int) ($war['active_semester_id'] ?? 0);

        $this->view('admin/war/index', [
            'title'          => 'Project War - Admin',
            'user'           => Auth::user(),
            'war'            => $war,
            'warStatus'      => $warModel->statusLabel($war),
            'claimedCount'   => $claimedCount,
            'availableCount' => $availableCount,
            'semesters'      => $semesters,
            'activeSemesterId' => $activeSemesterId,
            'csrf'           => Session::getCsrfToken(),
            'integrityDocument' => $integrityModel->latest(),
        ]);
    }

    public function warUpdate(): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token tidak valid.');
            return;
        }

        $starts = trim($this->input('starts_at', ''));
        $ends = trim($this->input('ends_at', ''));
        $starts = $starts !== '' ? str_replace('T', ' ', $starts) . (strlen($starts) === 16 ? ':00' : '') : null;
        $ends = $ends !== '' ? str_replace('T', ' ', $ends) . (strlen($ends) === 16 ? ':00' : '') : null;

        $warModel = new WarSetting();
        $semesterModel = new Semester();
        $activeSemesterId = (int) $this->input('active_semester_id', 0);
        if ($activeSemesterId <= 0 || !$semesterModel->isValidId($activeSemesterId)) {
            $this->backWithError('Semester aktif wajib dipilih dan harus valid.');
            return;
        }

        $data = [
            'is_open'            => (int) $this->input('is_open', 0),
            'starts_at'          => $starts,
            'ends_at'            => $ends,
            'active_semester_id' => $activeSemesterId,
        ];

        // Validasi jadwal
        if ($starts !== null && strtotime($starts) === false || $ends !== null && strtotime($ends) === false) {
            $this->backWithError('Format waktu tidak valid.');
            return;
        }
        if ($starts !== null && $ends !== null && strtotime($ends) <= strtotime($starts)) {
            $this->backWithError('Waktu berakhir harus setelah waktu mulai.');
            return;
        }

        $warModel->updateSettings($data, (int) Auth::id());
        Session::flash('success', 'Pengaturan Project War disimpan.');
        $this->redirect('/admin/war');
    }

    public function integrityUpload(): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            Session::flash('error', 'Token keamanan tidak valid.');
            $this->redirect('/admin/war');
        }
        $file = $_FILES['pakta_document'] ?? null;
        if (!is_array($file)) {
            $file = ['error' => UPLOAD_ERR_NO_FILE];
        }
        $result = (new IntegrityDocument())->upload(
            $file,
            (int) Auth::id(),
            (string) $this->input('title', ''),
            (string) $this->input('description', '')
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('/admin/war');
    }

    public function integrityPublish(string $id): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            Session::flash('error', 'Token keamanan tidak valid.');
            $this->redirect('/admin/war');
        }
        $result = (new IntegrityDocument())->publish((int) $id, (int) Auth::id());
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('/admin/war');
    }

    public function integrityUnpublish(string $id): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            Session::flash('error', 'Token keamanan tidak valid.');
            $this->redirect('/admin/war');
        }
        $result = (new IntegrityDocument())->unpublish((int) $id);
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('/admin/war');
    }

    public function integrityDelete(string $id): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            Session::flash('error', 'Token keamanan tidak valid.');
            $this->redirect('/admin/war');
        }
        $result = (new IntegrityDocument())->deleteDraft((int) $id);
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('/admin/war');
    }

    public function integrityView(string $id): void
    {
        Auth::requireAdmin();
        $stmt = \App\Core\Database::getInstance()->prepare(
            'SELECT * FROM integrity_documents WHERE id = ?'
        );
        $stmt->execute([(int) $id]);
        $document = $stmt->fetch();
        $path = $document ? (new IntegrityDocument())->storagePath($document) : null;
        if (!$path) {
            http_response_code(404);
            echo 'Dokumen tidak ditemukan.';
            return;
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', (string) $document['original_name']) . '"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function claims(): void
    {
        Auth::requireAdmin();
        $semesterId = $this->query('semester_id', '');
        $claimModel = new ProjectClaim();

        $this->view('admin/claims/index', [
            'title'     => 'Tiket Klaim - Admin',
            'user'      => Auth::user(),
            'claims'    => $claimModel->getAllAdmin($semesterId !== '' ? (int) $semesterId : null),
            'semesters' => (new Semester())->allOrdered(),
            'semesterId'=> $semesterId,
        ]);
    }

    public function claimShow(string $id): void
    {
        Auth::requireAdmin();
        $claim = (new ProjectClaim())->findAdmin((int) $id);

        if (!$claim) {
            Session::flash('error', 'Tiket klaim tidak ditemukan.');
            $this->redirect('/admin/claims');
            return;
        }

        $this->view('admin/claims/show', [
            'title' => 'Detail Tiket ' . $claim['ticket_code'] . ' - Admin',
            'user'  => Auth::user(),
            'claim' => $claim,
        ]);
    }

    public function violations(): void
    {
        Auth::requireAdmin();
        $status = $this->query('status', '');
        $model = new ClaimViolation();

        $this->view('admin/violations/index', [
            'title'      => 'Pelanggaran Klaim - Admin',
            'user'       => Auth::user(),
            'violations' => $model->getAll($status !== '' ? $status : null),
            'status'     => $status,
            'csrf'       => Session::getCsrfToken(),
        ]);
    }

    public function violationReview(string $id): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token tidak valid.');
            return;
        }

        $status = $this->input('status', '');
        $note = trim($this->input('admin_note', ''));
        $penalty = $this->input('penalty_points', '');
        $penaltyVal = $penalty === '' ? null : (float) $penalty;

        $ok = (new ClaimViolation())->review((int) $id, $status, $penaltyVal, $note !== '' ? $note : null, (int) Auth::id());
        if ($ok) {
            Session::flash('success', 'Pelanggaran berhasil ditinjau.');
        } else {
            Session::flash('error', 'Gagal meninjau pelanggaran (mungkin sudah diproses).');
        }
        $this->redirect('/admin/violations');
    }
}