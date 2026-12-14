<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;
use Throwable;

class ProjectClaim extends Model
{
    protected string $table = 'project_claims';

    private function currentAcademicPeriod(): ?array
    {
        return (new AcademicPeriod())->current();
    }

    public function findByGroupAndSemester(int $groupId, int $semesterId): ?array
    {
        $period = $this->currentAcademicPeriod();
        if (!$period) {
            return null;
        }
        $sql = "SELECT pc.*, p.title AS project_title, p.slug AS project_slug,
                       s.name AS semester_name, s.code AS semester_code
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id
                JOIN semesters s ON s.id = pc.semester_id
                WHERE pc.group_id = ?
                  AND pc.claimed_academic_year = ? AND pc.claimed_term = ?
                  AND pc.status = 'claimed'
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$groupId, $period['academic_year'], $period['term']]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findForStudentAndSemester(int $userId, int $groupId, int $semesterId): ?array
    {
        $period = $this->currentAcademicPeriod();
        if (!$period) {
            return null;
        }
        if ($groupId > 0) {
            $stmt = $this->db->prepare(
                "SELECT pc.*, p.title AS project_title, p.slug AS project_slug,
                        s.name AS semester_name, s.code AS semester_code
                 FROM project_claims pc
                 JOIN projects p ON p.id = pc.project_id
                 JOIN semesters s ON s.id = pc.semester_id
                 WHERE pc.claimed_academic_year = ? AND pc.claimed_term = ?
                   AND pc.status = 'claimed'
                   AND (pc.user_id = ? OR pc.group_id = ?)
                 ORDER BY (pc.group_id = ?) DESC, pc.claimed_at DESC
                 LIMIT 1"
            );
            $stmt->execute([$period['academic_year'], $period['term'], $userId, $groupId, $groupId]);
        } else {
            $stmt = $this->db->prepare(
                "SELECT pc.*, p.title AS project_title, p.slug AS project_slug,
                        s.name AS semester_name, s.code AS semester_code
                 FROM project_claims pc
                 JOIN projects p ON p.id = pc.project_id
                 JOIN semesters s ON s.id = pc.semester_id
                 WHERE pc.user_id = ? AND pc.claimed_academic_year = ?
                   AND pc.claimed_term = ? AND pc.status = 'claimed'
                 LIMIT 1"
            );
            $stmt->execute([$userId, $period['academic_year'], $period['term']]);
        }
        $claim = $stmt->fetch();
        return $claim ?: null;
    }

    public function findByProjectAndSemester(int $projectId, int $semesterId): ?array
    {
        $period = $this->currentAcademicPeriod();
        if (!$period) {
            return null;
        }
        $stmt = $this->db->prepare(
            "SELECT pc.*, COALESCE(pc.claimed_group_name, pg.name) AS group_name, pg.leader_user_id,
                    COALESCE(pc.claimed_student_name, owner.name) AS student_name,
                    COALESCE(pc.claimed_student_nim, owner.nim) AS student_nim,
                    leader.name AS leader_name, s.name AS semester_name, s.code AS semester_code
             FROM project_claims pc
             JOIN users owner ON owner.id = pc.user_id
             LEFT JOIN project_groups pg ON pg.id = pc.group_id
             LEFT JOIN users leader ON leader.id = pg.leader_user_id
             JOIN semesters s ON s.id = pc.semester_id
             WHERE pc.project_id = ? AND pc.claimed_academic_year = ?
               AND pc.claimed_term = ? AND pc.status = 'claimed'
             LIMIT 1"
        );
        $stmt->execute([$projectId, $period['academic_year'], $period['term']]);
        $claim = $stmt->fetch();
        return $claim ?: null;
    }

    public function getGroupMembers(int $groupId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id AS user_id,
                    COALESCE(u.name, gm.member_name) AS name,
                    COALESCE(u.nim, gm.member_nim) AS nim,
                    CASE WHEN pg.leader_user_id = gm.student_user_id THEN 'Ketua' ELSE 'Anggota' END AS role_in_project
             FROM project_group_members gm
             JOIN project_groups pg ON pg.id = gm.group_id
             LEFT JOIN users u ON u.id = gm.student_user_id
             WHERE gm.group_id = ?
               AND (gm.student_user_id IS NULL OR u.status = 'active')
             ORDER BY pg.leader_user_id = gm.student_user_id DESC,
                      COALESCE(u.name, gm.member_name) ASC"
        );
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function findByCode(string $code): ?array
    {
        $sql = "SELECT pc.*, COALESCE(pc.claimed_project_title, p.title) AS project_title,
                       p.slug AS project_slug, p.course_name,
                       p.technologies, c.name AS category_name,
                       s.name AS semester_name, s.code AS semester_code,
                       COALESCE(pc.claimed_academic_year, s.academic_year) AS academic_year,
                       pc.claimed_term AS claimed_term,
                       COALESCE(pc.claimed_student_name, u.name) AS student_name,
                       COALESCE(pc.claimed_student_nim, u.nim) AS student_nim,
                       COALESCE(pc.claimed_group_name, pg.name) AS group_name,
                       (SELECT GROUP_CONCAT(COALESCE(member.name, gm.member_name)
                                               ORDER BY pg.leader_user_id = gm.student_user_id DESC,
                                                        COALESCE(member.name, gm.member_name) SEPARATOR ', ')
                        FROM project_group_members gm
                        LEFT JOIN users member ON member.id = gm.student_user_id
                        WHERE gm.group_id = pc.group_id
                          AND (gm.student_user_id IS NULL OR member.status = 'active')) AS group_members,
                       u.email AS student_email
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

    public function findVisibleToStudent(int $claimId, int $userId, int $groupId): ?array
    {
        $sql = "SELECT pc.*, COALESCE(pc.claimed_project_title, p.title) AS project_title,
                       p.slug AS project_slug, p.course_name,
                       p.technologies, c.name AS category_name,
                       s.name AS semester_name, s.code AS semester_code,
                       COALESCE(pc.claimed_academic_year, s.academic_year) AS academic_year,
                       pc.claimed_term AS claimed_term,
                       COALESCE(pc.claimed_student_name, u.name) AS student_name,
                       COALESCE(pc.claimed_student_nim, u.nim) AS student_nim,
                       COALESCE(pc.claimed_group_name, pg.name) AS group_name,
                       (SELECT GROUP_CONCAT(COALESCE(member.name, gm.member_name)
                                               ORDER BY pg.leader_user_id = gm.student_user_id DESC,
                                                        COALESCE(member.name, gm.member_name) SEPARATOR ', ')
                        FROM project_group_members gm
                        LEFT JOIN users member ON member.id = gm.student_user_id
                        WHERE gm.group_id = pc.group_id
                          AND (gm.student_user_id IS NULL OR member.status = 'active')) AS group_members
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id
                LEFT JOIN categories c ON c.id = p.category_id
                JOIN semesters s ON s.id = pc.semester_id
                JOIN users u ON u.id = pc.user_id
                LEFT JOIN project_groups pg ON pg.id = pc.group_id
                WHERE pc.id = ?
                  AND (pc.user_id = ? OR (? > 0 AND pc.group_id = ?))
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$claimId, $userId, $groupId, $groupId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findAdmin(int $claimId): ?array
    {
        $sql = "SELECT pc.*, COALESCE(pc.claimed_project_title, p.title) AS project_title,
                       p.slug AS project_slug, p.short_desc,
                       p.course_name, p.technologies, p.thumbnail, p.is_published,
                       c.name AS category_name,
                       s.name AS semester_name,
                       COALESCE(pc.claimed_student_name, u.name) AS student_name,
                       COALESCE(pc.claimed_student_nim, u.nim) AS student_nim,
                       u.email AS student_email,
                       u.class AS student_class, u.avatar AS student_avatar, u.status AS student_status,
                       COALESCE(pc.claimed_group_name, pg.name) AS group_name,
                       (SELECT GROUP_CONCAT(COALESCE(member.name, gm.member_name)
                                               ORDER BY COALESCE(member.name, gm.member_name) SEPARATOR ', ')
                        FROM project_group_members gm
                        LEFT JOIN users member ON member.id = gm.student_user_id
                        WHERE gm.group_id = pc.group_id
                          AND (gm.student_user_id IS NULL OR member.status = 'active')) AS group_members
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
        $sql = "SELECT pc.*, COALESCE(pc.claimed_project_title, p.title) AS project_title,
                       p.slug AS project_slug,
                       s.name AS semester_name, s.code AS semester_code,
                       COALESCE(pc.claimed_academic_year, s.academic_year) AS academic_year,
                       pc.claimed_term AS claimed_term
                FROM project_claims pc
                JOIN projects p ON p.id = pc.project_id
                JOIN semesters s ON s.id = pc.semester_id
                WHERE pc.group_id = ?
                ORDER BY pc.claimed_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function getForStudent(int $userId, int $groupId = 0): array
    {
        $where = 'pc.user_id = ?';
        $params = [$userId];
        if ($groupId > 0) {
            $where = '(pc.user_id = ? OR pc.group_id = ?)';
            $params[] = $groupId;
        }

        $stmt = $this->db->prepare(
            "SELECT pc.*, COALESCE(pc.claimed_project_title, p.title) AS project_title,
                    p.slug AS project_slug,
                    COALESCE(pc.claimed_student_name, u.name) AS student_name,
                    COALESCE(pc.claimed_student_nim, u.nim) AS student_nim,
                    s.name AS semester_name,
                    COALESCE(pc.claimed_academic_year, s.academic_year) AS academic_year,
                    pc.claimed_term AS claimed_term,
                    COALESCE(pc.claimed_group_name, pg.name) AS group_name
             FROM project_claims pc
             JOIN projects p ON p.id = pc.project_id
             JOIN users u ON u.id = pc.user_id
             JOIN semesters s ON s.id = pc.semester_id
             LEFT JOIN project_groups pg ON pg.id = pc.group_id
             WHERE {$where}
             ORDER BY pc.claimed_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getProjectsForStudent(int $userId, int $groupId = 0): array
    {
        $where = 'pc.user_id = ?';
        $params = [$userId];
        if ($groupId > 0) {
            $where = '(pc.user_id = ? OR pc.group_id = ?)';
            $params[] = $groupId;
        }

        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.icon AS category_icon,
                    s.name AS semester_name, pg.name AS group_name,
                    CASE WHEN pc.group_id IS NULL THEN 'Pemilik'
                         ELSE COALESCE((
                             SELECT pm.role_in_project FROM project_members pm
                             WHERE pm.project_id = pc.project_id AND pm.user_id = ?
                               AND pm.removed_at IS NULL
                             LIMIT 1
                         ), 'Anggota') END AS role_in_project,
                    CASE WHEN pc.group_id IS NULL THEN 1
                         ELSE (SELECT COUNT(*) FROM project_group_members gm WHERE gm.group_id = pc.group_id)
                    END AS member_count
             FROM project_claims pc
             JOIN projects p ON p.id = pc.project_id
             LEFT JOIN categories c ON c.id = p.category_id
             JOIN semesters s ON s.id = pc.semester_id
             LEFT JOIN project_groups pg ON pg.id = pc.group_id
             WHERE {$where} AND pc.status = 'claimed'
             ORDER BY pc.claimed_at DESC"
        );
        $stmt->execute(array_merge([$userId], $params));
        return $stmt->fetchAll();
    }

    public function getProjectsForClaiming(int $semesterId): array
    {
        $period = $this->currentAcademicPeriod();
        if (!$period) {
            return [];
        }
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.icon AS category_icon,
                    CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name,
                    COALESCE(p.is_claimable, 1) AS is_claimable,
                    CASE WHEN EXISTS (
                        SELECT 1 FROM project_claims pc
                        WHERE pc.project_id = p.id
                          AND pc.claimed_academic_year = ?
                          AND pc.claimed_term = ?
                          AND pc.status = 'claimed'
                    ) THEN 1 ELSE 0 END AS is_taken
             FROM projects p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN semesters s ON s.id = p.semester_id
             WHERE p.is_published = 1
             ORDER BY p.title ASC"
        );
        $stmt->execute([$period['academic_year'], $period['term']]);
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
        $sql = "SELECT pc.*, COALESCE(pc.claimed_project_title, p.title) AS project_title,
                       COALESCE(pc.claimed_student_name, u.name) AS student_name,
                       COALESCE(pc.claimed_student_nim, u.nim) AS student_nim,
                       s.name AS semester_name, s.code AS semester_code,
                       COALESCE(pc.claimed_group_name, pg.name) AS group_name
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
        $period = $this->currentAcademicPeriod();
        if (!$period) {
            return 0;
        }
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM project_claims
             WHERE semester_id = ? AND claimed_academic_year = ? AND claimed_term = ?
               AND status = 'claimed'"
        );
        $stmt->execute([$semesterId, $period['academic_year'], $period['term']]);
        return (int) $stmt->fetchColumn();
    }

    public function getAvailableProjects(int $semesterId): array
    {
        $period = $this->currentAcademicPeriod();
        if (!$period) {
            return [];
        }
        $sql = "SELECT p.*, c.name AS category_name, c.icon AS category_icon,
                       CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name
                FROM projects p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN semesters s ON s.id = p.semester_id
                WHERE p.is_published = 1
                  AND COALESCE(p.is_claimable, 1) = 1
                  AND (p.semester_id = ? OR p.is_all_semesters = 1)
                  AND NOT EXISTS (
                      SELECT 1 FROM project_claims pc
                      WHERE pc.project_id = p.id
                        AND pc.claimed_academic_year = ?
                        AND pc.claimed_term = ?
                        AND pc.status = 'claimed'
                  )
                ORDER BY p.title ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$semesterId, $period['academic_year'], $period['term']]);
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
    public function claim(int $projectId, int $userId, int $groupId = 0): array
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

            $academicPeriod = $this->currentAcademicPeriod();
            if (!$academicPeriod) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Tidak ada periode akademik yang mencakup tanggal hari ini.'];
            }

            $stmt = $this->db->prepare(
                "SELECT s.id AS semester_id, u.semester AS semester_number, u.name, u.nim
                 FROM users u
                 LEFT JOIN semesters s ON s.code = CONCAT('S', u.semester)
                 WHERE u.id = ? AND u.role = 'mahasiswa' AND u.status = 'active'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$userId]);
            $studentSemester = $stmt->fetch();
            if (!$studentSemester) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Akun mahasiswa aktif tidak ditemukan.'];
            }
            $semesterId = (int) ($studentSemester['semester_id'] ?? 0);
            $semesterNumber = (int) ($studentSemester['semester_number'] ?? 0);

            $stmt = $this->db->prepare(
                "SELECT pg.id, pg.semester_id, pg.name AS group_name, pg.leader_user_id,
                        leader.name AS leader_name, leader.role AS leader_role,
                        leader.status AS leader_status, leader.academic_status AS leader_academic_status,
                        leader_semester.id AS leader_semester_id,
                        leader_semester.name AS leader_semester_name,
                        leader.semester AS leader_semester_number
                 FROM project_group_members gm
                 JOIN project_groups pg ON pg.id = gm.group_id
                 LEFT JOIN users leader ON leader.id = pg.leader_user_id
                 LEFT JOIN semesters leader_semester ON leader_semester.code = CONCAT('S', leader.semester)
                 WHERE gm.student_user_id = ? AND pg.status = 'active'
                   AND (
                       pg.leader_user_id IS NULL
                       OR EXISTS (
                           SELECT 1 FROM project_group_members leader_member
                           WHERE leader_member.group_id = pg.id
                             AND leader_member.student_user_id = pg.leader_user_id
                       )
                   )
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$userId]);
            $group = $stmt->fetch();
            if ($groupId > 0 && (!$group || (int) $group['id'] !== $groupId)) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Keanggotaan kelompok berubah. Muat ulang halaman lalu coba kembali.'];
            }
            $groupId = $group ? (int) $group['id'] : 0;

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

            if ($groupId > 0) {
                $stmt = $this->db->prepare(
                    "SELECT id FROM project_claims
                     WHERE group_id = ? AND claimed_academic_year = ?
                       AND claimed_term = ? AND status = 'claimed'
                     FOR UPDATE"
                );
                $stmt->execute([$groupId, $academicPeriod['academic_year'], $academicPeriod['term']]);
                if ($stmt->fetch()) {
                    if ($semesterId > 0) {
                        $violationModel->log($userId, $groupId, $projectId, $semesterId, 'Percobaan klaim kedua pada semester yang sama');
                    }
                    $this->db->commit();
                    return [
                        'success' => false,
                        'message' => 'Kelompok sudah memiliki klaim aktif untuk semester ini.',
                    ];
                }
            }

            $stmt = $this->db->prepare(
                "SELECT id FROM project_claims
                 WHERE user_id = ? AND claimed_academic_year = ?
                   AND claimed_term = ? AND status = 'claimed'
                 FOR UPDATE"
            );
            $stmt->execute([$userId, $academicPeriod['academic_year'], $academicPeriod['term']]);
            if ($stmt->fetch()) {
                if ($semesterId > 0) {
                    $violationModel->log($userId, $groupId > 0 ? $groupId : null, $projectId, $semesterId, 'Percobaan klaim kedua pada semester yang sama');
                }
                $this->db->commit();
                return [
                    'success' => false,
                    'message' => 'Klaim aktif untuk semester ini sudah tersedia pada Profil.',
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

            $isAllSemesters = !empty($project['is_all_semesters']);
            $projectSemesterId = $isAllSemesters ? null : (int) ($project['semester_id'] ?? 0);

            // Proyek "Semua Semester" untuk kelompok menggunakan semester ketua.
            // Proyek spesifik dan klaim individu tetap menggunakan semester pengklaim.
            $claimSemesterId = $semesterId;
            $claimSemesterNumber = $semesterNumber;
            $leaderId = null;
            $leaderName = null;
            $leaderSemesterId = null;
            $leaderSemesterNumber = null;

            if ($groupId > 0) {
                $leaderId = !empty($group['leader_user_id']) ? (int) $group['leader_user_id'] : null;
                $leaderName = $group['leader_name'] ?? null;
                $leaderSemesterId = !empty($group['leader_semester_id']) ? (int) $group['leader_semester_id'] : null;
                $leaderSemesterNumber = !empty($group['leader_semester_number']) ? (int) $group['leader_semester_number'] : null;

                if ($isAllSemesters) {
                    if ($leaderId === null || $leaderSemesterId === null
                        || ($group['leader_role'] ?? '') !== 'mahasiswa'
                        || ($group['leader_status'] ?? '') !== 'active'
                        || ($group['leader_academic_status'] ?? '') !== 'aktif') {
                        $this->db->rollBack();
                        return ['success' => false, 'message' => 'Tentukan Ketua Kelompok aktif dengan semester yang valid terlebih dahulu sebelum mengklaim proyek Semua Semester.'];
                    }
                    $claimSemesterId = $leaderSemesterId;
                    $claimSemesterNumber = $leaderSemesterNumber;
                } elseif ($semesterId <= 0 || $projectSemesterId !== $semesterId) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => $semesterId <= 0
                        ? 'Semester akun Anda belum dapat dihitung. Periksa angkatan dan kalender akademik.'
                        : 'Proyek ini hanya dapat diklaim oleh mahasiswa dengan semester yang sesuai.'];
                }
            } else {
                if ($semesterId <= 0) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Semester akun Anda belum dapat dihitung. Periksa angkatan dan kalender akademik.'];
                }
                if (!$isAllSemesters && $projectSemesterId !== $semesterId) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Proyek ini tidak sesuai dengan semester Anda.'];
                }
            }

            $stmt = $this->db->prepare(
                'SELECT group_id, user_id FROM project_claims
                 WHERE project_id = ? AND claimed_academic_year = ? AND claimed_term = ?
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([$projectId, $academicPeriod['academic_year'], $academicPeriod['term']]);
            $projectOwner = $stmt->fetch();
            if ($projectOwner) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Proyek ini sudah diklaim.'];
            }

            if ($groupId > 0) {
                $stmt = $this->db->prepare(
                    "SELECT pc.id
                     FROM project_claims pc
                     JOIN project_group_members gm ON gm.student_user_id = pc.user_id
                     WHERE gm.group_id = ? AND pc.claimed_academic_year = ?
                       AND pc.claimed_term = ? AND pc.status = 'claimed'
                       AND pc.group_id IS NULL
                     LIMIT 1 FOR UPDATE"
                );
                $stmt->execute([$groupId, $academicPeriod['academic_year'], $academicPeriod['term']]);
                if ($stmt->fetch()) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Anggota kelompok memiliki klaim pribadi yang perlu dihubungkan melalui Profil terlebih dahulu.'];
                }
            }

            $ticketCode = $this->generateTicketCode();
            $claimedAt = date('Y-m-d H:i:s');

            $stmt = $this->db->prepare(
                'INSERT INTO project_claims
                    (ticket_code, project_id, user_id, group_id, semester_id,
                     claimed_academic_year, claimed_term, claimed_semester_number,
                     claimed_target_type, claimed_project_semester_id, claimed_claimant_semester_id,
                     claimed_leader_user_id, claimed_leader_name, claimed_leader_semester_id,
                     claimed_leader_semester_number,
                     claimed_student_name, claimed_student_nim, claimed_project_title,
                     claimed_group_name, claimed_at, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'claimed\')'
            );
            $stmt->execute([
                $ticketCode,
                $projectId,
                $userId,
                $groupId > 0 ? $groupId : null,
                $claimSemesterId,
                $academicPeriod['academic_year'],
                $academicPeriod['term'],
                $claimSemesterNumber ?: $claimSemesterId,
                $isAllSemesters ? 'all_semesters' : 'specific_semester',
                $projectSemesterId,
                $semesterId > 0 ? $semesterId : null,
                $leaderId,
                $leaderName,
                $leaderSemesterId,
                $leaderSemesterNumber,
                $studentSemester['name'],
                $studentSemester['nim'],
                $project['title'],
                $group['group_name'] ?? null,
                $claimedAt,
            ]);
            $claimId = (int) $this->db->lastInsertId();

            if ($groupId > 0) {
                $this->db->prepare('DELETE FROM project_members WHERE project_id = ?')->execute([$projectId]);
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
                       AND gm.student_user_id IS NOT NULL AND u.status = \'active\''
                );
                $memberInsert->execute([$projectId, $groupId]);

                $this->db->prepare(
                    'UPDATE project_groups SET active_project_id = ?, updated_at = NOW() WHERE id = ?'
                )->execute([$projectId, $groupId]);

                $this->db->prepare(
                    'DELETE FROM wishlists
                     WHERE project_id = ? AND (
                         group_id = ?
                         OR user_id IN (
                             SELECT student_user_id FROM project_group_members WHERE group_id = ?
                         )
                     )'
                )->execute([$projectId, $groupId, $groupId]);
            } else {
                $this->db->prepare(
                    'DELETE FROM wishlists WHERE project_id = ? AND user_id = ?'
                )->execute([$projectId, $userId]);
            }

            if ($this->db->inTransaction()) {
                $this->db->commit();
            }

            // Notifikasi klaim dikirim kepada pengklaim dan seluruh anggota akun
            // dalam kelompok setelah transaksi klaim berhasil di-commit.
            $recipients = [$userId];
            try {
                if ($groupId > 0) {
                    $memberStmt = $this->db->prepare(
                        'SELECT DISTINCT student_user_id FROM project_group_members WHERE group_id = ? AND student_user_id IS NOT NULL'
                    );
                    $memberStmt->execute([$groupId]);
                    foreach ($memberStmt->fetchAll(PDO::FETCH_COLUMN) as $memberUserId) {
                        $memberUserId = (int) $memberUserId;
                        if ($memberUserId > 0 && !in_array($memberUserId, $recipients, true)) {
                            $recipients[] = $memberUserId;
                        }
                    }
                }
                $notificationModel = new \App\Models\Notification();
                foreach ($recipients as $recipientId) {
                    $notificationModel->createNotification(
                        $recipientId,
                        'claim_success',
                        'Proyek Berhasil Diklaim',
                        'Proyek "' . $project['title'] . '" dengan nomor tiket ' . $ticketCode . ' berhasil diklaim.',
                        (string) $claimId,
                        '/claims/' . $claimId
                    );
                }

                // Kabari mahasiswa lain yang menyimpan proyek ini di wishlist agar segera memilih alternatif
                $wlStmt = $this->db->prepare(
                    "SELECT DISTINCT u.id
                     FROM wishlists w
                     LEFT JOIN project_group_members gm ON w.group_id IS NOT NULL AND gm.group_id = w.group_id
                     JOIN users u ON (u.id = w.user_id OR u.id = gm.student_user_id)
                     WHERE w.project_id = ?
                       AND u.role = 'mahasiswa'
                       AND u.status = 'active'"
                );
                $wlStmt->execute([$projectId]);
                foreach ($wlStmt->fetchAll(PDO::FETCH_COLUMN) as $wlUserId) {
                    $wlUserId = (int) $wlUserId;
                    if ($wlUserId > 0 && !in_array($wlUserId, $recipients, true)) {
                        $notificationModel->createUnique(
                            $wlUserId,
                            'wishlist_project_claimed',
                            'Proyek Wishlist Sudah Diklaim',
                            'Proyek "' . $project['title'] . '" di wishlist-mu baru saja diklaim mahasiswa/kelompok lain. Cek wishlist untuk memilih proyek cadangan!',
                            'wl_claim_' . $claimId,
                            '/wishlists'
                        );
                    }
                }
            } catch (Throwable $wlErr) {
                error_log('[ProjectClaim::notifyAfterClaim] ' . $wlErr->getMessage());
            }

            return [
                'success'     => true,
                'message'     => $groupId > 0
                    ? 'Klaim berhasil. Tiket proyek kelompok telah diterbitkan.'
                    : 'Klaim berhasil. Tiket proyek Anda telah diterbitkan.',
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

    public function linkToGroup(int $claimId, int $userId, int $groupId): array
    {
        try {
            $this->db->beginTransaction();

            $academicPeriod = $this->currentAcademicPeriod();
            if (!$academicPeriod) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Tidak ada periode akademik yang mencakup tanggal hari ini.'];
            }

            $stmt = $this->db->prepare(
                "SELECT s.id
                 FROM users u
                 JOIN semesters s ON s.code = CONCAT('S', u.semester)
                 WHERE u.id = ? AND u.role = 'mahasiswa' AND u.status = 'active'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$userId]);
            $studentSemesterId = (int) $stmt->fetchColumn();
            if ($studentSemesterId <= 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Data mahasiswa belum lengkap.'];
            }

            $stmt = $this->db->prepare(
                "SELECT pg.id, pg.semester_id, pg.name AS group_name, pg.leader_user_id,
                        leader.name AS leader_name,
                        leader_semester.id AS leader_semester_id,
                        leader_semester.name AS leader_semester_name,
                        leader.semester AS leader_semester_number
                 FROM project_groups pg
                 JOIN project_group_members gm ON gm.group_id = pg.id
                 LEFT JOIN users leader ON leader.id = pg.leader_user_id
                 LEFT JOIN semesters leader_semester ON leader_semester.code = CONCAT('S', leader.semester)
                 WHERE pg.id = ? AND pg.status = 'active' AND gm.student_user_id = ?
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$groupId, $userId]);
            $group = $stmt->fetch();
            if (!$group) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Kelompok aktif tidak ditemukan.'];
            }

            $stmt = $this->db->prepare(
                "SELECT pc.*, p.semester_id AS project_semester_id, p.is_all_semesters
                 FROM project_claims pc
                 JOIN projects p ON p.id = pc.project_id
                 WHERE pc.id = ? AND pc.user_id = ? AND pc.group_id IS NULL
                   AND pc.status = 'claimed'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$claimId, $userId]);
            $claim = $stmt->fetch();
            if (!$claim) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Klaim individu tidak ditemukan atau sudah terhubung.'];
            }
            if (($claim['claimed_academic_year'] ?? null) !== $academicPeriod['academic_year']
                || ($claim['claimed_term'] ?? null) !== $academicPeriod['term']) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Klaim dari periode akademik sebelumnya tidak dapat dihubungkan.'];
            }

            $semesterId = (int) $claim['semester_id'];
            $projectId = (int) $claim['project_id'];
            $isAllSemesters = !empty($claim['is_all_semesters']);
            $projectSemesterId = $isAllSemesters ? null : (int) ($claim['project_semester_id'] ?? 0);

            if ($semesterId !== $studentSemesterId) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Semester klaim harus sama dengan semester mahasiswa.'];
            }
            if (!$isAllSemesters && $projectSemesterId !== $semesterId) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Semester proyek tidak sesuai dengan klaim ini.'];
            }

            $claimSemesterId = $semesterId;
            $claimSemesterNumber = (int) ($claim['claimed_semester_number'] ?? $semesterId);
            $leaderId = null;
            $leaderName = null;
            $leaderSemesterId = null;
            $leaderSemesterNumber = null;

            if ($isAllSemesters) {
                if (empty($group['leader_user_id']) || empty($group['leader_semester_id'])) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Tentukan Ketua Kelompok terlebih dahulu sebelum menghubungkan klaim proyek Semua Semester.'];
                }
                $claimSemesterId = (int) $group['leader_semester_id'];
                $claimSemesterNumber = (int) $group['leader_semester_number'];
            }

            $leaderId = !empty($group['leader_user_id']) ? (int) $group['leader_user_id'] : null;
            $leaderName = $group['leader_name'] ?? null;
            $leaderSemesterId = !empty($group['leader_semester_id']) ? (int) $group['leader_semester_id'] : null;
            $leaderSemesterNumber = !empty($group['leader_semester_number']) ? (int) $group['leader_semester_number'] : null;

            $stmt = $this->db->prepare(
                "SELECT id FROM project_claims
                 WHERE group_id = ? AND claimed_academic_year = ?
                   AND claimed_term = ? AND status = 'claimed' AND id <> ?
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$groupId, $academicPeriod['academic_year'], $academicPeriod['term'], $claimId]);
            if ($stmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Kelompok sudah memiliki klaim aktif untuk semester ini.'];
            }

            $stmt = $this->db->prepare(
                "SELECT pc.id
                 FROM project_claims pc
                 JOIN project_group_members gm ON gm.student_user_id = pc.user_id
                 WHERE gm.group_id = ? AND pc.claimed_academic_year = ?
                   AND pc.claimed_term = ? AND pc.status = 'claimed'
                   AND pc.group_id IS NULL AND pc.id <> ?
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$groupId, $academicPeriod['academic_year'], $academicPeriod['term'], $claimId]);
            if ($stmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Anggota kelompok lain sudah memiliki klaim individu untuk semester ini.'];
            }

            $stmt = $this->db->prepare(
                "SELECT id FROM project_claims
                 WHERE project_id = ? AND claimed_academic_year = ?
                   AND claimed_term = ? AND id <> ?
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$projectId, $academicPeriod['academic_year'], $academicPeriod['term'], $claimId]);
            if ($stmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Proyek sudah memiliki klaim lain pada semester ini.'];
            }

            $this->db->prepare(
                'UPDATE project_claims
                 SET group_id = ?, semester_id = ?, claimed_semester_number = ?,
                     claimed_target_type = ?, claimed_project_semester_id = ?,
                     claimed_claimant_semester_id = ?, claimed_leader_user_id = ?,
                     claimed_leader_name = ?, claimed_leader_semester_id = ?,
                     claimed_leader_semester_number = ?, claimed_group_name = ?
                 WHERE id = ? AND group_id IS NULL'
            )->execute([
                $groupId,
                $claimSemesterId,
                $claimSemesterNumber,
                $isAllSemesters ? 'all_semesters' : 'specific_semester',
                $projectSemesterId,
                $semesterId,
                $leaderId,
                $leaderName,
                $leaderSemesterId,
                $leaderSemesterNumber,
                $group['group_name'] ?? null,
                $claimId,
            ]);
            $this->db->prepare(
                'UPDATE project_groups SET active_project_id = ?, updated_at = NOW() WHERE id = ?'
            )->execute([$projectId, $groupId]);
            $this->db->prepare('DELETE FROM project_members WHERE project_id = ?')->execute([$projectId]);
            $this->db->prepare(
                'INSERT INTO project_members
                    (project_id, user_id, group_member_id, member_name, member_nim, member_class, role_in_project, created_at)
                 SELECT ?, gm.student_user_id, gm.id,
                        COALESCE(u.name, gm.member_name),
                        COALESCE(u.nim, gm.member_nim),
                        COALESCE(u.class, gm.member_class),
                        CASE WHEN pg.leader_user_id = gm.student_user_id THEN \'Ketua\' ELSE \'Anggota\' END,
                        NOW()
                 FROM project_group_members gm
                 JOIN project_groups pg ON pg.id = gm.group_id
                 LEFT JOIN users u ON u.id = gm.student_user_id
                 WHERE gm.group_id = ? AND gm.student_user_id IS NOT NULL AND u.status = \'active\''
            )->execute([$projectId, $groupId]);

            $this->db->commit();
            return ['success' => true, 'message' => 'Klaim berhasil dihubungkan dengan kelompok.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int) $e->getCode() === 23000 || str_contains($e->getMessage(), 'Duplicate')) {
                return ['success' => false, 'message' => 'Konflik klaim mencegah pengaitan dengan kelompok.'];
            }
            error_log('[ProjectClaim::linkToGroup] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Klaim gagal dihubungkan dengan kelompok.'];
        }
    }

    /**
     * Perbarui snapshot kelompok pada klaim yang baru dihubungkan melalui undangan.
     * Tidak mengubah klaim lain, sehingga riwayat ketua sebelumnya tetap utuh.
     */
    public function refreshSnapshotForGroup(int $claimId, int $groupId): void
    {
        $stmt = $this->db->prepare(
            "SELECT pc.id, pc.semester_id, pc.claimed_semester_number, p.is_all_semesters,
                    p.semester_id AS project_semester_id,
                    pg.name AS group_name, pg.leader_user_id,
                    leader.name AS leader_name,
                    leader_semester.id AS leader_semester_id,
                    leader.semester AS leader_semester_number,
                    claimant_semester.id AS claimant_semester_id
             FROM project_claims pc
             JOIN projects p ON p.id = pc.project_id
             JOIN project_groups pg ON pg.id = ?
             LEFT JOIN users leader ON leader.id = pg.leader_user_id
             LEFT JOIN semesters leader_semester ON leader_semester.code = CONCAT('S', leader.semester)
             JOIN users claimant ON claimant.id = pc.user_id
             LEFT JOIN semesters claimant_semester ON claimant_semester.code = CONCAT('S', claimant.semester)
             WHERE pc.id = ?
             LIMIT 1"
        );
        $stmt->execute([$groupId, $claimId]);
        $row = $stmt->fetch();
        if (!$row) {
            return;
        }

        $isAllSemesters = !empty($row['is_all_semesters']);
        $claimSemesterId = (int) $row['semester_id'];
        $claimSemesterNumber = (int) ($row['claimed_semester_number'] ?? $claimSemesterId);
        if ($isAllSemesters && !empty($row['leader_semester_id'])) {
            $claimSemesterId = (int) $row['leader_semester_id'];
            $claimSemesterNumber = (int) $row['leader_semester_number'];
        }

        $this->db->prepare(
            'UPDATE project_claims
             SET semester_id = ?, claimed_semester_number = ?,
                 claimed_target_type = ?, claimed_project_semester_id = ?,
                 claimed_claimant_semester_id = ?, claimed_leader_user_id = ?,
                 claimed_leader_name = ?, claimed_leader_semester_id = ?,
                 claimed_leader_semester_number = ?, claimed_group_name = ?
             WHERE id = ?'
        )->execute([
            $claimSemesterId,
            $claimSemesterNumber,
            $isAllSemesters ? 'all_semesters' : 'specific_semester',
            $isAllSemesters ? null : (int) $row['project_semester_id'],
            (int) ($row['claimant_semester_id'] ?? 0) ?: null,
            !empty($row['leader_user_id']) ? (int) $row['leader_user_id'] : null,
            $row['leader_name'] ?? null,
            !empty($row['leader_semester_id']) ? (int) $row['leader_semester_id'] : null,
            !empty($row['leader_semester_number']) ? (int) $row['leader_semester_number'] : null,
            $row['group_name'] ?? null,
            $claimId,
        ]);
    }
}
