<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

class ProjectClaim extends Model
{
    protected string $table = 'project_claims';

    public function findByGroupAndSemester(int $groupId, int $semesterId): ?array
    {
        $sql = "SELECT pc.*, p.title AS project_title, p.slug AS project_slug,
                       s.name AS semester_name, s.code AS semester_code
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id
                JOIN semesters s ON s.id = pc.semester_id
                WHERE pc.group_id = ? AND pc.semester_id = ? AND pc.status = 'claimed'
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$groupId, $semesterId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByCode(string $code): ?array
    {
        $sql = "SELECT pc.*, p.title AS project_title, p.slug AS project_slug, p.course_name,
                       p.technologies, c.name AS category_name,
                       s.name AS semester_name, s.code AS semester_code, s.academic_year,
                       u.name AS student_name, u.nim AS student_nim, pg.name AS group_name,
                       (SELECT GROUP_CONCAT(COALESCE(pm.member_name, member.name)
                                               ORDER BY pm.role_in_project = 'Ketua' DESC,
                                                        COALESCE(pm.member_name, member.name) SEPARATOR ', ')
                        FROM project_members pm
                        LEFT JOIN users member ON member.id = pm.user_id
                        WHERE pm.project_id = pc.project_id) AS group_members, u.email AS student_email
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id
                LEFT JOIN categories c ON c.id = p.category_id
                JOIN semesters s ON s.id = pc.semester_id
                JOIN users u ON u.id = pc.user_id
                LEFT JOIN project_groups pg ON pg.id = pc.group_id
                WHERE pc.ticket_code = ?
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findOwnedByGroup(int $claimId, int $groupId): ?array
    {
        $sql = "SELECT pc.*, p.title AS project_title, p.slug AS project_slug, p.course_name,
                       p.technologies, c.name AS category_name,
                       s.name AS semester_name, s.code AS semester_code, s.academic_year,
                       u.name AS student_name, u.nim AS student_nim, pg.name AS group_name,
                       (SELECT GROUP_CONCAT(COALESCE(pm.member_name, member.name)
                                               ORDER BY pm.role_in_project = 'Ketua' DESC,
                                                        COALESCE(pm.member_name, member.name) SEPARATOR ', ')
                        FROM project_members pm
                        LEFT JOIN users member ON member.id = pm.user_id
                        WHERE pm.project_id = pc.project_id) AS group_members
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id
                LEFT JOIN categories c ON c.id = p.category_id
                JOIN semesters s ON s.id = pc.semester_id
                JOIN users u ON u.id = pc.user_id
                JOIN project_groups pg ON pg.id = pc.group_id
                WHERE pc.id = ? AND pc.group_id = ?
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$claimId, $groupId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findAdmin(int $claimId): ?array
    {
        $sql = "SELECT pc.*, p.title AS project_title, p.slug AS project_slug, p.short_desc,
                       p.course_name, p.technologies, p.thumbnail, p.is_published,
                       c.name AS category_name,
                       s.name AS semester_name,
                       u.name AS student_name, u.nim AS student_nim, u.email AS student_email,
                       u.class AS student_class, u.avatar AS student_avatar, u.status AS student_status,
                       pg.name AS group_name,
                       (SELECT GROUP_CONCAT(COALESCE(pm.member_name, member.name)
                                               ORDER BY COALESCE(pm.member_name, member.name) SEPARATOR ', ')
                        FROM project_members pm
                        LEFT JOIN users member ON member.id = pm.user_id
                        WHERE pm.project_id = pc.project_id AND pm.role_in_project <> 'Ketua') AS group_members
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id
                LEFT JOIN categories c ON c.id = p.category_id
                JOIN semesters s ON s.id = pc.semester_id
                JOIN users u ON u.id = pc.user_id
                LEFT JOIN project_groups pg ON pg.id = pc.group_id
                WHERE pc.id = ?
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$claimId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getByGroup(int $groupId): array
    {
        $sql = "SELECT pc.*, p.title AS project_title, p.slug AS project_slug,
                       s.name AS semester_name, s.code AS semester_code, s.academic_year
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id
                JOIN semesters s ON s.id = pc.semester_id
                WHERE pc.group_id = ?
                ORDER BY pc.claimed_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function getProjectsByGroup(int $groupId): array
    {
        $sql = "SELECT p.*, c.name AS category_name, c.icon AS category_icon,
                       s.name AS semester_name, 'Pengelola' AS role_in_project,
                       (SELECT COUNT(*) FROM project_group_members gm WHERE gm.group_id = pc.group_id) AS member_count
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id AND p.is_published = 1
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN semesters s ON s.id = pc.semester_id
                WHERE pc.group_id = ? AND pc.status = 'claimed'
                ORDER BY pc.claimed_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function getAllAdmin(?int $semesterId = null): array
    {
        $where = ['1=1'];
        $params = [];
        if ($semesterId) {
            $where[] = 'pc.semester_id = ?';
            $params[] = $semesterId;
        }
        $sql = "SELECT pc.*, p.title AS project_title, u.name AS student_name, u.nim AS student_nim,
                       s.name AS semester_name, s.code AS semester_code, pg.name AS group_name
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id
                JOIN users u ON u.id = pc.user_id
                LEFT JOIN project_groups pg ON pg.id = pc.group_id
                JOIN semesters s ON s.id = pc.semester_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY pc.claimed_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countClaimedInSemester(int $semesterId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM project_claims WHERE semester_id = ? AND status = 'claimed'"
        );
        $stmt->execute([$semesterId]);
        return (int) $stmt->fetchColumn();
    }

    public function getAvailableProjects(int $semesterId): array
    {
        $sql = "SELECT p.*, c.name AS category_name, c.icon AS category_icon,
                       CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name
                FROM projects p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN semesters s ON s.id = p.semester_id
                WHERE p.is_published = 1
                  AND COALESCE(p.is_claimable, 1) = 1
                  AND (p.semester_id = ? OR p.is_all_semesters = 1)
                  AND NOT EXISTS (
                      SELECT 1 FROM project_members pm
                      WHERE pm.project_id = p.id
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM project_claims pc
                      WHERE pc.project_id = p.id
                        AND pc.semester_id = ?
                        AND pc.status = 'claimed'
                  )
                ORDER BY p.title ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$semesterId, $semesterId]);
        return $stmt->fetchAll();
    }

    private function generateTicketCode(): string
    {
        $year = date('Y');
        for ($i = 0; $i < 8; $i++) {
            $code = sprintf('CLAIM-%s-%s', $year, strtoupper(bin2hex(random_bytes(3))));
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM project_claims WHERE ticket_code = ?');
            $stmt->execute([$code]);
            if ((int) $stmt->fetchColumn() === 0) {
                return $code;
            }
        }
        return 'CLAIM-' . $year . '-' . strtoupper(uniqid());
    }

    /**
     * @return array{success:bool,message:string,ticket_code?:string,claim_id?:int}
     */
    public function claim(int $projectId, int $userId, int $groupId): array
    {
        $violationModel = new ClaimViolation();

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->query('SELECT * FROM war_settings ORDER BY id ASC LIMIT 1 FOR UPDATE');
            $war = $stmt->fetch();
            if (!$war) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Pengaturan war belum dikonfigurasi admin.'];
            }

            $stmt = $this->db->prepare(
                "SELECT pg.id, pg.status
                 FROM project_groups pg
                 JOIN project_group_members gm ON gm.group_id = pg.id
                 WHERE pg.id = ? AND gm.student_user_id = ? AND pg.status = 'active'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$groupId, $userId]);
            $group = $stmt->fetch();
            if (!$group || $group['status'] !== 'active') {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Akun kelompok tidak valid untuk melakukan klaim.'];
            }

            $semesterId = (int) ($war['active_semester_id'] ?? 0);
            if ($semesterId <= 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Semester aktif belum ditentukan admin.'];
            }

            if (!(int) $war['is_open']) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Periode war belum dibuka admin.'];
            }

            $now = time();
            if (!empty($war['starts_at']) && $now < strtotime($war['starts_at'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Periode war belum dimulai.'];
            }
            if (!empty($war['ends_at']) && $now > strtotime($war['ends_at'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Periode war sudah berakhir.'];
            }

            $stmt = $this->db->prepare(
                "SELECT id FROM project_claims WHERE group_id = ? AND semester_id = ? AND status = 'claimed' FOR UPDATE"
            );
            $stmt->execute([$groupId, $semesterId]);
            if ($stmt->fetch()) {
                $violationModel->log($userId, $groupId, $projectId, $semesterId, 'Percobaan klaim kedua pada semester yang sama');
                $this->db->commit();
                return [
                    'success' => false,
                    'message' => 'Batas klaim semester ini sudah digunakan. Setiap kelompok hanya boleh satu proyek per semester. Percobaan ini dicatat sebagai pelanggaran.',
                ];
            }

            $stmt = $this->db->prepare(
                'SELECT * FROM projects WHERE id = ? AND is_published = 1 FOR UPDATE'
            );
            $stmt->execute([$projectId]);
            $project = $stmt->fetch();
            if (!$project) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Proyek tidak ditemukan atau tidak dipublikasikan.'];
            }
            if (isset($project['is_claimable']) && !(int) $project['is_claimable']) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Proyek ini tidak dibuka untuk klaim.'];
            }
            if (empty($project['is_all_semesters']) && (int) ($project['semester_id'] ?? 0) !== $semesterId) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Proyek tidak sesuai dengan semester aktif Project War.'];
            }

            $stmt = $this->db->prepare(
                "SELECT group_id FROM project_claims
                 WHERE project_id = ? AND status = 'claimed'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$projectId]);
            $projectOwner = $stmt->fetchColumn();
            if ($projectOwner !== false) {
                $this->db->rollBack();
                return ['success' => false, 'message' => (int) $projectOwner === $groupId
                    ? 'Kelompokmu sudah memiliki proyek ini.'
                    : 'Proyek ini sudah diklaim kelompok lain.'];
            }

            $stmt = $this->db->prepare('SELECT COUNT(*) FROM project_members WHERE project_id = ?');
            $stmt->execute([$projectId]);
            if ((int) $stmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Proyek ini sudah memiliki anggota dan tidak tersedia untuk diklaim.'];
            }

            $stmt = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM project_group_members gm
                 LEFT JOIN users u ON u.id = gm.student_user_id
                 WHERE gm.group_id = ?
                   AND (gm.student_user_id IS NULL OR u.status = 'active')"
            );
            $stmt->execute([$groupId]);
            if ((int) $stmt->fetchColumn() === 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Kelompok harus memiliki minimal satu anggota aktif.'];
            }

            $ticketCode = $this->generateTicketCode();
            $claimedAt = date('Y-m-d H:i:s');

            $stmt = $this->db->prepare(
                'INSERT INTO project_claims (ticket_code, project_id, user_id, group_id, semester_id, claimed_at, status)
                 VALUES (?, ?, ?, ?, ?, ?, \'claimed\')'
            );
            $stmt->execute([$ticketCode, $projectId, $userId, $groupId, $semesterId, $claimedAt]);
            $claimId = (int) $this->db->lastInsertId();

            $memberInsert = $this->db->prepare(
                'INSERT INTO project_members
                    (project_id, user_id, group_member_id, member_name, member_nim, member_class, role_in_project, created_at)
                 SELECT ?, gm.student_user_id, gm.id,
                        COALESCE(u.name, gm.member_name),
                        COALESCE(u.nim, gm.member_nim),
                        COALESCE(u.class, gm.member_class),
                        CASE WHEN pg.leader_user_id = gm.student_user_id THEN \'Ketua\' ELSE \'Anggota\' END,
                        NOW()
                 FROM project_group_members gm
                 LEFT JOIN users u ON u.id = gm.student_user_id
                 JOIN project_groups pg ON pg.id = gm.group_id
                 WHERE gm.group_id = ?
                   AND (gm.student_user_id IS NULL OR u.status = \'active\')'
            );
            $memberInsert->execute([$projectId, $groupId]);

            $stmt = $this->db->prepare(
                'UPDATE project_groups SET active_project_id = ?, updated_at = NOW() WHERE id = ?'
            );
            $stmt->execute([$projectId, $groupId]);

            $wishlist = $this->db->prepare(
                'DELETE FROM wishlists WHERE group_id = ? AND project_id = ?'
            );
            $wishlist->execute([$groupId, $projectId]);

            if ($this->db->inTransaction()) {
                $this->db->commit();
            }

            return [
                'success'     => true,
                'message'     => 'Klaim berhasil. Tiket proyek kelompok telah diterbitkan.',
                'ticket_code' => $ticketCode,
                'claim_id'    => $claimId,
            ];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int) $e->getCode() === 23000 || str_contains($e->getMessage(), 'Duplicate')) {
                return ['success' => false, 'message' => 'Proyek atau slot klaim sudah diambil. Silakan pilih proyek lain.'];
            }
            error_log('[ProjectClaim] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal memproses klaim. Silakan coba lagi.'];
        }
    }
}
