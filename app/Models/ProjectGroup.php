<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

class ProjectGroup extends Model
{
    protected string $table = 'project_groups';

    /**
     * Resolve a student's personal group. A group membership is not tied to
     * shared credentials: every student keeps its own user_id and session.
     */
    public function resolveLoginGroup(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT pg.* FROM project_group_members gm
             JOIN project_groups pg ON pg.id = gm.group_id
             WHERE gm.student_user_id = ?
               AND pg.status = 'active'
             LIMIT 1"
        );
        $stmt->execute([$userId]);
        $membership = $stmt->fetch();
        return $membership ?: null;
    }

    private function resolveLoginGroupAfterConflict(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT pg.* FROM project_group_members gm
             JOIN project_groups pg ON pg.id = gm.group_id
             WHERE gm.student_user_id = ? AND pg.status = \'active\'
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $group = $stmt->fetch();
        return $group ?: null;
    }

    public function createForUser(int $userId, string $name = ''): array
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT id, name, nim, class FROM users
                 WHERE id = ? AND role = 'mahasiswa' AND status = 'active'
                 FOR UPDATE"
            );
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            if (!$user) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Akun mahasiswa tidak aktif.'];
            }

            $stmt = $this->db->prepare(
                "SELECT pg.id FROM project_group_members gm
                 JOIN project_groups pg ON pg.id = gm.group_id
                 WHERE gm.student_user_id = ? AND pg.status = 'active'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$userId]);
            if ($stmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Anda sudah menjadi anggota kelompok aktif.'];
            }

            $name = trim($name);
            if ($name === '') {
                $name = 'Kelompok ' . $user['name'];
            }
            if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Nama kelompok harus berisi 3 sampai 150 karakter.'];
            }

            $stmt = $this->db->prepare(
                'INSERT INTO project_groups
                    (name, account_user_id, manager_user_id, created_by_user_id,
                     leader_user_id, active_project_id, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, NULL, NULL, \'active\', NOW(), NOW())'
            );
            $stmt->execute([$name, $userId, $userId, $userId]);
            $groupId = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare(
                'INSERT INTO project_group_members
                    (group_id, student_user_id, member_name, member_nim, member_class, role_in_group)
                 VALUES (?, ?, ?, ?, ?, \'Anggota\')'
            );
            $stmt->execute([
                $groupId,
                $userId,
                $user['name'],
                $user['nim'] ?? null,
                $user['class'] ?? null,
            ]);
            $this->db->commit();
            return [
                'success' => true,
                'message' => 'Kelompok berhasil dibuat.',
                'group_id' => $groupId,
            ];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[ProjectGroup::createForUser] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Kelompok gagal dibuat.'];
        }
    }

    public function findActive(int $groupId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT pg.*, u.name AS manager_name
             FROM project_groups pg
             JOIN users u ON u.id = pg.manager_user_id
             WHERE pg.id = ? AND pg.status = 'active'
             LIMIT 1"
        );
        $stmt->execute([$groupId]);
        $group = $stmt->fetch();
        return $group ?: null;
    }

    public function canManage(int $groupId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM project_groups pg
             JOIN project_group_members gm ON gm.group_id = pg.id
             WHERE pg.id = ? AND pg.status = 'active'
               AND gm.student_user_id = ?
               AND (
                   pg.created_by_user_id = ?
                   OR pg.manager_user_id = ?
                   OR pg.account_user_id = ?
               )
             LIMIT 1"
        );
        $stmt->execute([$groupId, $userId, $userId, $userId, $userId]);
        return (bool) $stmt->fetchColumn();
    }

    public function sendInvitation(int $groupId, int $inviterId, int $inviteeId): array
    {
        if (!$this->canManage($groupId, $inviterId)) {
            return ['success' => false, 'message' => 'Anda tidak memiliki kewenangan mengundang anggota.'];
        }
        if ($inviteeId <= 0 || $inviteeId === $inviterId) {
            return ['success' => false, 'message' => 'Pilih mahasiswa lain yang valid.'];
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT id, status FROM users
                 WHERE id = ? AND role = 'mahasiswa' AND status = 'active' FOR UPDATE"
            );
            $stmt->execute([$inviteeId]);
            $invitee = $stmt->fetch();
            if (!$invitee) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Mahasiswa aktif tidak ditemukan.'];
            }

            $stmt = $this->db->prepare(
                "SELECT gm.group_id FROM project_group_members gm
                 JOIN project_groups pg ON pg.id = gm.group_id
                 WHERE gm.student_user_id = ? AND pg.status = 'active'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$inviteeId]);
            if ($stmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Mahasiswa tersebut sudah tergabung dalam kelompok aktif.'];
            }

            $stmt = $this->db->prepare(
                "SELECT id FROM group_invitations
                 WHERE group_id = ? AND invitee_user_id = ? AND status = 'pending'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$groupId, $inviteeId]);
            if ($stmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Undangan aktif sudah dikirim kepada mahasiswa ini.'];
            }

            $stmt = $this->db->prepare(
                'INSERT INTO group_invitations
                    (group_id, invitee_user_id, inviter_user_id, status, invited_at)
                 VALUES (?, ?, ?, \'pending\', NOW())'
            );
            $stmt->execute([$groupId, $inviteeId, $inviterId]);
            $this->db->commit();
            return ['success' => true, 'message' => 'Undangan berhasil dikirim.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log('[ProjectGroup::sendInvitation] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Undangan gagal dikirim.'];
        }
    }

    public function invitationsForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT gi.*, pg.name AS group_name,
                    inviter.name AS inviter_name
             FROM group_invitations gi
             JOIN project_groups pg ON pg.id = gi.group_id
             JOIN users inviter ON inviter.id = gi.inviter_user_id
             WHERE gi.invitee_user_id = ? AND gi.status = 'pending'
             ORDER BY gi.invited_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function pendingInvitations(int $groupId): array
    {
        $stmt = $this->db->prepare(
            "SELECT gi.*, u.name, u.nim, u.class
             FROM group_invitations gi
             JOIN users u ON u.id = gi.invitee_user_id
             WHERE gi.group_id = ? AND gi.status = 'pending'
             ORDER BY gi.invited_at DESC"
        );
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function resolveInvitation(int $invitationId, int $userId, string $decision): array
    {
        $decision = strtolower($decision);
        if (!in_array($decision, ['accepted', 'rejected'], true)) {
            return ['success' => false, 'message' => 'Keputusan undangan tidak valid.'];
        }
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT * FROM group_invitations
                 WHERE id = ? AND invitee_user_id = ? AND status = 'pending'
                 FOR UPDATE"
            );
            $stmt->execute([$invitationId, $userId]);
            $invitation = $stmt->fetch();
            if (!$invitation) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Undangan tidak ditemukan atau sudah diproses.'];
            }

            if ($decision === 'rejected') {
                $this->db->prepare(
                    "UPDATE group_invitations SET status = 'rejected', resolved_at = NOW() WHERE id = ?"
                )->execute([$invitationId]);
                $this->db->commit();
                return ['success' => true, 'message' => 'Undangan ditolak.'];
            }

            $stmt = $this->db->prepare(
                'SELECT id, name, nim, class FROM users
                 WHERE id = ? AND role = \'mahasiswa\' AND status = \'active\' FOR UPDATE'
            );
            $stmt->execute([$userId]);
            $student = $stmt->fetch();
            if (!$student) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Akun mahasiswa tidak aktif.'];
            }

            $stmt = $this->db->prepare(
                "SELECT gm.group_id FROM project_group_members gm
                 JOIN project_groups pg ON pg.id = gm.group_id
                 WHERE gm.student_user_id = ? AND pg.status = 'active'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$userId]);
            if ($stmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Anda sudah tergabung dalam kelompok aktif.'];
            }

            $this->db->prepare(
                'INSERT INTO project_group_members
                    (group_id, student_user_id, member_name, member_nim, member_class, role_in_group)
                 VALUES (?, ?, ?, ?, ?, \'Anggota\')'
            )->execute([
                (int) $invitation['group_id'], $userId,
                $student['name'], $student['nim'], $student['class'],
            ]);
            $this->db->prepare(
                "UPDATE group_invitations SET status = 'accepted', resolved_at = NOW()
                 WHERE id = ?"
            )->execute([$invitationId]);
            $this->db->prepare(
                "UPDATE group_invitations SET status = 'cancelled', resolved_at = NOW()
                 WHERE group_id = ? AND invitee_user_id = ? AND status = 'pending' AND id <> ?"
            )->execute([(int) $invitation['group_id'], $userId, $invitationId]);
            $this->db->commit();
            return ['success' => true, 'message' => 'Undangan diterima. Anda telah bergabung ke kelompok.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log('[ProjectGroup::resolveInvitation] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Keputusan undangan gagal diproses.'];
        }
    }

    public function cancelInvitation(int $invitationId, int $managerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT gi.* FROM group_invitations gi
             WHERE gi.id = ? AND gi.status = \'pending\''
        );
        $stmt->execute([$invitationId]);
        $invitation = $stmt->fetch();
        if (!$invitation || !$this->canManage((int) $invitation['group_id'], $managerId)) {
            return ['success' => false, 'message' => 'Undangan atau kewenangan tidak valid.'];
        }
        $this->db->prepare(
            "UPDATE group_invitations SET status = 'cancelled', resolved_at = NOW()
             WHERE id = ? AND status = 'pending'"
        )->execute([$invitationId]);
        return ['success' => true, 'message' => 'Undangan dibatalkan.'];
    }

    public function setLeader(int $groupId, int $managerId, ?int $leaderUserId): array
    {
        if (!$this->canManage($groupId, $managerId)) {
            return ['success' => false, 'message' => 'Akses pengelolaan kelompok ditolak.'];
        }
        try {
            $this->db->beginTransaction();
            $group = $this->findActive($groupId);
            if (!$group) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Kelompok tidak aktif.'];
            }
            if ($leaderUserId !== null) {
                $stmt = $this->db->prepare(
                    'SELECT 1 FROM project_group_members
                     WHERE group_id = ? AND student_user_id = ?'
                );
                $stmt->execute([$groupId, $leaderUserId]);
                if (!$stmt->fetch()) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Ketua harus merupakan anggota aktif kelompok.'];
                }
            }
            $this->db->prepare(
                'UPDATE project_groups SET leader_user_id = ?, updated_at = NOW() WHERE id = ?'
            )->execute([$leaderUserId, $groupId]);
            $this->db->prepare(
                "UPDATE project_group_members SET role_in_group = 'Anggota'
                 WHERE group_id = ?"
            )->execute([$groupId]);
            if ($leaderUserId !== null) {
                $this->db->prepare(
                    "UPDATE project_group_members SET role_in_group = 'Pengelola'
                     WHERE group_id = ? AND student_user_id = ?"
                )->execute([$groupId, $leaderUserId]);
            }
            $this->db->commit();
            return ['success' => true, 'message' => $leaderUserId === null
                ? 'Penetapan ketua dikosongkan.'
                : 'Ketua kelompok berhasil diperbarui.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            error_log('[ProjectGroup::setLeader] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Penetapan ketua gagal disimpan.'];
        }
    }

    public function members(int $groupId): array
    {
        $stmt = $this->db->prepare(
            "SELECT gm.id AS membership_id, u.id, gm.student_user_id,
                    COALESCE(u.name, gm.member_name) AS name,
                    COALESCE(u.nim, gm.member_nim) AS nim,
                    COALESCE(u.class, gm.member_class) AS class,
                    gm.role_in_group,
                    CASE WHEN pg.leader_user_id = gm.student_user_id THEN 'Ketua' ELSE 'Anggota' END AS role_in_project
             FROM project_group_members gm
             LEFT JOIN users u ON u.id = gm.student_user_id
             JOIN project_groups pg ON pg.id = gm.group_id
             WHERE gm.group_id = ?
             ORDER BY (pg.leader_user_id = gm.student_user_id) DESC,
                      COALESCE(u.name, gm.member_name) ASC"
        );
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function renameGroup(int $groupId, int $accountUserId, string $name): array
    {
        $name = trim($name);
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            return ['success' => false, 'message' => 'Nama kelompok harus berisi 3 sampai 150 karakter.'];
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT id FROM project_groups
                 WHERE id = ? AND account_user_id = ? AND manager_user_id = ? AND status = 'active'
                 FOR UPDATE"
            );
            $stmt->execute([$groupId, $accountUserId, $accountUserId]);
            if (!$stmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Akses pengelolaan kelompok ditolak.'];
            }

            $this->db->prepare(
                'UPDATE project_groups SET name = ?, updated_at = NOW() WHERE id = ?'
            )->execute([$name, $groupId]);
            $this->db->commit();
            return ['success' => true, 'message' => 'Nama kelompok berhasil diperbarui.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[ProjectGroup::renameGroup] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal memperbarui nama kelompok. Silakan coba lagi.'];
        }
    }

    public function searchAvailableStudents(string $query, int $groupId, int $limit = 8): array
    {
        $like = '%' . addcslashes($query, '\\%_') . '%';
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nim, u.name, u.class, u.email
             FROM users u
             WHERE u.role = 'mahasiswa' AND u.status = 'active'
               AND (
                   u.name LIKE ?
                   OR u.nim LIKE ?
                   OR u.email LIKE ?
                   OR REPLACE(LOWER(u.nim), '-', '') LIKE ?
                   OR REPLACE(LOWER(u.email), '-', '') LIKE ?
               )
               AND u.id NOT IN (
                   SELECT gm.student_user_id
                   FROM project_group_members gm
                   JOIN project_groups pg ON pg.id = gm.group_id
                   WHERE gm.student_user_id IS NOT NULL AND pg.status = 'active'
               )
               AND u.id NOT IN (
                   SELECT gm.student_user_id
                   FROM project_group_members gm
                   WHERE gm.group_id = ? AND gm.student_user_id IS NOT NULL
               )
             ORDER BY u.name ASC
             LIMIT " . (int) $limit
        );
        $normalized = '%' . strtolower(str_replace(['-', ' '], '', trim($query))) . '%';
        $stmt->execute([$like, $like, $like, $normalized, $normalized, $groupId]);
        return $stmt->fetchAll();
    }

    public function addMember(int $groupId, int $accountUserId, int $studentUserId): array
    {
        if ($studentUserId <= 0 || $studentUserId === $accountUserId) {
            return ['success' => false, 'message' => 'Pilih mahasiswa lain yang valid.'];
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT * FROM project_groups
                 WHERE id = ? AND account_user_id = ? AND manager_user_id = ? AND status = 'active'
                 FOR UPDATE"
            );
            $stmt->execute([$groupId, $accountUserId, $accountUserId]);
            $group = $stmt->fetch();
            if (!$group) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Akses pengelolaan kelompok ditolak.'];
            }

            $stmt = $this->db->prepare(
                "SELECT id, name, nim, class FROM users
                 WHERE id = ? AND role = 'mahasiswa' AND status = 'active' FOR UPDATE"
            );
            $stmt->execute([$studentUserId]);
            $student = $stmt->fetch();
            if (!$student) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Mahasiswa aktif tidak ditemukan.'];
            }

            $stmt = $this->db->prepare(
                'SELECT gm.group_id, pg.account_user_id, pg.manager_user_id, pg.active_project_id
                 FROM project_group_members gm
                 JOIN project_groups pg ON pg.id = gm.group_id
                 WHERE gm.student_user_id = ? FOR UPDATE'
            );
            $stmt->execute([$studentUserId]);
            $oldMembership = $stmt->fetch();
            if ($oldMembership && (int) $oldMembership['group_id'] === $groupId) {
                $this->db->rollBack();
                return ['success' => false, 'message' => $student['name'] . ' sudah menjadi anggota kelompok ini.'];
            }

            if ($oldMembership) {
                $oldGroupId = (int) $oldMembership['group_id'];
                $isEmptyPersonalGroup =
                    (int) $oldMembership['account_user_id'] === $studentUserId
                    && (int) $oldMembership['manager_user_id'] === $studentUserId
                    && empty($oldMembership['active_project_id']);
                $stmt = $this->db->prepare('SELECT COUNT(*) FROM project_group_members WHERE group_id = ?');
                $stmt->execute([$oldGroupId]);
                $isEmptyPersonalGroup = $isEmptyPersonalGroup && (int) $stmt->fetchColumn() === 1;
                $stmt = $this->db->prepare('SELECT COUNT(*) FROM project_claims WHERE group_id = ?');
                $stmt->execute([$oldGroupId]);
                $isEmptyPersonalGroup = $isEmptyPersonalGroup && (int) $stmt->fetchColumn() === 0;
                if (!$isEmptyPersonalGroup) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => $student['name'] . ' sudah tergabung di kelompok lain.'];
                }

                $this->db->prepare('UPDATE wishlists SET group_id = ? WHERE group_id = ?')
                    ->execute([$groupId, $oldGroupId]);
                $this->db->prepare('UPDATE tickets SET group_id = ? WHERE group_id = ?')
                    ->execute([$groupId, $oldGroupId]);
                $this->db->prepare('UPDATE claim_violations SET group_id = ? WHERE group_id = ?')
                    ->execute([$groupId, $oldGroupId]);
                $this->db->prepare('DELETE FROM project_group_members WHERE group_id = ? AND student_user_id = ?')
                    ->execute([$oldGroupId, $studentUserId]);
                $this->db->prepare("UPDATE project_groups SET status = 'inactive' WHERE id = ?")
                    ->execute([$oldGroupId]);
            }

            $stmt = $this->db->prepare(
                'INSERT INTO project_group_members
                    (group_id, student_user_id, member_name, member_nim, member_class, role_in_group)
                 VALUES (?, ?, ?, ?, ?, \'Anggota\')'
            );
            $stmt->execute([
                $groupId,
                $studentUserId,
                $student['name'],
                $student['nim'],
                $student['class'],
            ]);
            $membershipId = (int) $this->db->lastInsertId();

            if (!empty($group['active_project_id'])) {
                $this->db->prepare(
                    'INSERT INTO project_members
                        (project_id, user_id, group_member_id, member_name, member_nim, member_class, role_in_project)
                     VALUES (?, ?, ?, ?, ?, ?, \'Anggota\')'
                )->execute([
                    (int) $group['active_project_id'],
                    $studentUserId,
                    $membershipId,
                    $student['name'],
                    $student['nim'],
                    $student['class'],
                ]);
            }

            $this->db->commit();
            return ['success' => true, 'message' => $student['name'] . ' berhasil ditambahkan ke kelompok.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int) $e->getCode() === 23000) {
                return ['success' => false, 'message' => 'Mahasiswa tersebut sudah bergabung di kelompok lain.'];
            }
            error_log('[ProjectGroup::addMember] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menambahkan anggota. Silakan coba lagi.'];
        }
    }

    public function addManualMember(
        int $groupId,
        int $accountUserId,
        string $name,
        string $nim,
        string $class
    ): array {
        $name = trim($name);
        $nim = trim($nim);
        $class = trim($class);
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            return ['success' => false, 'message' => 'Nama anggota harus berisi 3 sampai 100 karakter.'];
        }
        if ($nim === '' || mb_strlen($nim) > 20) {
            return ['success' => false, 'message' => 'NIM wajib diisi dan maksimal 20 karakter.'];
        }
        if (mb_strlen($class) > 20) {
            return ['success' => false, 'message' => 'Kelas maksimal 20 karakter.'];
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT id, active_project_id FROM project_groups
                 WHERE id = ? AND account_user_id = ? AND manager_user_id = ? AND status = 'active'
                 FOR UPDATE"
            );
            $stmt->execute([$groupId, $accountUserId, $accountUserId]);
            $group = $stmt->fetch();
            if (!$group) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Akses pengelolaan kelompok ditolak.'];
            }

            $stmt = $this->db->prepare('SELECT id FROM users WHERE nim = ? FOR UPDATE');
            $stmt->execute([$nim]);
            if ($stmt->fetch()) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'NIM tersebut sudah terhubung ke akun mahasiswa dan tidak dapat didaftarkan ulang sebagai anggota manual.',
                ];
            }

            $stmt = $this->db->prepare(
                'SELECT group_id FROM project_group_members WHERE member_nim = ? FOR UPDATE'
            );
            $stmt->execute([$nim]);
            $existingMember = $stmt->fetch();
            if ($existingMember) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'NIM tersebut sudah tercatat sebagai anggota kelompok.',
                ];
            }

            $stmt = $this->db->prepare(
                'INSERT INTO project_group_members
                    (group_id, student_user_id, member_name, member_nim, member_class, role_in_group)
                 VALUES (?, NULL, ?, ?, ?, \'Anggota\')'
            );
            $stmt->execute([$groupId, $name, $nim, $class !== '' ? $class : null]);
            $membershipId = (int) $this->db->lastInsertId();

            if (!empty($group['active_project_id'])) {
                $this->db->prepare(
                    'INSERT INTO project_members
                        (project_id, user_id, group_member_id, member_name, member_nim, member_class, role_in_project)
                     VALUES (?, NULL, ?, ?, ?, ?, \'Anggota\')'
                )->execute([
                    (int) $group['active_project_id'],
                    $membershipId,
                    $name,
                    $nim,
                    $class !== '' ? $class : null,
                ]);
            }

            $this->db->commit();
            return ['success' => true, 'message' => $name . ' berhasil ditambahkan ke kelompok tanpa akun login.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int) $e->getCode() === 23000) {
                return ['success' => false, 'message' => 'NIM tersebut sudah tercatat. Periksa kembali data anggota.'];
            }
            error_log('[ProjectGroup::addManualMember] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menambahkan anggota manual. Silakan coba lagi.'];
        }
    }

    public function removeMember(int $groupId, int $accountUserId, int $membershipId): array
    {
        if ($membershipId <= 0) {
            return ['success' => false, 'message' => 'Pengelola akun tidak dapat dihapus dari kelompok.'];
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT id FROM project_groups
                 WHERE id = ? AND account_user_id = ? AND manager_user_id = ? AND status = 'active'
                 FOR UPDATE"
            );
            $stmt->execute([$groupId, $accountUserId, $accountUserId]);
            if (!$stmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Akses pengelolaan kelompok ditolak.'];
            }

            $stmt = $this->db->prepare(
                "SELECT gm.id, gm.student_user_id,
                        gm.role_in_group,
                        COALESCE(u.name, gm.member_name) AS name,
                        pg.leader_user_id
                 FROM project_group_members gm
                 LEFT JOIN users u ON u.id = gm.student_user_id
                 JOIN project_groups pg ON pg.id = gm.group_id
                 WHERE gm.group_id = ? AND gm.id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$groupId, $membershipId]);
            $member = $stmt->fetch();
            if (!$member) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Anggota tidak ditemukan di kelompok ini.'];
            }
            if ((int) ($member['student_user_id'] ?? 0) === (int) $accountUserId
            ) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Pembuat/pengelola akun tidak dapat dikeluarkan dari kelompok.'];
            }

            $studentUserId = $member['student_user_id'] === null ? null : (int) $member['student_user_id'];
            if ($studentUserId !== null && (int) ($member['leader_user_id'] ?? 0) === $studentUserId) {
                $this->db->prepare(
                    'UPDATE project_groups SET leader_user_id = NULL WHERE id = ?'
                )->execute([$groupId]);
            }
            $this->db->prepare(
                'UPDATE project_members pm
                 JOIN project_groups pg ON pg.active_project_id = pm.project_id
                 SET pm.removed_at = NOW()
                 WHERE pg.id = ? AND pm.group_member_id = ? AND pm.removed_at IS NULL'
            )->execute([$groupId, $membershipId]);
            $this->db->prepare('DELETE FROM project_group_members WHERE id = ? AND group_id = ?')
                ->execute([$membershipId, $groupId]);

            if ($studentUserId === null) {
                $this->db->commit();
                return ['success' => true, 'message' => $member['name'] . ' dikeluarkan dari kelompok.'];
            }

            $this->db->commit();
            return ['success' => true, 'message' => $member['name'] . ' dikeluarkan dari kelompok.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[ProjectGroup::removeMember] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal mengeluarkan anggota. Silakan coba lagi.'];
        }
    }
}
