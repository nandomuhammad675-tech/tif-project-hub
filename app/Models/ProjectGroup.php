<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

class ProjectGroup extends Model
{
    protected string $table = 'project_groups';

    /**
     * Resolve the shared-account login. A student identity that belongs to a
     * different account's group must use that group's shared credentials.
     */
    public function resolveLoginGroup(int $userId): ?array
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('SELECT id FROM users WHERE id = ? AND role = \'mahasiswa\' FOR UPDATE');
            $stmt->execute([$userId]);
            if (!$stmt->fetch()) {
                $this->db->rollBack();
                return null;
            }

            $stmt = $this->db->prepare(
                'SELECT pg.* FROM project_group_members gm
                 JOIN project_groups pg ON pg.id = gm.group_id
                 WHERE gm.student_user_id = ? AND pg.status = \'active\'
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([$userId]);
            $membership = $stmt->fetch();
            if ($membership && (int) $membership['account_user_id'] !== $userId) {
                $this->db->rollBack();
                return null;
            }

            if ($membership) {
                $this->db->commit();
                return $membership;
            }

            $stmt = $this->db->prepare(
                'SELECT * FROM project_groups WHERE account_user_id = ? FOR UPDATE'
            );
            $stmt->execute([$userId]);
            $group = $stmt->fetch();

            if (!$group) {
                $stmt = $this->db->prepare('SELECT name FROM users WHERE id = ?');
                $stmt->execute([$userId]);
                $name = (string) $stmt->fetchColumn();
                $stmt = $this->db->prepare(
                    'INSERT INTO project_groups (name, account_user_id, manager_user_id) VALUES (?, ?, ?)'
                );
                $stmt->execute(['Kelompok ' . $name, $userId, $userId]);
                $groupId = (int) $this->db->lastInsertId();
                $group = [
                    'id' => $groupId,
                    'name' => 'Kelompok ' . $name,
                    'account_user_id' => $userId,
                    'manager_user_id' => $userId,
                    'active_project_id' => null,
                    'status' => 'active',
                ];
            } else {
                $this->db->prepare("UPDATE project_groups SET status = 'active' WHERE id = ?")
                    ->execute([(int) $group['id']]);
                $group['status'] = 'active';
            }

            $stmt = $this->db->prepare(
                'INSERT INTO project_group_members (group_id, student_user_id, role_in_group)
                 VALUES (?, ?, \'Pengelola\')'
            );
            $stmt->execute([(int) $group['id'], $userId]);
            $this->db->commit();
            return $group;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int) $e->getCode() === 23000) {
                return $this->resolveLoginGroupAfterConflict($userId);
            }
            throw $e;
        }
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
        return $group && (int) $group['account_user_id'] === $userId ? $group : null;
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

    public function members(int $groupId): array
    {
        $stmt = $this->db->prepare(
            "SELECT gm.id AS membership_id, u.id, gm.student_user_id,
                    COALESCE(u.name, gm.member_name) AS name,
                    COALESCE(u.nim, gm.member_nim) AS nim,
                    COALESCE(u.class, gm.member_class) AS class,
                    gm.role_in_group,
                    CASE WHEN gm.role_in_group = 'Pengelola' THEN 'Ketua' ELSE 'Anggota' END AS role_in_project
             FROM project_group_members gm
             LEFT JOIN users u ON u.id = gm.student_user_id
             WHERE gm.group_id = ?
             ORDER BY gm.role_in_group = 'Pengelola' DESC, COALESCE(u.name, gm.member_name) ASC"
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
            "SELECT u.id, u.nim, u.name, u.class
             FROM users u
             WHERE u.role = 'mahasiswa' AND u.status = 'active'
               AND (u.name LIKE ? OR u.nim LIKE ?)
               AND NOT EXISTS (
                   SELECT 1
                   FROM project_group_members gm
                   JOIN project_groups old_group ON old_group.id = gm.group_id
                   WHERE gm.student_user_id = u.id
                     AND (
                         old_group.id = ?
                         OR NOT (
                             old_group.account_user_id = u.id
                             AND old_group.manager_user_id = u.id
                             AND old_group.active_project_id IS NULL
                             AND (SELECT COUNT(*) FROM project_group_members own
                                  WHERE own.group_id = old_group.id) = 1
                             AND NOT EXISTS (SELECT 1 FROM project_claims pc WHERE pc.group_id = old_group.id)
                         )
                     )
               )
             ORDER BY u.name ASC
             LIMIT " . (int) $limit
        );
        $stmt->execute([$like, $like, $groupId]);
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
                        COALESCE(u.name, gm.member_name) AS name
                 FROM project_group_members gm
                 LEFT JOIN users u ON u.id = gm.student_user_id
                 WHERE gm.group_id = ? AND gm.id = ? AND gm.role_in_group = 'Anggota'
                 FOR UPDATE"
            );
            $stmt->execute([$groupId, $membershipId]);
            $member = $stmt->fetch();
            if (!$member) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Anggota tidak ditemukan di kelompok ini.'];
            }

            $studentUserId = $member['student_user_id'] === null ? null : (int) $member['student_user_id'];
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

            $stmt = $this->db->prepare(
                'SELECT id, name FROM project_groups WHERE account_user_id = ? FOR UPDATE'
            );
            $stmt->execute([$studentUserId]);
            $personalGroup = $stmt->fetch();
            if (!$personalGroup) {
                $stmt = $this->db->prepare('SELECT name FROM users WHERE id = ?');
                $stmt->execute([$studentUserId]);
                $personalName = (string) $stmt->fetchColumn();
                $stmt = $this->db->prepare(
                    'INSERT INTO project_groups (name, account_user_id, manager_user_id) VALUES (?, ?, ?)'
                );
                $stmt->execute(['Kelompok ' . $personalName, $studentUserId, $studentUserId]);
                $personalGroupId = (int) $this->db->lastInsertId();
            } else {
                $personalGroupId = (int) $personalGroup['id'];
                $this->db->prepare("UPDATE project_groups SET status = 'active' WHERE id = ?")
                    ->execute([$personalGroupId]);
            }
            $this->db->prepare(
                'INSERT INTO project_group_members
                    (group_id, student_user_id, member_name, member_nim, member_class, role_in_group)
                 SELECT ?, id, name, nim, class, \'Pengelola\' FROM users WHERE id = ?'
            )->execute([$personalGroupId, $studentUserId]);

            $this->db->prepare('UPDATE wishlists SET group_id = ? WHERE user_id = ?')
                ->execute([$personalGroupId, $studentUserId]);
            $this->db->prepare('UPDATE tickets SET group_id = ? WHERE user_id = ?')
                ->execute([$personalGroupId, $studentUserId]);
            $this->db->prepare('UPDATE claim_violations SET group_id = ? WHERE user_id = ?')
                ->execute([$personalGroupId, $studentUserId]);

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
