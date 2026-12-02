<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Helpers\ImageUploader;
use App\Models\User;
use App\Models\Project;
use App\Models\ProjectClaim;
use App\Models\WarSetting;
use App\Models\ProjectGroup;
use App\Models\IntegrityDocument;

class ProfileController extends Controller
{
    public function redirectPasswordChange(): void
    {
        Auth::requireStudent();
        $this->redirect('/profile/edit#security');
    }

    public function viewIntegrity(): void
    {
        Auth::requireStudent();
        $this->serveIntegrity(false);
    }

    public function downloadIntegrity(): void
    {
        Auth::requireStudent();
        $this->serveIntegrity(true);
    }

    private function serveIntegrity(bool $download): void
    {
        $document = (new IntegrityDocument())->latestPublished();
        $path = $document ? (new IntegrityDocument())->storagePath($document) : null;
        if (!$path) {
            http_response_code(404);
            echo 'Dokumen Pakta Integritas belum tersedia.';
            return;
        }
        $originalName = preg_replace('/[^A-Za-z0-9_.-]/', '_', (string) $document['original_name']);
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $originalName . '"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    public function index(): void
    {
        Auth::requireStudent();
        $user = Auth::user();
        $group = (new ProjectGroup())->resolveLoginGroup((int) Auth::id());
        $groupId = (int) ($group['id'] ?? 0);
        Session::set('group_id', $groupId > 0 ? $groupId : null);

        $claimModel = new ProjectClaim();
        $warModel = new WarSetting();
        $claims = $claimModel->getForStudent((int) Auth::id(), $groupId);
        $myProjects = $claimModel->getProjectsForStudent((int) Auth::id(), $groupId);
        $war = $warModel->current();
        $studentSemester = (new \App\Models\Semester())->forStudent((int) Auth::id());
        $academicYear = $studentSemester['academic_year'] ?? null;
        $academicTerm = $studentSemester['term'] ?? null;
        $activeClaim = $studentSemester
            ? $claimModel->findForStudentAndSemester((int) Auth::id(), $groupId, (int) $studentSemester['id'])
            : null;
        $groupSemesterId = (int) ($group['semester_id'] ?? 0);
        $claimedGroupSemesters = [];
        foreach ($claims as $claim) {
            if (!empty($claim['group_id'])
                && ($claim['status'] ?? '') === 'claimed'
                && ($claim['claimed_academic_year'] ?? null) === $academicYear
                && ($claim['claimed_term'] ?? null) === $academicTerm) {
                $claimedGroupSemesters[] = (int) $claim['semester_id'];
            }
        }
        foreach ($claims as &$claim) {
            $claim['can_link_to_group'] = $groupId > 0
                && empty($claim['group_id'])
                && ($claim['status'] ?? '') === 'claimed'
                && ($claim['claimed_academic_year'] ?? null) === $academicYear
                && ($claim['claimed_term'] ?? null) === $academicTerm
                && (int) $claim['semester_id'] === $groupSemesterId
                && !in_array((int) $claim['semester_id'], $claimedGroupSemesters, true);
        }
        unset($claim);

        $teams = $this->teamsForUser($groupId);
        $integrityDocument = (new IntegrityDocument())->latestPublished();
        $groupModel = new ProjectGroup();
        $invitations = $groupModel->invitationsForUser((int) Auth::id());
        $pendingInvitations = $groupId > 0
            ? $groupModel->pendingInvitations($groupId)
            : [];

        $this->view('student/profile', [
            'title'       => 'Profil Saya - TIF Hub',
            'user'        => $user,
            'teams'       => $teams,
            'myProjects'  => $myProjects,
            'claims'      => $claims,
            'activeClaim' => $activeClaim,
            'groupSemesterId' => $groupSemesterId,
            'war'         => $war,
            'integrityDocument' => $integrityDocument,
            'invitations' => $invitations,
            'pendingInvitations' => $pendingInvitations,
        ]);
    }

    /**
     * Susun profil kelompok dan roster identitas mahasiswanya.
     */
    private function teamsForUser(int $groupId): array
    {
        $groupModel = new ProjectGroup();
        $group = $groupModel->findActive($groupId);
        if (!$group) {
            return [];
        }

        $userId = (int) Auth::id();
        $isManager = (int) ($group['account_user_id'] ?? 0) === $userId
            || (int) ($group['manager_user_id'] ?? 0) === $userId
            || (int) ($group['created_by_user_id'] ?? 0) === $userId;
        $leaderId = (int) ($group['leader_user_id'] ?? 0);
        $members = $groupModel->members($groupId);
        foreach ($members as &$member) {
            $member['role_in_project'] = $leaderId > 0
                && (int) ($member['student_user_id'] ?? $member['id'] ?? 0) === $leaderId
                ? 'Ketua' : 'Anggota';
        }
        unset($member);
        $leaderMembers = array_values(array_filter($members, static fn(array $member): bool =>
            !empty($member['student_user_id']) && ($member['user_status'] ?? '') === 'active'
        ));

        return [[
            'id'      => $groupId,
            'title'   => (string) $group['name'],
            'slug'    => '',
            'role'    => $leaderId === $userId ? 'Ketua' : 'Anggota',
            'is_manager' => $isManager,
            'leader_id' => $leaderId,
            'semester_id' => (int) ($group['semester_id'] ?? 0),
            'members' => $members,
            'leader_members' => $leaderMembers,
        ]];
    }

    /**
     * Ganti foto profil
     */
    public function updateAvatar(): void
    {
        Auth::requireStudent();

        // Jika file melebihi post_max_size, PHP mengosongkan $_POST dan $_FILES
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->profileError('Ukuran foto melebihi batas server. Gunakan foto yang lebih kecil.');
        }
        if (!$this->validateCsrf()) {
            $this->profileError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $result = ImageUploader::saveAvatar('avatar');
        if ($result['error'] !== null) {
            $this->profileError($result['error']);
        }

        $userId = (int) Auth::id();
        $userModel = new User();
        $old = $userModel->find($userId)['avatar'] ?? null;

        $userModel->update($userId, ['avatar' => $result['filename']]);
        ImageUploader::deleteAvatar($old);
        Session::set('user_avatar', $result['filename']);

        $this->redirectWithSuccess('/profile', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil (kembali ke inisial)
     */
    public function removeAvatar(): void
    {
        Auth::requireStudent();

        if (!$this->validateCsrf()) {
            $this->profileError('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $userId = (int) Auth::id();
        $userModel = new User();
        $old = $userModel->find($userId)['avatar'] ?? null;

        $userModel->update($userId, ['avatar' => null]);
        ImageUploader::deleteAvatar($old);
        Session::set('user_avatar', '');

        $this->redirectWithSuccess('/profile', 'Foto profil dihapus.');
    }

    // ------------------------------------------------------------
    // Edit akun
    // ------------------------------------------------------------

    /**
     * Halaman edit akun (data diri + ganti password)
     */
    public function edit(): void
    {
        Auth::requireStudent();
        $user = Auth::user();
        $row  = (new User())->find((int) $user['id']) ?? [];

        $old    = Session::flash('old');
        $errors = Session::flash('field_errors');
        $tab    = Session::flash('tab');
        $group  = (new ProjectGroup())->resolveLoginGroup((int) Auth::id());
        $groupId = (int) ($group['id'] ?? 0);
        Session::set('group_id', $groupId > 0 ? $groupId : null);
        $teams  = $this->teamsForUser($groupId);
        $groupModel = new ProjectGroup();
        $invitations = $groupModel->invitationsForUser((int) Auth::id());
        $pendingInvitations = $groupId > 0
            ? $groupModel->pendingInvitations($groupId)
            : [];

        $this->view('student/profile_edit', [
            'title'   => 'Edit Profil - TIF Hub',
            'user'    => $user,
            'row'     => $row,
            'old'     => is_array($old) ? $old : [],
            'errors'  => is_array($errors) ? $errors : [],
            'tab'     => in_array($tab, ['profile', 'security', 'members'], true) ? $tab : 'profile',
            'teams'   => $teams,
            'teamCnt' => count($teams),
            'csrf'    => Session::getCsrfToken(),
            'invitations' => $invitations,
            'pendingInvitations' => $pendingInvitations,
        ]);
    }

    /**
     * Simpan perubahan data diri
     */
    public function update(): void
    {
        Auth::requireStudent();

        if (!$this->validateCsrf()) {
            $this->editError('profile', ['_' => 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.']);
        }

        $this->editError('profile', [
            '_' => 'Identitas akademik hanya dapat diperbarui oleh Admin.',
        ]);
    }

    /**
     * Ganti password (wajib password lama)
     */
    public function updatePassword(): void
    {
        Auth::requireStudent();

        if (!$this->validateCsrf()) {
            $this->editError('security', ['_' => 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.']);
        }

        $userId    = (int) Auth::id();
        $userModel = new User();
        $row       = $userModel->find($userId);

        $current = (string) $this->input('current_password', '');
        $new     = (string) $this->input('new_password', '');
        $confirm = (string) $this->input('new_password_confirm', '');

        $errors = [];

        if (!$row || $current === '' || !$userModel->verifyPassword($current, $row['password'])) {
            $errors['current_password'] = 'Password saat ini salah.';
        }

        if (strlen($new) < 8) {
            $errors['new_password'] = 'Password baru minimal 8 karakter.';
        } elseif ($current !== '' && hash_equals($current, $new)) {
            $errors['new_password'] = 'Password baru tidak boleh sama dengan yang lama.';
        }

        if ($new !== $confirm) {
            $errors['new_password_confirm'] = 'Konfirmasi password tidak cocok.';
        }

        if ($errors) {
            $this->editError('security', $errors);
        }

        if (!$userModel->updateStudentPassword($userId, $new)) {
            throw new \RuntimeException('Password mahasiswa gagal diperbarui.');
        }

        // Ganti ID session setelah perubahan kredensial
        session_regenerate_id(true);
        Session::set('must_change_password', false);

        $this->redirectWithSuccess('/profile/edit#security', 'Password berhasil diganti.');
    }

    /**
     * Kembali ke halaman edit dengan pesan error per kolom
     */
    private function editError(string $tab, array $errors, array $old = []): void
    {
        Session::flash('error', $errors['_'] ?? 'Periksa kembali isian kamu, ada yang belum sesuai.');
        Session::flash('field_errors', $errors);
        Session::flash('tab', $tab);
        if ($old) {
            Session::flash('old', $old);
        }
        $this->redirect('/profile/edit');
    }

    // ------------------------------------------------------------
    // Kelompok individu: membuat, mengundang, dan mengelola anggota secara eksplisit
    // ------------------------------------------------------------

    public function createGroup(): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $name = trim((string) $this->input('name', ''));
        $result = (new ProjectGroup())->createForUser((int) Auth::id(), $name);
        if ($result['success'] && !empty($result['group_id'])) {
            Session::set('group_id', (int) $result['group_id']);
        }
        $this->teamResult((bool) $result['success'], $result['message']);
    }

    public function linkClaimToGroup(string $id): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            Session::flash('error', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
            $this->redirect('/profile#tickets');
        }

        $group = (new ProjectGroup())->resolveLoginGroup((int) Auth::id());
        $groupId = (int) ($group['id'] ?? 0);
        if ($groupId <= 0) {
            Session::flash('error', 'Kelompok aktif tidak tersedia.');
            $this->redirect('/profile#tickets');
        }

        $result = (new ProjectClaim())->linkToGroup((int) $id, (int) Auth::id(), $groupId);
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('/profile#tickets');
    }

    public function updateGroupName(): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $groupId = (int) Auth::groupId();
        if ($groupId <= 0) {
            $this->teamResult(false, 'Profil kelompok tidak tersedia.');
        }

        $name = $this->input('name', '');
        $res = (new ProjectGroup())->renameGroup(
            $groupId,
            (int) Auth::id(),
            is_string($name) ? $name : ''
        );
        $this->teamResult($res['success'], $res['message']);
    }

    /**
     * Cari mahasiswa aktif yang belum menjadi anggota kelompok lain.
     */
    public function searchStudents(): void
    {
        Auth::requireStudent();

        $groupId = (int) Auth::groupId();
        $group = (new ProjectGroup())->findActive($groupId);
        if (!$group || !(new ProjectGroup())->canManage($groupId, (int) Auth::id())) {
            $this->json(['results' => []], 403);
        }

        $q = trim((string) $this->query('q', ''));
        if (mb_strlen($q) < 2) {
            $this->json(['results' => []]);
        }

        $rows = (new ProjectGroup())->searchAvailableStudents($q, $groupId, 8);
        $message = null;
        if (!$rows) {
            $exactUser = (new User())->findByNim($q);
            if (!$exactUser && mb_strlen($q) >= 3) {
                $users = (new User())->searchAvailableStudents($q, 8);
                $exactUser = $users[0] ?? null;
            }
            if ($exactUser) {
                $db = \App\Core\Database::getInstance();
                $stmt = $db->prepare(
                    "SELECT pg.name
                     FROM project_group_members gm
                     JOIN project_groups pg ON pg.id = gm.group_id
                     WHERE gm.student_user_id = ? AND pg.status = 'active'
                     LIMIT 1"
                );
                $stmt->execute([(int) $exactUser['id']]);
                $existingGroup = $stmt->fetch();
                if ($existingGroup) {
                    $message = (string) $exactUser['name'] . ' sudah tergabung aktif dalam kelompok ' . $existingGroup['name'] . '.';
                }
            }
            if ($message === null) {
                $message = 'Tidak ada mahasiswa yang memenuhi syarat. Hanya mahasiswa berstatus akademik Aktif yang dapat diundang.';
            }
        }
        $this->json(['message' => $message, 'results' => array_map(fn($r) => [
            'id'    => (int) $r['id'],
            'name'  => (string) $r['name'],
            'nim'   => (string) ($r['nim'] ?? ''),
        ], $rows)]);
    }

    public function sendInvitation(): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid.');
        }
        $inviteeId = (int) $this->input('user_id', 0);
        $res = (new ProjectGroup())->sendInvitation(
            (int) Auth::groupId(),
            (int) Auth::id(),
            $inviteeId
        );
        $this->teamResult($res['success'], $res['message']);
    }

    public function acceptInvitation(string $id): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid.');
        }
        $res = (new ProjectGroup())->resolveInvitation((int) $id, (int) Auth::id(), 'accepted');
        if ($res['success']) {
            $group = (new ProjectGroup())->resolveLoginGroup((int) Auth::id());
            if (!$group) {
                $this->teamResult(false, 'Undangan berhasil diproses, tetapi keanggotaan kelompok tidak dapat dimuat.');
            }
            Session::set('group_id', (int) $group['id']);
        }
        $this->teamResult($res['success'], $res['message']);
    }

    public function rejectInvitation(string $id): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid.');
        }
        $res = (new ProjectGroup())->resolveInvitation((int) $id, (int) Auth::id(), 'rejected');
        $this->teamResult($res['success'], $res['message']);
    }

    public function cancelInvitation(string $id): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid.');
        }
        $res = (new ProjectGroup())->cancelInvitation((int) $id, (int) Auth::id());
        $this->teamResult($res['success'], $res['message']);
    }

    public function updateGroupLeader(): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid.');
        }
        $leader = trim((string) $this->input('leader_user_id', ''));
        $leaderId = $leader === '' ? null : (int) $leader;
        $res = (new ProjectGroup())->setLeader(
            (int) Auth::groupId(),
            (int) Auth::id(),
            $leaderId
        );
        $this->teamResult($res['success'], $res['message']);
    }

    public function addMember(string $id): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $groupId = (int) Auth::groupId();
        if ($groupId <= 0) {
            $this->teamResult(false, 'Profil kelompok tidak tersedia.');
        }

        $res = (new ProjectGroup())->sendInvitation(
            $groupId,
            (int) Auth::id(),
            (int) $this->input('user_id', 0)
        );
        $this->teamResult($res['success'], $res['message']);
    }

    public function addManualMember(): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $groupId = (int) Auth::groupId();
        if ($groupId <= 0) {
            $this->teamResult(false, 'Profil kelompok tidak tersedia.');
        }

        $this->teamResult(false, 'Anggota harus ditambahkan melalui undangan akun mahasiswa.');
    }

    public function removeMember(string $id): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $groupId = (int) Auth::groupId();
        if ($groupId <= 0) {
            $this->teamResult(false, 'Profil kelompok tidak tersedia.');
        }

        $res = (new ProjectGroup())->removeMember(
            $groupId,
            (int) Auth::id(),
            (int) $this->input('membership_id', 0)
        );
        $this->teamResult($res['success'], $res['message']);
    }

    public function updateMember(string $id): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $groupId = (int) Auth::groupId();
        if ($groupId <= 0) {
            $this->teamResult(false, 'Profil kelompok tidak tersedia.');
        }

        $name = (string) $this->input('member_name', '');
        $nim = (string) $this->input('member_nim', '');
        $class = (string) $this->input('member_class', '');
        $res = (new ProjectGroup())->updateMemberDetails(
            $groupId,
            (int) Auth::id(),
            (int) $this->input('membership_id', 0),
            $name,
            $nim,
            $class
        );
        if ($res['success'] && (int) ($res['student_user_id'] ?? 0) === (int) Auth::id()) {
            Session::set('user_name', trim($name));
            Session::set('user_nim', trim($nim));
            Session::set('user_class', strtoupper(trim($class)) ?: null);
        }
        $this->teamResult($res['success'], $res['message']);
    }

    /**
     * Anggota (bukan Ketua) keluar dari kelompok sendiri
     */
    public function leaveProject(string $id): void
    {
        Auth::requireStudent();
        if (!$this->validateCsrf()) {
            $this->teamResult(false, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $projectId = (int) $id;
        $me = (int) Auth::id();
        $projectModel = new Project();
        if (!$projectModel->isMember($projectId, $me)) {
            $this->teamResult(false, 'Kamu bukan anggota kelompok ini.');
        }

        $res = $projectModel->removeMember($projectId, $me);
        $this->teamResult($res['success'], $res['success'] ? 'Kamu sudah keluar dari kelompok.' : $res['message']);
    }

    private function teamResult(bool $ok, string $message): void
    {
        Session::flash($ok ? 'success' : 'error', $message);
        $from = (string) $this->input('_from', '');
        $this->redirect($from === 'settings' ? '/profile/edit#members' : '/profile#kelompok');
    }

    /** Pesan error lalu kembali ke halaman profil */
    private function profileError(string $message): void
    {
        Session::flash('error', $message);
        $this->redirect('/profile');
    }
}