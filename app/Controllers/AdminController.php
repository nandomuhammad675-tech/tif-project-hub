<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\User;
use App\Models\Project;
use App\Models\Category;
use App\Models\Semester;
use App\Models\AcademicPeriod;
use App\Models\WarSetting;
use App\Models\ProjectClaim;
use App\Models\ClaimViolation;
use App\Models\IntegrityDocument;
use App\Models\Notification;
use App\Helpers\ImageUploader;
use App\Helpers\RateLimiter;
use App\Helpers\SecurityLogger;
use App\Helpers\StudentExcelImport;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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
        $queryTab = $this->queryString('tab', '');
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
        $name = $this->inputString('name', '');
        $email = strtolower($this->inputString('email', ''));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama lengkap wajib diisi.';
        } elseif (mb_strlen($name) < 3) {
            $errors['name'] = 'Nama minimal 3 karakter.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Nama maksimal 100 karakter.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/', $name)) {
            $errors['name'] = 'Nama mengandung karakter yang tidak valid.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\x00-\x1F\x7F]/', $email)) {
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
        $pwRateKey = 'admin_pw:' . $userId . '|' . RateLimiter::clientIp();
        $pwWindow = 600;
        $pwLimit = RateLimiter::check($pwRateKey, 6, $pwWindow);
        if ($pwLimit['blocked']) {
            $mins = max(1, (int) ceil($pwLimit['retry_after'] / 60));
            SecurityLogger::log('auth.password_rate_limited', ['scope' => 'admin'], 'alert');
            $this->profileError("Terlalu banyak percobaan ubah kata sandi gagal. Coba lagi dalam {$mins} menit.", '/admin/profile/password');
        }

        $userModel = new User();
        $row = $userModel->find($userId);
        if (!$row) {
            $this->profileError('Akun administrator tidak ditemukan.', '/admin/profile/password');
        }

        $currentPassword = $this->inputRawString('current_password', '');
        $newPassword = $this->inputRawString('new_password', '');
        $confirmPassword = $this->inputRawString('new_password_confirmation', '');
        $errors = [];

        if ($currentPassword === '' || strlen($currentPassword) > 255) {
            $errors['current_password'] = $currentPassword === ''
                ? 'Kata sandi saat ini wajib diisi.'
                : 'Kata sandi saat ini tidak cocok.';
        } elseif (!$userModel->verifyPassword($currentPassword, $row['password'] ?? '')) {
            RateLimiter::hit($pwRateKey, $pwWindow);
            SecurityLogger::log('auth.password_change_failed', ['scope' => 'admin'], 'warn');
            $errors['current_password'] = 'Kata sandi saat ini tidak cocok.';
        }

        if ($newPassword === '') {
            $errors['new_password'] = 'Kata sandi baru wajib diisi.';
        } elseif (mb_strlen($newPassword) < 8) {
            $errors['new_password'] = 'Kata sandi baru minimal 8 karakter.';
        } elseif (strlen($newPassword) > 255) {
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

        RateLimiter::clear($pwRateKey);
        $newHash = $userModel->hashPassword($newPassword);
        $userModel->update($userId, [
            'password' => $newHash,
            'must_change_password' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        session_regenerate_id(true);
        Session::generateCsrfToken();
        Auth::refreshPasswordSignature($newHash);
        Session::set('must_change_password', false);
        SecurityLogger::log('auth.password_changed', ['scope' => 'admin'], 'info');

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
        $studentsNeedingCohort = count(array_filter(
            $allStudents,
            static fn(array $student): bool => empty($student['admission_year'])
        ));
        $filters = [
            'q' => $this->queryString('q', ''),
            'admission_year' => $this->queryString('admission_year', ''),
            'semester' => $this->queryString('semester', ''),
            'academic_status' => $this->queryString('academic_status', ''),
            'account_status' => $this->queryString('account_status', ''),
        ];
        $allAdmissionYears = [];
        foreach ($allStudents as $student) {
            if (!empty($student['admission_year'])) {
                $allAdmissionYears[(string) $student['admission_year']] = true;
            }
        }
        $admissionYears = array_keys($allAdmissionYears);
        rsort($admissionYears);
        $searchTerm = mb_strtolower($filters['q'], 'UTF-8');
        $allStudents = array_values(array_filter($allStudents, static function (array $student) use ($filters, $searchTerm): bool {
            if ($searchTerm !== '') {
                $searchable = mb_strtolower(implode(' ', [
                    (string) ($student['name'] ?? ''),
                    (string) ($student['nim'] ?? ''),
                    (string) ($student['email'] ?? ''),
                ]), 'UTF-8');
                if (!str_contains($searchable, $searchTerm)) {
                    return false;
                }
            }
            if ($filters['admission_year'] !== '') {
                if ($filters['admission_year'] === 'missing') {
                    if (!empty($student['admission_year'])) {
                        return false;
                    }
                } elseif ((string) ($student['admission_year'] ?? '') !== $filters['admission_year']) {
                    return false;
                }
            }
            if ($filters['semester'] !== '') {
                if ($filters['semester'] === 'not_started') {
                    if (($student['semester_label'] ?? '') !== 'Belum Memulai') {
                        return false;
                    }
                } elseif ((string) ($student['computed_semester'] ?? '') !== $filters['semester']) {
                    return false;
                }
            }
            if ($filters['academic_status'] !== ''
                && (string) ($student['academic_status'] ?? '') !== $filters['academic_status']) {
                return false;
            }
            if ($filters['account_status'] !== ''
                && (string) ($student['status'] ?? '') !== $filters['account_status']) {
                return false;
            }
            return true;
        }));

        $perPageRaw = $this->queryString('per_page', '10');
        $perPage = in_array($perPageRaw, ['10', '50', '100', 'all'], true) ? $perPageRaw : '10';
        $total = count($allStudents);
        $limit = $perPage === 'all' ? $total : (int) $perPage;
        $page = max(1, $this->queryInt('page', 1));
        $totalPages = $limit > 0 ? max(1, (int) ceil($total / $limit)) : 1;
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $limit;
        $students = $limit > 0 ? array_slice($allStudents, $offset, $limit) : [];
        $this->view('admin/students/index', [
            'title'       => 'Kelola Mahasiswa - TIF Hub',
            'user'        => Auth::user(),
            'students'    => $students,
            'totalStudents' => $total,
            'filters' => $filters,
            'admissionYears' => $admissionYears,
            'studentsNeedingCohort' => $studentsNeedingCohort,
            'perPage'     => $perPage,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'firstShown'  => $total ? $offset + 1 : 0,
            'lastShown'   => $total ? min($offset + $limit, $total) : 0,
        ]);
    }

    public function studentCreate(): void
    {
        Auth::requireAdmin();
        $old = Session::flash('old');
        $errors = Session::flash('field_errors');
        $this->view('admin/students/form', [
            'title' => 'Tambah Mahasiswa - TIF Hub',
            'user' => Auth::user(),
            'student' => null,
            'old' => is_array($old) ? $old : [],
            'errors' => is_array($errors) ? $errors : [],
            'academicPeriod' => Semester::currentPeriod(),
            'csrf' => Session::getCsrfToken(),
        ]);
    }

    public function studentStore(): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $data = $this->studentFormData();
        // New student accounts always start in Ganjil; a special Genap intake
        // can only be set later through the Admin edit form when justified.
        $data['entry_term'] = 'Ganjil';
        $errors = $this->validateStudentData($data);
        $period = Semester::currentPeriod();
        if (!$errors) {
            $number = null;
            if (($period['status'] ?? '') === 'active') {
                $number = Semester::numberForAdmission(
                    (int) $data['admission_year'],
                    (string) $data['entry_term'],
                    (string) $period['academic_year'],
                    (string) $period['term']
                );
            }
            $data['semester'] = $number !== null && $number <= 8 ? $number : null;
        }
        if ($errors) {
            $this->studentFormError($errors, $data, '/admin/students/create');
        }

        $userModel = new User();
        if ($userModel->findByNim($data['nim'])) {
            $errors['nim'] = 'NIM sudah digunakan.';
        }
        if ($userModel->findByEmail($data['email'])) {
            $errors['email'] = 'Email sudah digunakan.';
        }
        if ($errors) {
            $this->studentFormError($errors, $data, '/admin/students/create');
        }

        try {
            $created = $userModel->createManagedStudent($data);
        } catch (\PDOException $e) {
            error_log('[AdminController::studentStore] ' . $e->getMessage());
            Session::flash('error', 'Akun mahasiswa tidak dapat dibuat. Periksa kembali NIM dan email, lalu coba lagi.');
            Session::flash('old', $data);
            $this->redirect('/admin/students/create');
            return;
        }

        Session::flash('success', 'Akun mahasiswa berhasil dibuat. Password awal menggunakan NIM dan wajib diganti saat login pertama.');
        $this->redirect('/admin/students/' . $created['id']);
    }

    public function studentImport(): void
    {
        Auth::requireAdmin();
        Session::remove('admin_student_import_rows');
        $this->view('admin/students/import', [
            'title' => 'Impor Mahasiswa - TIF Hub',
            'user' => Auth::user(),
            'csrf' => Session::getCsrfToken(),
            'importErrors' => Session::flash('import_errors'),
        ]);
    }

    public function studentImportTemplate(): void
    {
        Auth::requireAdmin();
        $spreadsheet = StudentExcelImport::template();
        $filename = 'template_import_mahasiswa.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0, no-store');
        header('X-Content-Type-Options: nosniff');
        (new Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    public function studentImportPreview(): void
    {
        Auth::requireAdmin();
        $this->checkPostTooLarge('/admin/students/import');
        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $file = $_FILES['file'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Session::flash('import_errors', ['File belum dipilih atau gagal diunggah.']);
            $this->redirect('/admin/students/import');
        }
        if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > 10 * 1024 * 1024) {
            Session::flash('import_errors', ['Ukuran file harus lebih dari 0 dan maksimal 10 MB.']);
            $this->redirect('/admin/students/import');
        }
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'xls'], true) || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            Session::flash('import_errors', ['File harus berupa unggahan Excel .xlsx atau .xls yang valid.']);
            $this->redirect('/admin/students/import');
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $fileInfo->file((string) $file['tmp_name']);
        $allowedMimes = $extension === 'xlsx'
            ? ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream']
            : ['application/vnd.ms-excel', 'application/CDFV2', 'application/octet-stream'];
        if (!in_array($mime, $allowedMimes, true)) {
            Session::flash('import_errors', ['Isi file tidak sesuai dengan format Excel yang dipilih.']);
            $this->redirect('/admin/students/import');
        }

        $signature = file_get_contents((string) $file['tmp_name'], false, null, 0, 8);
        $validSignature = $extension === 'xlsx'
            ? is_string($signature) && str_starts_with($signature, "PK\x03\x04")
            : is_string($signature) && str_starts_with($signature, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
        if (!$validSignature) {
            Session::flash('import_errors', ['Struktur file bukan workbook Excel yang valid.']);
            $this->redirect('/admin/students/import');
        }

        $parsed = StudentExcelImport::parse((string) $file['tmp_name'], $extension);
        if (!empty($parsed['fatal'])) {
            Session::flash('import_errors', [(string) $parsed['fatal']]);
            $this->redirect('/admin/students/import');
        }
        if (empty($parsed['rows'])) {
            Session::flash('import_errors', ['File tidak berisi baris data mahasiswa.']);
            $this->redirect('/admin/students/import');
        }

        $rows = StudentExcelImport::validate($parsed['rows']);
        $validCount = count(array_filter($rows, static fn(array $row): bool => !empty($row['is_valid'])));
        if ($validCount === 0) {
            Session::flash('import_errors', ['Tidak ada baris valid. Perbaiki data pada file lalu unggah ulang.']);
        }

        Session::set('admin_student_import_rows', $rows);
        $this->view('admin/students/import_preview', [
            'title' => 'Pratinjau Impor Mahasiswa - TIF Hub',
            'user' => Auth::user(),
            'rows' => $rows,
            'validCount' => $validCount,
            'invalidCount' => count($rows) - $validCount,
            'csrf' => Session::getCsrfToken(),
        ]);
    }

    public function studentImportConfirm(): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $rows = Session::get('admin_student_import_rows', []);
        if (!is_array($rows) || $rows === []) {
            Session::flash('error', 'Sesi pratinjau impor sudah berakhir. Unggah ulang file Excel.');
            $this->redirect('/admin/students/import');
        }

        $validRows = array_values(array_filter($rows, static fn(array $row): bool => !empty($row['is_valid'])));
        if ($validRows === []) {
            Session::flash('error', 'Tidak ada baris valid yang dapat disimpan.');
            $this->redirect('/admin/students/import');
        }

        // Kosongkan pratinjau segera sebelum transaksi agar klik ganda tidak memicu impor ulang
        Session::remove('admin_student_import_rows');

        // Recalculate semester at confirmation time; the preview may have stayed open
        // while the official calendar period changed.
        $activePeriod = Semester::currentPeriod();
        foreach ($validRows as &$validRow) {
            $semesterNumber = null;
            if (($activePeriod['status'] ?? '') === 'active') {
                $calculated = Semester::numberForAdmission(
                    (int) $validRow['admission_year'],
                    'Ganjil',
                    (string) $activePeriod['academic_year'],
                    (string) $activePeriod['term']
                );
                $semesterNumber = ($calculated !== null && $calculated <= 8) ? $calculated : null;
            }
            $validRow['entry_term'] = 'Ganjil';
            $validRow['semester'] = $semesterNumber;
        }
        unset($validRow);

        $report = [];
        $inserted = 0;
        $dbError = null;
        try {
            $inserted = (new User())->createManagedStudentsBatch($validRows);
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
            error_log('[AdminController::studentImportConfirm] ' . $dbError);
        }

        foreach ($rows as $row) {
            if (empty($row['is_valid'])) {
                $row['import_status'] = 'Gagal';
                $row['message'] = implode(' ', (array) ($row['errors'] ?? []));
            } elseif ($dbError !== null) {
                $row['import_status'] = 'Gagal';
                $row['message'] = 'Transaksi dibatalkan; tidak ada data yang disimpan. Periksa NIM/email lalu coba lagi.';
            } else {
                $row['import_status'] = 'Berhasil';
                $row['message'] = 'Akun dan profil mahasiswa dibuat. Password awal NIM.';
            }
            unset($row['errors'], $row['is_valid']);
            $report[] = $row;
        }

        Session::remove('admin_student_import_rows');
        Session::set('admin_student_import_report', $report);

        if ($dbError !== null) {
            Session::flash('error', 'Impor gagal dan seluruh transaksi dibatalkan. Tidak ada akun yang tersimpan.');
        } else {
            SecurityLogger::log('admin.student_imported', ['inserted' => $inserted], 'info');
            Session::flash('success', $inserted . ' akun mahasiswa berhasil diimpor.');
        }
        $this->redirect('/admin/students/import/result');
    }

    public function studentImportResult(): void
    {
        Auth::requireAdmin();
        $report = Session::get('admin_student_import_report', []);
        if (!is_array($report) || $report === []) {
            Session::flash('error', 'Belum ada laporan impor. Unggah file Excel terlebih dahulu.');
            $this->redirect('/admin/students/import');
        }
        $success = count(array_filter($report, static fn(array $row): bool => ($row['import_status'] ?? '') === 'Berhasil'));
        $this->view('admin/students/import_result', [
            'title' => 'Hasil Impor Mahasiswa - TIF Hub',
            'user' => Auth::user(),
            'report' => $report,
            'successCount' => $success,
            'failedCount' => count($report) - $success,
        ]);
    }

    public function studentImportReport(): void
    {
        Auth::requireAdmin();
        $report = Session::get('admin_student_import_report', []);
        if (!is_array($report) || $report === []) {
            Session::flash('error', 'Laporan impor tidak tersedia.');
            $this->redirect('/admin/students/import');
        }
        $csv = StudentExcelImport::csv($report);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="laporan_impor_mahasiswa_' . date('Ymd_His') . '.csv"');
        header('Cache-Control: private, no-store, max-age=0');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
        echo "\xEF\xBB\xBF" . $csv;
        exit;
    }

    public function studentEdit(string $id): void
    {
        Auth::requireAdmin();
        $student = (new User())->find((int) $id);
        if (!$student || ($student['role'] ?? '') !== 'mahasiswa') {
            Session::flash('error', 'Mahasiswa tidak ditemukan.');
            $this->redirect('/admin/students');
        }

        $old = Session::flash('old');
        $errors = Session::flash('field_errors');
        $this->view('admin/students/form', [
            'title' => 'Edit Mahasiswa - TIF Hub',
            'user' => Auth::user(),
            'student' => $student,
            'old' => is_array($old) ? $old : [],
            'errors' => is_array($errors) ? $errors : [],
            'academicPeriod' => Semester::currentPeriod(),
            'csrf' => Session::getCsrfToken(),
        ]);
    }

    public function studentUpdate(string $id): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $userModel = new User();
        $student = $userModel->find((int) $id);
        if (!$student || ($student['role'] ?? '') !== 'mahasiswa') {
            Session::flash('error', 'Mahasiswa tidak ditemukan.');
            $this->redirect('/admin/students');
        }

        $data = $this->studentFormData();
        $errors = $this->validateStudentData($data);
        $period = Semester::currentPeriod();
        if (!$errors) {
            $number = null;
            if (($period['status'] ?? '') === 'active') {
                $number = Semester::numberForAdmission(
                    (int) $data['admission_year'],
                    (string) $data['entry_term'],
                    (string) $period['academic_year'],
                    (string) $period['term']
                );
            }
            $data['semester'] = $number !== null && $number <= 8 ? $number : null;
        }

        $existingNim = $userModel->findByNim($data['nim']);
        if ($existingNim && (int) $existingNim['id'] !== (int) $id) {
            $errors['nim'] = 'NIM sudah digunakan.';
        }
        $existingEmail = $userModel->findByEmail($data['email']);
        if ($existingEmail && (int) $existingEmail['id'] !== (int) $id) {
            $errors['email'] = 'Email sudah digunakan.';
        }
        if ($errors) {
            $this->studentFormError($errors, $data, '/admin/students/' . (int) $id . '/edit');
        }

        try {
            $userModel->updateManagedStudent((int) $id, $data);
        } catch (\PDOException $e) {
            error_log('[AdminController::studentUpdate] ' . $e->getMessage());
            Session::flash('error', 'Perubahan tidak dapat disimpan. Periksa kembali NIM dan email.');
            Session::flash('old', $data);
            $this->redirect('/admin/students/' . (int) $id . '/edit');
            return;
        }

        $this->redirectWithSuccess('/admin/students/' . (int) $id, 'Data mahasiswa berhasil diperbarui.');
    }

    public function studentResetPassword(string $id): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid.');
        }

        $reset = (new User())->resetManagedStudentPassword((int) $id);
        if (!$reset) {
            Session::flash('error', 'Mahasiswa tidak ditemukan.');
            $this->redirect('/admin/students');
        }

        SecurityLogger::log('admin.student_password_reset', ['student_id' => (int) $id], 'info');
        Session::flash('success', 'Password direset ke NIM mahasiswa. Mahasiswa wajib menggantinya saat login berikutnya.');
        $this->redirect('/admin/students/' . (int) $id);
    }

    public function academicSettings(): void
    {
        Auth::requireAdmin();
        $academicPeriodModel = new AcademicPeriod();
        $editCalendarId = max(0, $this->queryInt('calendar_id', 0));
        $this->view('admin/academic_settings', [
            'title' => 'Pengaturan Akademik - TIF Hub',
            'user' => Auth::user(),
            'academicPeriod' => $academicPeriodModel->current(),
            'calendarEntries' => $academicPeriodModel->calendarEntries(),
            'editCalendarEntry' => $editCalendarId > 0
                ? $academicPeriodModel->findCalendarEntry($editCalendarId)
                : null,
            'academicPeriodOld' => Session::flash('academic_period_old'),
            'academicPeriodErrors' => Session::flash('academic_period_errors'),
            'csrf' => Session::getCsrfToken(),
        ]);
    }

    public function academicSettingsUpdate(): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid.');
        }

        $data = [
            'calendar_id' => $this->inputString('calendar_id', ''),
            'academic_year' => $this->inputString('academic_year', ''),
            'term' => $this->inputString('term', ''),
            'starts_on' => $this->inputString('starts_on', ''),
            'ends_on' => $this->inputString('ends_on', ''),
        ];
        $errors = [];
        if (!preg_match('/^(\d{4})\/(\d{4})$/', $data['academic_year'], $yearParts)
            || (int) $yearParts[2] !== (int) $yearParts[1] + 1) {
            $errors['academic_year'] = 'Gunakan format tahun akademik berurutan, misalnya 2026/2027.';
        }
        if (!in_array($data['term'], ['Ganjil', 'Genap'], true)) {
            $errors['term'] = 'Pilih periode Ganjil atau Genap.';
        }
        foreach (['starts_on', 'ends_on'] as $dateField) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data[$dateField]);
            if ($data[$dateField] === '' || !$date || $date->format('Y-m-d') !== $data[$dateField]) {
                $errors[$dateField] = 'Tanggal resmi wajib diisi dengan format yang valid.';
            }
        }
        if ($data['calendar_id'] !== ''
            && (!ctype_digit($data['calendar_id']) || (int) $data['calendar_id'] < 1)) {
            $errors['calendar_id'] = 'Jadwal kalender tidak valid.';
            $data['calendar_id'] = '';
        }
        $settingsUrl = '/admin/academic-settings'
            . ($data['calendar_id'] !== '' ? '?calendar_id=' . (int) $data['calendar_id'] : '')
            . '#academic-settings';
        if (!$errors && $data['ends_on'] < $data['starts_on']) {
            $errors['ends_on'] = 'Tanggal akhir tidak boleh sebelum tanggal mulai.';
        }
        if ($errors) {
            Session::flash('error', 'Periksa rentang tanggal kalender akademik.');
            Session::flash('academic_period_errors', $errors);
            Session::flash('academic_period_old', $data);
            $this->redirect($settingsUrl);
        }

        try {
            (new AcademicPeriod())->saveCalendarEntry([
                'academic_year' => $data['academic_year'],
                'term' => $data['term'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
            ], (int) Auth::id(), $data['calendar_id'] !== '' ? (int) $data['calendar_id'] : null);
        } catch (\DomainException $e) {
            Session::flash('error', $e->getMessage());
            Session::flash('academic_period_errors', ['calendar_id' => $e->getMessage()]);
            Session::flash('academic_period_old', $data);
            $this->redirect($settingsUrl);
            return;
        } catch (\OutOfBoundsException $e) {
            $data['calendar_id'] = '';
            Session::flash('error', $e->getMessage());
            Session::flash('academic_period_errors', ['calendar_id' => $e->getMessage()]);
            Session::flash('academic_period_old', $data);
            $this->redirect('/admin/academic-settings');
            return;
        } catch (\Throwable $e) {
            error_log('[AdminController::academicSettingsUpdate] ' . $e->getMessage());
            Session::flash('error', 'Jadwal kalender akademik gagal disimpan. Periksa migrasi dan koneksi database.');
            Session::flash('academic_period_old', $data);
            $this->redirect($settingsUrl);
            return;
        }
        $this->redirectWithSuccess('/admin/academic-settings', 'Jadwal kalender akademik berhasil disimpan.');
    }

    private function studentFormData(): array
    {
        $status = $this->inputString('status', 'active');
        $academicStatus = $this->inputString('academic_status', 'aktif');
        return [
            'nim' => $this->inputString('nim', ''),
            'name' => $this->inputString('name', ''),
            'email' => strtolower($this->inputString('email', '')),
            'class' => $this->inputString('class', ''),
            'golongan' => $this->inputString('golongan', ''),
            'admission_year' => $this->inputString('admission_year', ''),
            'entry_term' => $this->inputString('entry_term', 'Ganjil'),
            'program' => $this->inputString('program', ''),
            'status' => in_array($status, ['active', 'inactive'], true) ? $status : '',
            'academic_status' => in_array($academicStatus, ['aktif', 'tidak_aktif', 'mengundurkan_diri', 'belum_membayar_ukt'], true)
                ? $academicStatus
                : '',
            'semester' => null,
        ];
    }

    private function validateStudentData(array $data): array
    {
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9-]{3,20}$/', $data['nim'])) {
            $errors['nim'] = 'NIM wajib diisi, hanya boleh berisi huruf, angka, atau tanda minus (3–20 karakter).';
        }
        if ($data['name'] === '' || mb_strlen($data['name']) < 3 || mb_strlen($data['name']) > 100
            || preg_match('/[\x00-\x1F\x7F]/', $data['name'])) {
            $errors['name'] = 'Nama wajib diisi (3–100 karakter) tanpa karakter kontrol.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 150
            || preg_match('/[\x00-\x1F\x7F]/', $data['email'])) {
            $errors['email'] = 'Email tidak valid atau melebihi 150 karakter.';
        }
        if (!preg_match('/^\d{4}$/', $data['admission_year'])
            || (int) $data['admission_year'] < 2000 || (int) $data['admission_year'] > (int) date('Y') + 1) {
            $errors['admission_year'] = 'Tahun angkatan tidak valid.';
        }
        if (!in_array($data['entry_term'], ['Ganjil', 'Genap'], true)) {
            $errors['entry_term'] = 'Semester awal masuk tidak valid.';
        }
        if ($data['program'] === '' || mb_strlen($data['program']) > 150) {
            $errors['program'] = 'Program studi wajib diisi (maksimal 150 karakter).';
        }
        if (mb_strlen($data['class']) > 20) {
            $errors['class'] = 'Kelas maksimal 20 karakter.';
        }
        if (mb_strlen($data['golongan'] ?? '') > 20) {
            $errors['golongan'] = 'Golongan maksimal 20 karakter.';
        }
        if ($data['status'] === '') {
            $errors['status'] = 'Status akun tidak valid.';
        }
        if ($data['academic_status'] === '') {
            $errors['academic_status'] = 'Status mahasiswa tidak valid.';
        }
        return $errors;
    }

    private function studentFormError(array $errors, array $data, string $redirect): void
    {
        Session::flash('error', 'Periksa kembali data mahasiswa.');
        Session::flash('field_errors', $errors);
        Session::flash('old', $data);
        $this->redirect($redirect);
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

        $semester = (new Semester())->forStudent((int) $id);
        $student['semester_display'] = $semester['name'] ?? 'Belum Memulai';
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
        if ($userModel->setStudentAccountStatus((int) $id, 'inactive')) {
            SecurityLogger::log('admin.student_deactivated', ['student_id' => (int) $id], 'warn');
            Session::flash('success', 'Akun mahasiswa dinonaktifkan. Riwayat dan tiket tetap tersimpan.');
        } else {
            Session::flash('error', 'Mahasiswa tidak ditemukan.');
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
        if ($userModel->setStudentAccountStatus((int) $id, 'active')) {
            SecurityLogger::log('admin.student_activated', ['student_id' => (int) $id], 'info');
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

        $categoryId = (int) $this->input('category_id', 0);
        if ($categoryId > 0 && !(new Category())->find($categoryId)) {
            Session::flash('error', 'Kategori proyek tidak valid.');
            $this->redirect('/admin/projects/create');
        }

        $projectModel = new Project();
        $data = [
            'title'         => trim((string) $this->input('title', '')),
            'description'   => trim((string) $this->input('description', '')),
            'short_desc'    => trim((string) $this->input('short_desc', '')),
            'category_id'   => $categoryId > 0 ? $categoryId : null,
            'semester_id'   => $semesterSelection['semester_id'],
            'is_all_semesters' => $semesterSelection['is_all_semesters'],
            'course_name'   => trim((string) $this->input('course_name', '')),
            'technologies'  => trim((string) $this->input('technologies', '')),
            'github_url'    => trim((string) $this->input('github_url', '')),
            'demo_url'      => trim((string) $this->input('demo_url', '')),
            'is_published'  => (string) $this->input('is_published', '1') === '0' ? 0 : 1,
            'created_by'    => Auth::id(),
        ];

        if ($data['title'] === '' || $data['description'] === '') {
            Session::flash('error', 'Judul dan deskripsi wajib diisi.');
            $this->redirect('/admin/projects/create');
        }
        if (mb_strlen($data['title']) > 200 || mb_strlen($data['short_desc']) > 300
            || mb_strlen($data['description']) > 20000
            || mb_strlen($data['course_name']) > 150 || mb_strlen($data['technologies']) > 500
            || mb_strlen($data['github_url']) > 500 || mb_strlen($data['demo_url']) > 500) {
            Session::flash('error', 'Beberapa isian proyek melebihi batas panjang karakter.');
            $this->redirect('/admin/projects/create');
        }
        if (($data['github_url'] !== '' && safe_external_url($data['github_url']) === null)
            || ($data['demo_url'] !== '' && safe_external_url($data['demo_url']) === null)) {
            Session::flash('error', 'Tautan GitHub dan demo harus menggunakan http:// atau https:// yang valid.');
            $this->redirect('/admin/projects/create');
        }

        $id = $projectModel->createProject($data);
        $createdProject = $projectModel->find($id);
        $projectUrl = !empty($createdProject['slug']) ? '/projects/' . $createdProject['slug'] : '/projects';

        $uploaded = $this->handleImageUpload($projectModel, $id);
        // Foto pertama yang diunggah otomatis menjadi cover.

        if (!empty($data['is_published'])) {
            (new Notification())->notifyActiveStudents(
                'project_published',
                'Proyek Baru di Katalog',
                'Proyek baru "' . $data['title'] . '" sudah dipublikasikan ke katalog. Cek detailnya dan simpan ke wishlist-mu!',
                'proj_pub_' . $id,
                $projectUrl
            );
        }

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

        $categoryId = (int) $this->input('category_id', 0);
        if ($categoryId > 0 && !(new Category())->find($categoryId)) {
            Session::flash('error', 'Kategori proyek tidak valid.');
            $this->redirect('/admin/projects/' . (int) $id . '/edit');
        }

        $data = [
            'title'         => trim((string) $this->input('title', '')),
            'description'   => trim((string) $this->input('description', '')),
            'short_desc'    => trim((string) $this->input('short_desc', '')),
            'category_id'   => $categoryId > 0 ? $categoryId : null,
            'semester_id'   => $semesterSelection['semester_id'],
            'is_all_semesters' => $semesterSelection['is_all_semesters'],
            'course_name'   => trim((string) $this->input('course_name', '')),
            'technologies'  => trim((string) $this->input('technologies', '')),
            'github_url'    => trim((string) $this->input('github_url', '')),
            'demo_url'      => trim((string) $this->input('demo_url', '')),
            'is_published'  => (string) $this->input('is_published', '1') === '0' ? 0 : 1,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($data['title'] === '' || $data['description'] === '') {
            Session::flash('error', 'Judul dan deskripsi wajib diisi.');
            $this->redirect('/admin/projects/' . (int) $id . '/edit');
        }
        if (mb_strlen($data['title']) > 200 || mb_strlen($data['short_desc']) > 300
            || mb_strlen($data['description']) > 20000
            || mb_strlen($data['course_name']) > 150 || mb_strlen($data['technologies']) > 500
            || mb_strlen($data['github_url']) > 500 || mb_strlen($data['demo_url']) > 500) {
            Session::flash('error', 'Beberapa isian proyek melebihi batas panjang karakter.');
            $this->redirect('/admin/projects/' . (int) $id . '/edit');
        }
        if (($data['github_url'] !== '' && safe_external_url($data['github_url']) === null)
            || ($data['demo_url'] !== '' && safe_external_url($data['demo_url']) === null)) {
            Session::flash('error', 'Tautan GitHub dan demo harus menggunakan http:// atau https:// yang valid.');
            $this->redirect('/admin/projects/' . (int) $id . '/edit');
        }

        $projectModel->update((int) $id, $data);

        if (empty($project['is_published']) && !empty($data['is_published'])) {
            $projectUrl = !empty($project['slug']) ? '/projects/' . $project['slug'] : '/projects';
            (new Notification())->notifyActiveStudents(
                'project_published',
                'Proyek Baru di Katalog',
                'Proyek "' . $data['title'] . '" kini sudah dipublikasikan di katalog. Yuk cek detailnya dan simpan ke wishlist!',
                'proj_pub_' . (int) $id,
                $projectUrl
            );
        }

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
        SecurityLogger::log('admin.project_deleted', ['project_id' => (int) $id], 'warn');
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
            'integrityDocuments' => $integrityModel->getAllDocuments(),
        ]);
    }

    public function warUpdate(): void
    {
        Auth::requireAdmin();
        if (!$this->validateCsrf()) {
            $this->backWithError('Token tidak valid.');
            return;
        }

        $parseStrictDateTime = static function (string $raw): ?\DateTimeImmutable {
            $raw = trim($raw);
            if ($raw === '') {
                return null;
            }
            $normalized = str_replace('T', ' ', $raw);
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $normalized)) {
                $normalized .= ':00';
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $normalized)) {
                return null;
            }
            $dt = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $normalized);
            return ($dt && $dt->format('Y-m-d H:i:s') === $normalized) ? $dt : null;
        };

        $startsRaw = $this->inputString('starts_at', '');
        $endsRaw = $this->inputString('ends_at', '');
        $startsDt = $startsRaw !== '' ? $parseStrictDateTime($startsRaw) : null;
        $endsDt = $endsRaw !== '' ? $parseStrictDateTime($endsRaw) : null;
        if (($startsRaw !== '' && $startsDt === null) || ($endsRaw !== '' && $endsDt === null)) {
            $this->backWithError('Format waktu tidak valid.');
            return;
        }
        if ($startsDt !== null && $endsDt !== null && $endsDt <= $startsDt) {
            $this->backWithError('Waktu berakhir harus setelah waktu mulai.');
            return;
        }
        $starts = $startsDt ? $startsDt->format('Y-m-d H:i:s') : null;
        $ends = $endsDt ? $endsDt->format('Y-m-d H:i:s') : null;

        $warModel = new WarSetting();
        $semesterModel = new Semester();
        $activeSemesterId = $this->inputInt('active_semester_id', 0);
        if ($activeSemesterId <= 0 || !$semesterModel->isValidId($activeSemesterId)) {
            $this->backWithError('Semester aktif wajib dipilih dan harus valid.');
            return;
        }

        $data = [
            'is_open'            => $this->inputString('is_open', '0') === '1' ? 1 : 0,
            'starts_at'          => $starts,
            'ends_at'            => $ends,
            'active_semester_id' => $activeSemesterId,
        ];

        $prevWar = $warModel->current();
        $prevStatus = $warModel->statusLabel($prevWar);

        $warModel->updateSettings($data, (int) Auth::id());

        $newWar = $warModel->current();
        $newStatus = $warModel->statusLabel($newWar);
        $notifModel = new Notification();
        $warPayload = Notification::buildWarPayload($newWar, $newStatus);
        if ($warPayload !== null) {
            $notifModel->notifyActiveStudents(
                $warPayload['type'],
                $warPayload['title'],
                $warPayload['message'],
                $warPayload['ref'],
                $warPayload['url']
            );
        } elseif ($newStatus === 'closed' && $prevStatus !== 'closed') {
            $notifModel->notifyActiveStudents(
                'war_closed',
                'Project War Ditutup',
                'Sesi Project War saat ini telah ditutup oleh Admin. Pantau pengumuman jadwal berikutnya di halaman Beranda.',
                'war_close_' . date('YmdHi'),
                '/'
            );
        }

        SecurityLogger::log('admin.war_updated', [
            'is_open'            => $data['is_open'],
            'active_semester_id' => $data['active_semester_id'],
            'starts_at'          => $data['starts_at'],
            'ends_at'            => $data['ends_at'],
            'status'             => $newStatus,
        ], 'info');
        Session::flash('success', 'Pengaturan Project War disimpan.');
        $this->redirect('/admin/war');
    }

    public function integrityUpload(): void
    {
        Auth::requireAdmin();
        $this->checkPostTooLarge('/admin/war');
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
            $this->inputString('title', ''),
            $this->inputString('description', '')
        );
        if (!empty($result['success'])) {
            SecurityLogger::log('admin.pakta_uploaded', ['title' => $this->inputString('title', '')], 'info');
        }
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
        if (!empty($result['success'])) {
            SecurityLogger::log('admin.pakta_published', ['document_id' => (int) $id], 'info');
            (new Notification())->notifyActiveStudents(
                'integrity_published',
                'Pakta Integritas Baru Tersedia',
                'Dokumen Pakta Integritas terbaru telah dipublikasikan oleh Admin. Cek informasinya melalui halaman Profil.',
                'int_pub_' . (int) $id,
                '/profile'
            );
        }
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
        if (!empty($result['success'])) {
            SecurityLogger::log('admin.pakta_unpublished', ['document_id' => (int) $id], 'info');
        }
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
        if (!empty($result['success'])) {
            SecurityLogger::log('admin.pakta_deleted', ['document_id' => (int) $id], 'warn');
        }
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
        $safeName = ltrim((string) preg_replace('/[^A-Za-z0-9_.-]/', '_', (string) ($document['original_name'] ?? '')), '.');
        if ($safeName === '' || !str_ends_with(strtolower($safeName), '.pdf')) {
            $safeName = 'pakta_integritas.pdf';
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $safeName . '"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header("Content-Security-Policy: default-src 'none'; object-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'none'");
        header('Cache-Control: private, no-store, max-age=0');
        header('Pragma: no-cache');
        readfile($path);
        exit;
    }

    public function claims(): void
    {
        Auth::requireAdmin();
        $semesterId = $this->queryString('semester_id', '');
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
        $statusRaw = $this->queryString('status', '');
        $status = in_array($statusRaw, ['pending', 'approved', 'rejected'], true) ? $statusRaw : '';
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

        $status = $this->inputString('status', '');
        $note = $this->inputString('admin_note', '');
        $penalty = $this->inputString('penalty_points', '');
        if (!in_array($status, ['approved', 'rejected'], true)) {
            Session::flash('error', 'Keputusan tinjauan tidak valid.');
            $this->redirect('/admin/violations');
            return;
        }
        if (mb_strlen($note) > 1000) {
            Session::flash('error', 'Catatan admin maksimal 1000 karakter.');
            $this->redirect('/admin/violations');
            return;
        }

        $penaltyVal = null;
        if ($status === 'approved') {
            if ($penalty === '' || !is_numeric($penalty)) {
                Session::flash('error', 'Poin pengurangan nilai wajib berupa angka (0–100) saat menyetujui sanksi.');
                $this->redirect('/admin/violations');
                return;
            }
            $penaltyFloat = (float) $penalty;
            if (!is_finite($penaltyFloat) || $penaltyFloat < 0 || $penaltyFloat > 100) {
                Session::flash('error', 'Poin pengurangan nilai harus berada di antara 0 sampai 100.');
                $this->redirect('/admin/violations');
                return;
            }
            $penaltyVal = round($penaltyFloat, 2);
        }

        $violationModel = new ClaimViolation();
        $violation = $violationModel->findWithProject((int) $id);
        $ok = $violationModel->review((int) $id, $status, $penaltyVal, $note !== '' ? $note : null, (int) Auth::id());
        if ($ok) {
            SecurityLogger::log('admin.violation_reviewed', [
                'violation_id' => (int) $id,
                'decision'     => $status,
                'penalty'      => $penaltyVal,
            ], 'info');
            if ($violation && !empty($violation['user_id'])) {
                $projTitle = trim((string) ($violation['project_title'] ?? ''));
                $projPart = $projTitle !== '' ? ' pada proyek "' . $projTitle . '"' : '';
                $notePart = $note !== '' ? ' Catatan Admin: ' . $note : '';
                if ($status === 'approved') {
                    $penPart = $penaltyVal !== null ? ' dengan pengurangan ' . $penaltyVal . ' poin' : '';
                    (new Notification())->createUnique(
                        (int) $violation['user_id'],
                        'violation_approved',
                        'Hasil Tinjauan Pelanggaran Klaim',
                        'Laporan percobaan klaim ganda' . $projPart . ' disetujui sebagai pelanggaran' . $penPart . '.' . $notePart,
                        'viol_' . (int) $id,
                        '/profile'
                    );
                } elseif ($status === 'rejected') {
                    (new Notification())->createUnique(
                        (int) $violation['user_id'],
                        'violation_rejected',
                        'Laporan Pelanggaran Ditolak',
                        'Laporan percobaan klaim ganda' . $projPart . ' ditolak oleh Admin dan tidak dikenai sanksi.' . $notePart,
                        'viol_' . (int) $id,
                        '/profile'
                    );
                }
            }
            Session::flash('success', 'Pelanggaran berhasil ditinjau.');
        } else {
            Session::flash('error', 'Gagal meninjau pelanggaran (mungkin sudah diproses).');
        }
        $this->redirect('/admin/violations');
    }
}