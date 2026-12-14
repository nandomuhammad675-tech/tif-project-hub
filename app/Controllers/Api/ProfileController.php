<?php

namespace App\Controllers\Api;

use App\Helpers\ImageUploader;
use App\Helpers\RateLimiter;
use App\Helpers\SecurityLogger;
use App\Models\ProjectGroup;
use App\Models\User;

/**
 * Profile & Group API Controller untuk halaman Edit Akun aplikasi mobile TIF Hub.
 * Menyamakan fitur Edit Profil web (Data Diri, Hapus Foto, Biodata Admin, dan
 * Pengelolaan Anggota Kelompok mahasiswa) secara aman menggunakan model inti yang sama.
 */
class ProfileController extends ApiController
{
    /**
     * GET /api.php/profile/overview
     */
    public function overview(): never
    {
        $user = $this->requireAuth();
        $userId = (int) $user['id'];
        $isStudent = ($user['role'] ?? '') === 'mahasiswa';

        $freshRow = (new User())->find($userId) ?: $user;
        $userData = $this->serializeUser($freshRow);
        $userData['entry_term'] = isset($freshRow['entry_term']) && $freshRow['entry_term'] !== ''
            ? (string) $freshRow['entry_term']
            : null;
        $userData['academic_status'] = isset($freshRow['academic_status']) && $freshRow['academic_status'] !== ''
            ? (string) $freshRow['academic_status']
            : null;
        $userData['status'] = (string) ($freshRow['status'] ?? 'active');

        $groupPayload = null;
        $invitations = [];
        $pendingInvitations = [];

        if ($isStudent) {
            $groupModel = new ProjectGroup();
            $group = $groupModel->resolveLoginGroup($userId);
            $groupId = (int) ($group['id'] ?? 0);

            if ($groupId > 0) {
                $activeGroup = $groupModel->findActive($groupId);
                if ($activeGroup) {
                    $leaderId = (int) ($activeGroup['leader_user_id'] ?? 0);
                    $isManager = $groupModel->canManage($groupId, $userId);
                    $membersRaw = $groupModel->members($groupId);

                    $members = array_map(static function (array $m) use ($leaderId, $userId): array {
                        $studentId = !empty($m['student_user_id'])
                            ? (int) $m['student_user_id']
                            : (!empty($m['id']) ? (int) $m['id'] : null);
                        $isLeader = $leaderId > 0 && $studentId !== null && $studentId === $leaderId;
                        return [
                            'membership_id'   => (int) ($m['membership_id'] ?? 0),
                            'student_user_id' => $studentId,
                            'name'            => (string) ($m['name'] ?? ''),
                            'nim'             => isset($m['nim']) && $m['nim'] !== '' ? (string) $m['nim'] : null,
                            'class'           => isset($m['class']) && $m['class'] !== '' ? (string) $m['class'] : null,
                            'role_in_project' => $isLeader ? 'Ketua' : 'Anggota',
                            'is_me'           => $studentId !== null && $studentId === $userId,
                            'is_active_user'  => !empty($m['student_user_id']) && ($m['user_status'] ?? '') === 'active',
                        ];
                    }, $membersRaw);

                    $groupPayload = [
                        'id'          => $groupId,
                        'name'        => (string) ($activeGroup['name'] ?? ''),
                        'role'        => $leaderId === $userId ? 'Ketua' : 'Anggota',
                        'is_manager'  => $isManager,
                        'leader_id'   => $leaderId > 0 ? $leaderId : null,
                        'semester_id' => (int) ($activeGroup['semester_id'] ?? 0),
                        'members'     => $members,
                    ];
                }

                $pendingRaw = $groupModel->pendingInvitations($groupId);
                $pendingInvitations = array_map(static fn(array $inv): array => [
                    'id'    => (int) ($inv['id'] ?? 0),
                    'name'  => (string) ($inv['name'] ?? ''),
                    'nim'   => isset($inv['nim']) && $inv['nim'] !== '' ? (string) $inv['nim'] : null,
                    'class' => isset($inv['class']) && $inv['class'] !== '' ? (string) $inv['class'] : null,
                ], $pendingRaw);
            }

            $incomingRaw = $groupModel->invitationsForUser($userId);
            $invitations = array_map(static fn(array $inv): array => [
                'id'           => (int) ($inv['id'] ?? 0),
                'group_id'     => (int) ($inv['group_id'] ?? 0),
                'group_name'   => (string) ($inv['group_name'] ?? ''),
                'inviter_name' => (string) ($inv['inviter_name'] ?? ''),
            ], $incomingRaw);
        }

        $this->ok([
            'user'                => $userData,
            'group'               => $groupPayload,
            'invitations'         => $invitations,
            'pending_invitations' => $pendingInvitations,
        ], 'Profil dimuat.');
    }

    /**
     * POST /api.php/profile/update
     * Admin dapat memperbarui nama & email; identitas akademik mahasiswa diatur Admin.
     */
    public function updateProfile(): never
    {
        $user = $this->requireAuth();
        $userId = (int) $user['id'];

        if (($user['role'] ?? '') !== 'admin') {
            $this->error('Identitas akademik hanya dapat diperbarui oleh Admin.', 403);
        }

        $userModel = new User();
        $name = $this->bodyString('name', '');
        $email = strtolower($this->bodyString('email', ''));

        if ($name === '' || mb_strlen($name, 'UTF-8') < 3) {
            $this->error('Nama lengkap minimal 3 karakter.', 422);
        }
        if (mb_strlen($name, 'UTF-8') > 100 || preg_match('/[\x00-\x1F\x7F]/', $name)) {
            $this->error('Nama lengkap tidak valid atau terlalu panjang.', 422);
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\x00-\x1F\x7F]/', $email)) {
            $this->error('Format email tidak valid.', 422);
        }
        if (mb_strlen($email, 'UTF-8') > 150) {
            $this->error('Email maksimal 150 karakter.', 422);
        }

        $existing = $userModel->findByEmail($email);
        if ($existing && (int) $existing['id'] !== $userId) {
            $this->error('Email ini sudah digunakan akun lain.', 422);
        }

        $userModel->update($userId, [
            'name'       => $name,
            'email'      => $email,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $fresh = $userModel->find($userId) ?: $user;
        SecurityLogger::log('api.profile_updated', ['user_id' => $userId], 'info');

        $this->ok([
            'user' => $this->serializeUser($fresh),
        ], 'Biodata akun berhasil diperbarui.');
    }

    /**
     * POST /api.php/profile/avatar (multipart/form-data field: avatar)
     */
    public function updateAvatar(): never
    {
        $user = $this->requireAuth();
        $userId = (int) $user['id'];

        $avatarRateKey = 'api_avatar:' . $userId . '|' . RateLimiter::clientIp();
        $avatarLimit = RateLimiter::check($avatarRateKey, 10, 600);
        if ($avatarLimit['blocked']) {
            SecurityLogger::log('api.avatar_rate_limited', ['user_id' => $userId], 'warn');
            $this->error('Terlalu banyak percobaan unggah foto. Coba lagi beberapa menit lagi.', 429);
        }
        RateLimiter::hit($avatarRateKey, 600);

        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->error('Ukuran foto melebihi batas server. Gunakan foto yang lebih kecil (maks. 2 MB).', 413);
        }

        $result = ImageUploader::saveAvatar('avatar');
        if ($result['error'] !== null) {
            $this->error((string) $result['error'], 422);
        }

        $userModel = new User();
        $row = $userModel->find($userId);
        $old = $row['avatar'] ?? null;

        $userModel->update($userId, ['avatar' => $result['filename']]);
        ImageUploader::deleteAvatar($old);

        $fresh = $userModel->find($userId) ?: $user;
        SecurityLogger::log('api.avatar_updated', ['user_id' => $userId], 'info');

        $this->ok([
            'user' => $this->serializeUser($fresh),
        ], 'Foto profil berhasil diperbarui.');
    }

    /**
     * POST /api.php/profile/avatar/remove
     */
    public function removeAvatar(): never
    {
        $user = $this->requireAuth();
        $userId = (int) $user['id'];
        $userModel = new User();
        $row = $userModel->find($userId);
        $old = $row['avatar'] ?? null;

        $userModel->update($userId, ['avatar' => null]);
        ImageUploader::deleteAvatar($old);

        $fresh = $userModel->find($userId) ?: $user;
        $this->ok([
            'user' => $this->serializeUser($fresh),
        ], 'Foto profil dihapus.');
    }

    /**
     * POST /api.php/profile/group/create
     */
    public function createGroup(): never
    {
        $user = $this->requireStudentAuth();
        $name = $this->bodyString('name', '');
        $res = (new ProjectGroup())->createForUser((int) $user['id'], $name);
        if (empty($res['success'])) {
            $this->error((string) ($res['message'] ?? 'Gagal membuat kelompok.'), 422);
        }
        $this->ok(['group_id' => (int) ($res['group_id'] ?? 0)], (string) $res['message']);
    }

    /**
     * POST /api.php/profile/group/name
     */
    public function updateGroupName(): never
    {
        $user = $this->requireStudentAuth();
        $userId = (int) $user['id'];
        $groupId = $this->resolveStudentGroupId($userId);
        if ($groupId <= 0) {
            $this->error('Profil kelompok tidak tersedia.', 404);
        }

        $name = $this->bodyString('name', '');
        $res = (new ProjectGroup())->renameGroup($groupId, $userId, $name);
        if (empty($res['success'])) {
            $this->error((string) ($res['message'] ?? 'Gagal mengubah nama kelompok.'), 422);
        }
        $this->ok([], (string) $res['message']);
    }

    /**
     * POST /api.php/profile/group/leader
     */
    public function updateGroupLeader(): never
    {
        $user = $this->requireStudentAuth();
        $userId = (int) $user['id'];
        $groupId = $this->resolveStudentGroupId($userId);
        if ($groupId <= 0) {
            $this->error('Profil kelompok tidak tersedia.', 404);
        }

        $rawLeader = $this->bodyString('leader_user_id', '');
        $leaderId = $rawLeader === '' ? null : (int) $rawLeader;
        $res = (new ProjectGroup())->setLeader($groupId, $userId, $leaderId);
        if (empty($res['success'])) {
            $this->error((string) ($res['message'] ?? 'Gagal memperbarui ketua kelompok.'), 422);
        }
        $this->ok([], (string) $res['message']);
    }

    /**
     * GET /api.php/profile/students/search?q=...
     */
    public function searchStudents(): never
    {
        $user = $this->requireStudentAuth();
        $userId = (int) $user['id'];
        $groupModel = new ProjectGroup();
        $groupId = $this->resolveStudentGroupId($userId);
        $group = $groupId > 0 ? $groupModel->findActive($groupId) : null;

        if (!$group || !$groupModel->canManage($groupId, $userId)) {
            $this->error('Hanya pengelola kelompok yang dapat mencari anggota.', 403);
        }

        $rateKey = 'api_student_search:' . $userId;
        $limit = RateLimiter::check($rateKey, 60, 60);
        if ($limit['blocked']) {
            $this->error('Terlalu banyak pencarian. Tunggu sebentar lalu coba lagi.', 429);
        }
        RateLimiter::hit($rateKey, 60);

        $q = $this->queryString('q', '');
        if (mb_strlen($q, 'UTF-8') < 2 || mb_strlen($q, 'UTF-8') > 100) {
            $this->ok(['results' => []], 'Masukkan minimal 2 karakter.');
        }

        $rows = $groupModel->searchAvailableStudents($q, $groupId, 8);
        $results = array_map(static fn(array $r): array => [
            'id'    => (int) ($r['id'] ?? 0),
            'name'  => (string) ($r['name'] ?? ''),
            'nim'   => isset($r['nim']) && $r['nim'] !== '' ? (string) $r['nim'] : null,
            'class' => isset($r['class']) && $r['class'] !== '' ? (string) $r['class'] : null,
        ], $rows);

        $message = empty($results)
            ? 'Tidak ada mahasiswa aktif yang tersedia dengan kata kunci tersebut.'
            : 'Hasil pencarian dimuat.';
        $this->ok(['results' => $results], $message);
    }

    /**
     * POST /api.php/profile/invitations/send
     */
    public function sendInvitation(): never
    {
        $user = $this->requireStudentAuth();
        $userId = (int) $user['id'];
        $groupId = $this->resolveStudentGroupId($userId);
        if ($groupId <= 0) {
            $this->error('Profil kelompok tidak tersedia.', 404);
        }

        $inviteRateKey = 'api_invite:' . $userId;
        $inviteLimit = RateLimiter::check($inviteRateKey, 15, 600);
        if ($inviteLimit['blocked']) {
            SecurityLogger::log('api.invite_rate_limited', ['user_id' => $userId], 'warn');
            $this->error('Terlalu banyak undangan dikirim. Coba lagi beberapa menit lagi.', 429);
        }
        RateLimiter::hit($inviteRateKey, 600);

        $inviteeId = (int) ($this->body()['user_id'] ?? 0);
        $res = (new ProjectGroup())->sendInvitation($groupId, $userId, $inviteeId);
        if (empty($res['success'])) {
            $this->error((string) ($res['message'] ?? 'Gagal mengirim undangan.'), 422);
        }
        $this->ok([], (string) $res['message']);
    }

    /**
     * POST /api.php/profile/invitations/{id}/accept
     */
    public function acceptInvitation(string $id): never
    {
        $user = $this->requireStudentAuth();
        if (!ctype_digit($id)) {
            $this->error('ID undangan tidak valid.', 422);
        }
        $res = (new ProjectGroup())->resolveInvitation((int) $id, (int) $user['id'], 'accepted');
        if (empty($res['success'])) {
            $this->error((string) ($res['message'] ?? 'Gagal menerima undangan.'), 422);
        }
        $this->ok([], (string) $res['message']);
    }

    /**
     * POST /api.php/profile/invitations/{id}/reject
     */
    public function rejectInvitation(string $id): never
    {
        $user = $this->requireStudentAuth();
        if (!ctype_digit($id)) {
            $this->error('ID undangan tidak valid.', 422);
        }
        $res = (new ProjectGroup())->resolveInvitation((int) $id, (int) $user['id'], 'rejected');
        if (empty($res['success'])) {
            $this->error((string) ($res['message'] ?? 'Gagal menolak undangan.'), 422);
        }
        $this->ok([], (string) $res['message']);
    }

    /**
     * POST /api.php/profile/invitations/{id}/cancel
     */
    public function cancelInvitation(string $id): never
    {
        $user = $this->requireStudentAuth();
        if (!ctype_digit($id)) {
            $this->error('ID undangan tidak valid.', 422);
        }
        $res = (new ProjectGroup())->cancelInvitation((int) $id, (int) $user['id']);
        if (empty($res['success'])) {
            $this->error((string) ($res['message'] ?? 'Gagal membatalkan undangan.'), 422);
        }
        $this->ok([], (string) $res['message']);
    }

    /**
     * POST /api.php/profile/members/remove
     */
    public function removeMember(): never
    {
        $user = $this->requireStudentAuth();
        $userId = (int) $user['id'];
        $groupId = $this->resolveStudentGroupId($userId);
        if ($groupId <= 0) {
            $this->error('Profil kelompok tidak tersedia.', 404);
        }

        $membershipId = (int) ($this->body()['membership_id'] ?? 0);
        $res = (new ProjectGroup())->removeMember($groupId, $userId, $membershipId);
        if (empty($res['success'])) {
            $this->error((string) ($res['message'] ?? 'Gagal mengeluarkan anggota.'), 422);
        }
        $this->ok([], (string) $res['message']);
    }

    private function requireStudentAuth(): array
    {
        $user = $this->requireAuth();
        if (($user['role'] ?? '') !== 'mahasiswa') {
            $this->error('Fitur kelompok hanya tersedia untuk akun mahasiswa.', 403);
        }
        return $user;
    }

    private function resolveStudentGroupId(int $userId): int
    {
        $group = (new ProjectGroup())->resolveLoginGroup($userId);
        return (int) ($group['id'] ?? 0);
    }
}
