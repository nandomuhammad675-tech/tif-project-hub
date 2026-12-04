<?php

namespace App\Models;

use App\Core\Model;
use App\Helpers\ImageUploader;

class Project extends Model
{
    protected string $table = 'projects';

    private const STUDENT_EDITABLE_FIELDS = [
        'title',
        'short_desc',
        'description',
        'technologies',
        'github_url',
        'demo_url',
        'updated_at',
    ];

    private function memberCountSql(?int $claimSemesterId): string
    {
        if ($claimSemesterId !== null) {
            // Proyek Semua Semester hanya memiliki satu slot klaim per periode,
            // sehingga status terpakai tidak boleh bergantung pada semester viewer.
            return "(SELECT COUNT(*) FROM project_claims pc
                    WHERE pc.project_id = p.id
                      AND (p.is_all_semesters = 1 OR pc.semester_id = p.semester_id)
                      AND pc.claimed_academic_year = (SELECT academic_year FROM current_academic_period LIMIT 1)
                      AND pc.claimed_term = (SELECT term FROM current_academic_period LIMIT 1)
                      AND pc.status = 'claimed')";
        }

        return '(SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id AND pm.removed_at IS NULL)';
    }

    public function updateStudentFields(int $projectId, array $data): bool
    {
        $allowed = array_intersect_key($data, array_flip(self::STUDENT_EDITABLE_FIELDS));
        if (!$allowed) {
            return false;
        }

        return $this->update($projectId, $allowed);
    }

    public function getPublished(
        array $filters = [],
        string $sort = 'newest',
        int $limit = 12,
        int $offset = 0,
        ?int $claimSemesterId = null
    ): array
    {
        $where = ['p.is_published = 1'];
        $params = [];
        $memberCountSql = $this->memberCountSql($claimSemesterId);

        if (!empty($filters['q'])) {
            $where[] = '(p.title LIKE ? OR p.description LIKE ? OR p.technologies LIKE ? OR p.short_desc LIKE ?)';
            $q = '%' . $filters['q'] . '%';
            $params = array_merge($params, [$q, $q, $q, $q]);
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['semester_id'])) {
            $where[] = '(p.semester_id = ? OR p.is_all_semesters = 1)';
            $params[] = $filters['semester_id'];
        }
        if (!empty($filters['course'])) {
            $where[] = 'p.course_name LIKE ?';
            $params[] = '%' . $filters['course'] . '%';
        }
        if (!empty($filters['tech'])) {
            $where[] = 'p.technologies LIKE ?';
            $params[] = '%' . $filters['tech'] . '%';
        }
        // Student-facing status is scoped to the student's semester claim history.
        if (!empty($filters['availability'])) {
            if ($filters['availability'] === 'available') {
                $where[] = "{$memberCountSql} = 0";
            } elseif ($filters['availability'] === 'taken') {
                $where[] = "{$memberCountSql} > 0";
            }
        }

        $order = match ($sort) {
            'popular' => 'p.view_count DESC',
            'title'   => 'p.title ASC',
            default   => 'p.created_at DESC',
        };

        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $sql = "SELECT p.*, c.name AS category_name, c.icon AS category_icon, c.slug AS category_slug,
                       CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name,
                       s.code AS semester_code,
                       {$memberCountSql} AS member_count
                FROM projects p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN semesters s ON s.id = p.semester_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY {$order}
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countPublished(array $filters = [], ?int $claimSemesterId = null): int
    {
        $where = ['p.is_published = 1'];
        $params = [];
        $memberCountSql = $this->memberCountSql($claimSemesterId);

        if (!empty($filters['q'])) {
            $where[] = '(p.title LIKE ? OR p.description LIKE ? OR p.technologies LIKE ? OR p.short_desc LIKE ?)';
            $q = '%' . $filters['q'] . '%';
            $params = array_merge($params, [$q, $q, $q, $q]);
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['semester_id'])) {
            $where[] = '(p.semester_id = ? OR p.is_all_semesters = 1)';
            $params[] = $filters['semester_id'];
        }
        if (!empty($filters['course'])) {
            $where[] = 'p.course_name LIKE ?';
            $params[] = '%' . $filters['course'] . '%';
        }
        if (!empty($filters['tech'])) {
            $where[] = 'p.technologies LIKE ?';
            $params[] = '%' . $filters['tech'] . '%';
        }
        if (!empty($filters['availability'])) {
            if ($filters['availability'] === 'available') {
                $where[] = "{$memberCountSql} = 0";
            } elseif ($filters['availability'] === 'taken') {
                $where[] = "{$memberCountSql} > 0";
            }
        }

        $sql = "SELECT COUNT(*) FROM projects p WHERE " . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function findBySlug(string $slug, ?int $claimSemesterId = null): ?array
    {
        $memberCountSql = $this->memberCountSql($claimSemesterId);
        $sql = "SELECT p.*, c.name AS category_name, c.icon AS category_icon,
                       CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name,
                       s.code AS semester_code,
                       {$memberCountSql} AS member_count
                FROM projects p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN semesters s ON s.id = p.semester_id
                WHERE p.slug = ? AND p.is_published = 1
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findWithDetails(int $id): ?array
    {
        $sql = "SELECT p.*, c.name AS category_name, c.icon AS category_icon,
                       CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name,
                       (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id) AS member_count
                FROM projects p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN semesters s ON s.id = p.semester_id
                WHERE p.id = ?
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Mengizinkan seluruh anggota aktif dari kelompok pemilik klaim mengedit
     * pekerjaan proyek. Untuk klaim individu, hanya user pemilik klaim yang
     * dapat mengeditnya. Hak edit tidak bergantung pada semester saat ini agar
     * proyek tetap dapat dikerjakan setelah periode akademik berganti.
     */
    public function hasActiveClaim(int $projectId, int $userId, int $groupId, int $semesterId): bool
    {
        if ($projectId <= 0 || $userId <= 0) {
            return false;
        }

        if ($groupId > 0) {
            $stmt = $this->db->prepare(
                "SELECT 1
                 FROM project_claims pc
                 JOIN project_groups pg ON pg.id = pc.group_id
                 JOIN project_group_members gm ON gm.group_id = pg.id AND gm.student_user_id = ?
                 WHERE pc.project_id = ? AND pc.group_id = ?
                   AND pc.status = 'claimed'
                   AND pg.status = 'active'
                   AND pg.active_project_id = pc.project_id
                 LIMIT 1"
            );
            $stmt->execute([$userId, $projectId, $groupId]);
            return (bool) $stmt->fetchColumn();
        }

        if ($semesterId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT 1 FROM project_claims
             WHERE project_id = ? AND user_id = ? AND group_id IS NULL
               AND semester_id = ? AND status = 'claimed'
             LIMIT 1"
        );
        $stmt->execute([$projectId, $userId, $semesterId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Peta [user_id => judul proyek] untuk mahasiswa yang sudah tergabung di proyek,
     * tidak termasuk proyek $excludeProjectId (dipakai saat edit proyek).
     */
    public function getAssignedStudentMap(?int $excludeProjectId = null): array
    {
        $sql = 'SELECT pm.user_id, p.title FROM project_members pm JOIN projects p ON p.id = pm.project_id WHERE pm.user_id IS NOT NULL AND pm.removed_at IS NULL';
        $params = [];
        if ($excludeProjectId) {
            $sql .= ' AND pm.project_id != ?';
            $params[] = $excludeProjectId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['user_id']] = (string) $row['title'];
        }
        return $map;
    }

    public function getMembers(int $projectId): array
    {
        $sql = "SELECT u.id, pm.group_member_id,
                       COALESCE(u.name, pm.member_name, gm.member_name) AS name,
                       COALESCE(u.nim, pm.member_nim, gm.member_nim) AS nim,
                       COALESCE(u.class, pm.member_class, gm.member_class) AS class,
                       pm.role_in_project, pm.removed_at
                FROM project_members pm
                LEFT JOIN users u ON u.id = pm.user_id
                LEFT JOIN project_group_members gm ON gm.id = pm.group_member_id
                WHERE pm.project_id = ?
                ORDER BY pm.role_in_project = 'Ketua' DESC,
                         COALESCE(u.name, pm.member_name, gm.member_name) ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    public function incrementViews(int $id): void
    {
        $this->db->prepare('UPDATE projects SET view_count = view_count + 1 WHERE id = ?')->execute([$id]);
    }

    public function getLatest(int $limit = 6): array
    {
        return $this->getPublished([], 'newest', $limit);
    }

    public function getPopular(int $limit = 6): array
    {
        return $this->getPublished([], 'popular', $limit);
    }

    public function getByCategory(): array
    {
        $sql = "SELECT c.id, c.name, c.icon, c.slug, COUNT(p.id) AS total
                FROM categories c
                LEFT JOIN projects p ON p.category_id = c.id AND p.is_published = 1
                WHERE c.type IN ('project', 'both')
                GROUP BY c.id
                ORDER BY total DESC, c.name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getBySemester(): array
    {
        $sql = "SELECT s.id, s.name, s.code, COUNT(p.id) AS total
                FROM semesters s
                LEFT JOIN projects p ON (p.semester_id = s.id OR p.is_all_semesters = 1) AND p.is_published = 1
                WHERE s.code IN ('S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8')
                GROUP BY s.id
                ORDER BY s.id ASC";
        return $this->db->query($sql)->fetchAll();
    }

    // ------------------------------------------------------------------
    // Statistik untuk dashboard admin
    // ------------------------------------------------------------------

    /**
     * Total proyek, yang dipublikasikan, dan yang sudah dikerjakan (punya anggota)
     */
    public function dashboardStats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(is_published = 1), 0) AS published,
                    COALESCE(SUM(EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = projects.id)), 0) AS taken
             FROM projects"
        )->fetch() ?: [];
        return [
            'total'     => (int) ($row['total'] ?? 0),
            'published' => (int) ($row['published'] ?? 0),
            'taken'     => (int) ($row['taken'] ?? 0),
        ];
    }

    public function countByCategory(int $limit = 6): array
    {
        $limit = max(1, min(50, $limit));
        return $this->db->query(
            "SELECT c.name, COUNT(p.id) AS total
             FROM categories c
             JOIN projects p ON p.category_id = c.id
             GROUP BY c.id, c.name
             ORDER BY total DESC, c.name ASC
             LIMIT " . $limit
        )->fetchAll();
    }

    public function countBySemesterAdmin(): array
    {
        return $this->db->query(
            "SELECT s.id, s.name, COUNT(p.id) AS total
             FROM semesters s
             LEFT JOIN projects p ON (p.semester_id = s.id OR p.is_all_semesters = 1)
             WHERE s.code IN ('S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8')
             GROUP BY s.id, s.name
             ORDER BY s.id ASC"
        )->fetchAll();
    }

    /**
     * Proyek terbaru beserta nama Ketua-nya
     */
    public function getRecentWithLeader(int $limit = 6): array
    {
        $limit = max(1, min(50, $limit));
        return $this->db->query(
            "SELECT p.*, c.name AS category_name,
                    CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name,
                    (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id) AS member_count,
                    (SELECT u.name FROM project_members pm JOIN users u ON u.id = pm.user_id
                      WHERE pm.project_id = p.id AND pm.role_in_project = 'Ketua' LIMIT 1) AS leader_name,
                    (SELECT COUNT(*) FROM project_images pi WHERE pi.project_id = p.id) AS image_count
             FROM projects p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN semesters s ON s.id = p.semester_id
             ORDER BY p.created_at DESC
             LIMIT " . $limit
        )->fetchAll();
    }

    public function getAllAdmin(): array
    {
        $sql = "SELECT p.*, c.name AS category_name,
                       CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name,
                       (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id) AS member_count,
                       (SELECT COUNT(*) FROM project_images pi WHERE pi.project_id = p.id) AS image_count
                FROM projects p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN semesters s ON s.id = p.semester_id
                ORDER BY p.created_at DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function createProject(array $data): int
    {
        $data['slug'] = $this->makeSlug($data['title']);
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->create($data);
    }

    /**
     * Cek apakah proyek sudah diambil (punya anggota)
     */
    public function isTaken(int $projectId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM project_members WHERE project_id = ?');
        $stmt->execute([$projectId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Cek apakah mahasiswa sudah tergabung di proyek manapun
     */
    public function userHasProject(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM project_members WHERE user_id = ? AND removed_at IS NULL');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Ambil proyek yang sedang dikerjakan mahasiswa
     */
    public function getUserProject(int $userId): ?array
    {
        $sql = "SELECT p.*, c.name AS category_name, c.icon AS category_icon,
                       CASE WHEN p.is_all_semesters = 1 THEN 'Semua Semester' ELSE s.name END AS semester_name,
                       pm.role_in_project
                FROM project_members pm
                JOIN projects p ON p.id = pm.project_id
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN semesters s ON s.id = p.semester_id
                WHERE pm.user_id = ? AND pm.removed_at IS NULL
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Mahasiswa mengambil / mengklaim proyek
     * Aturan: 1 mahasiswa = 1 proyek, proyek yang sudah ada anggota tidak bisa diambil
     */
    public function claimProject(int $projectId, int $userId): array
    {
        // Sudah punya proyek?
        if ($this->userHasProject($userId)) {
            return ['success' => false, 'message' => 'Anda sudah tergabung di satu proyek. Setiap mahasiswa hanya boleh mengerjakan satu proyek.'];
        }

        // Proyek sudah diambil?
        if ($this->isTaken($projectId)) {
            return ['success' => false, 'message' => 'Proyek ini sudah dikerjakan mahasiswa lain dan tidak bisa diambil lagi.'];
        }

        // Proyek ada & published?
        $project = $this->find($projectId);
        if (!$project || !(int)$project['is_published']) {
            return ['success' => false, 'message' => 'Proyek tidak ditemukan.'];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO project_members (project_id, user_id, role_in_project, created_at) VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([$projectId, $userId, 'Ketua']);

        return ['success' => true, 'message' => 'Berhasil mengambil proyek. Selamat mengerjakan!'];
    }

    // ------------------------------------------------------------------
    // Kelompok proyek: Ketua ditetapkan admin, anggota ditambah oleh Ketua
    // ------------------------------------------------------------------

    public function isLeader(int $projectId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM project_members WHERE project_id = ? AND user_id = ? AND role_in_project = 'Ketua'"
        );
        $stmt->execute([$projectId, $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function isLeaderOfAny(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM project_members WHERE user_id = ? AND role_in_project = 'Ketua'"
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function isMember(int $projectId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM project_members WHERE project_id = ? AND user_id = ? AND removed_at IS NULL'
        );
        $stmt->execute([$projectId, $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Pastikan $userId adalah mahasiswa aktif.
     */
    private function activeStudent(int $userId): ?array
    {
        $u = (new User())->find($userId);
        if (!$u || ($u['role'] ?? '') !== 'mahasiswa' || ($u['status'] ?? 'active') !== 'active') {
            return null;
        }
        return $u;
    }

    /**
     * Tambah anggota (role "Anggota"). Mahasiswa harus belum punya proyek lain.
     */
    public function addMember(int $projectId, int $userId): array
    {
        if (!$this->find($projectId)) {
            return ['success' => false, 'message' => 'Proyek tidak ditemukan.'];
        }
        $u = $this->activeStudent($userId);
        if (!$u) {
            return ['success' => false, 'message' => 'Mahasiswa tidak ditemukan.'];
        }
        if ($this->isMember($projectId, $userId)) {
            return ['success' => false, 'message' => $u['name'] . ' sudah menjadi anggota kelompok ini.'];
        }
        if ($this->userHasProject($userId)) {
            return ['success' => false, 'message' => $u['name'] . ' sudah tergabung di proyek lain.'];
        }
        try {
            $this->db->prepare(
                'INSERT INTO project_members (project_id, user_id, role_in_project, created_at) VALUES (?, ?, ?, NOW())'
            )->execute([$projectId, $userId, 'Anggota']);
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Gagal menambahkan anggota. Silakan coba lagi.'];
        }
        return ['success' => true, 'message' => $u['name'] . ' berhasil ditambahkan ke kelompok.'];
    }

    /**
     * Keluarkan anggota. Ketua tidak bisa dikeluarkan (diganti admin).
     */
    public function removeMember(int $projectId, int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT role_in_project FROM project_members
             WHERE project_id = ? AND user_id = ? AND removed_at IS NULL'
        );
        $stmt->execute([$projectId, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['success' => false, 'message' => 'Anggota tidak ditemukan di kelompok ini.'];
        }
        if (($row['role_in_project'] ?? '') === 'Ketua') {
            return ['success' => false, 'message' => 'Ketua tidak bisa dikeluarkan. Hubungi admin untuk mengganti Ketua.'];
        }
        $this->db->prepare('DELETE FROM project_members WHERE project_id = ? AND user_id = ?')->execute([$projectId, $userId]);
        return ['success' => true, 'message' => 'Anggota dikeluarkan dari kelompok.'];
    }

    /**
     * Tetapkan Ketua proyek (dipakai admin). Ketua lama menjadi Anggota,
     * anggota lain tidak disentuh.
     */
    public function setLeader(int $projectId, int $userId): array
    {
        if (!$this->find($projectId)) {
            return ['success' => false, 'message' => 'Proyek tidak ditemukan.'];
        }
        $u = $this->activeStudent($userId);
        if (!$u) {
            return ['success' => false, 'message' => 'Mahasiswa yang dipilih tidak ditemukan.'];
        }

        try {
            $this->db->beginTransaction();

            if ($this->isMember($projectId, $userId)) {
                $this->db->prepare("UPDATE project_members SET role_in_project = 'Ketua' WHERE project_id = ? AND user_id = ?")
                    ->execute([$projectId, $userId]);
            } else {
                if ($this->userHasProject($userId)) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => $u['name'] . ' sudah tergabung di proyek lain.'];
                }
                $this->db->prepare(
                    'INSERT INTO project_members (project_id, user_id, role_in_project, created_at) VALUES (?, ?, ?, NOW())'
                )->execute([$projectId, $userId, 'Ketua']);
            }

            $this->db->prepare(
                "UPDATE project_members SET role_in_project = 'Anggota' WHERE project_id = ? AND user_id != ? AND role_in_project = 'Ketua'"
            )->execute([$projectId, $userId]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => 'Gagal menetapkan Ketua. Silakan coba lagi.'];
        }
        return ['success' => true, 'message' => $u['name'] . ' ditetapkan sebagai Ketua.'];
    }

    /**
     * Lepas seluruh anggota (proyek kembali tersedia).
     */
    public function releaseAllMembers(int $projectId): void
    {
        $this->db->prepare('DELETE FROM project_members WHERE project_id = ?')->execute([$projectId]);
    }

    public function syncMembers(int $projectId, array $userIds): void
    {
        // Validasi: setiap user hanya boleh 1 proyek
        foreach ($userIds as $uid) {
            if (!$uid) continue;
            $stmt = $this->db->prepare(
                'SELECT project_id FROM project_members
                 WHERE user_id = ? AND project_id != ? AND removed_at IS NULL LIMIT 1'
            );
            $stmt->execute([$uid, $projectId]);
            if ($stmt->fetch()) {
                // Skip user yang sudah di proyek lain
                continue;
            }
        }

        $this->db->prepare('DELETE FROM project_members WHERE project_id = ?')->execute([$projectId]);
        $stmt = $this->db->prepare('INSERT INTO project_members (project_id, user_id, role_in_project) VALUES (?, ?, ?)');
        $first = true;
        foreach ($userIds as $uid) {
            if (!$uid) continue;
            // Cek lagi apakah user free
            $check = $this->db->prepare('SELECT COUNT(*) FROM project_members WHERE user_id = ?');
            $check->execute([$uid]);
            if ((int)$check->fetchColumn() > 0) continue;

            $stmt->execute([$projectId, $uid, $first ? 'Ketua' : 'Anggota']);
            $first = false;
        }
    }

    private function makeSlug(string $title): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        if ($slug === '') {
            $slug = 'proyek-' . bin2hex(random_bytes(4));
        }
        $base = $slug;
        $i = 1;
        while ($this->findBy('slug', $slug)) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    // ========== GALERI FOTO ==========

    public function getImages(int $projectId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM project_images WHERE project_id = ? ORDER BY is_cover DESC, sort_order ASC, id ASC'
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    public function addImages(int $projectId, array $filenames): void
    {
        if (!$filenames) {
            return;
        }
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM project_images WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $order = (int) $stmt->fetchColumn();

        $ins = $this->db->prepare(
            'INSERT INTO project_images (project_id, filename, is_cover, sort_order) VALUES (?, ?, 0, ?)'
        );
        foreach ($filenames as $fn) {
            $ins->execute([$projectId, $fn, ++$order]);
        }
        $this->ensureCover($projectId);
    }

    /**
     * Hapus foto (file + record) milik proyek tertentu
     */
    public function deleteImages(int $projectId, array $imageIds): void
    {
        $imageIds = array_values(array_filter(array_map('intval', $imageIds)));
        if (!$imageIds) {
            return;
        }
        $sel = $this->db->prepare('SELECT id, filename FROM project_images WHERE id = ? AND project_id = ?');
        $del = $this->db->prepare('DELETE FROM project_images WHERE id = ?');
        foreach ($imageIds as $id) {
            $sel->execute([$id, $projectId]);
            if ($row = $sel->fetch()) {
                ImageUploader::delete($row['filename']);
                $del->execute([$row['id']]);
            }
        }
        $this->ensureCover($projectId);
    }

    public function setCover(int $projectId, int $imageId): void
    {
        $chk = $this->db->prepare('SELECT COUNT(*) FROM project_images WHERE id = ? AND project_id = ?');
        $chk->execute([$imageId, $projectId]);
        if ((int) $chk->fetchColumn() === 0) {
            return;
        }
        $this->db->prepare('UPDATE project_images SET is_cover = 0 WHERE project_id = ?')->execute([$projectId]);
        $this->db->prepare('UPDATE project_images SET is_cover = 1 WHERE id = ?')->execute([$imageId]);
        $this->syncThumbnail($projectId);
    }

    /**
     * Simpan urutan foto sesuai urutan id yang dikirim form (1, 2, 3, ...)
     * Hanya foto milik proyek ini yang ikut diubah.
     */
    public function reorderImages(int $projectId, array $orderedIds): void
    {
        $orderedIds = array_values(array_unique(array_filter(array_map('intval', $orderedIds))));
        if (!$orderedIds) {
            return;
        }
        $upd = $this->db->prepare('UPDATE project_images SET sort_order = ? WHERE id = ? AND project_id = ?');
        foreach ($orderedIds as $pos => $imageId) {
            $upd->execute([$pos + 1, $imageId, $projectId]);
        }
    }

    /**
     * Pastikan selalu ada 1 cover bila proyek punya foto
     */
    private function ensureCover(int $projectId): void
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM project_images WHERE project_id = ? AND is_cover = 1');
        $stmt->execute([$projectId]);
        if ((int) $stmt->fetchColumn() === 0) {
            $this->db->prepare(
                'UPDATE project_images SET is_cover = 1 WHERE project_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1'
            )->execute([$projectId]);
        }
        $this->syncThumbnail($projectId);
    }

    /**
     * Kolom projects.thumbnail = nama file cover (dipakai kartu katalog)
     */
    private function syncThumbnail(int $projectId): void
    {
        $stmt = $this->db->prepare('SELECT filename FROM project_images WHERE project_id = ? AND is_cover = 1 LIMIT 1');
        $stmt->execute([$projectId]);
        $thumb = $stmt->fetchColumn() ?: null;
        $this->db->prepare('UPDATE projects SET thumbnail = ? WHERE id = ?')->execute([$thumb, $projectId]);
    }

    /**
     * Hapus proyek beserta semua file fotonya
     */
    public function deleteWithImages(int $projectId): void
    {
        $stmt = $this->db->prepare('SELECT filename FROM project_images WHERE project_id = ?');
        $stmt->execute([$projectId]);
        foreach ($stmt->fetchAll() as $row) {
            ImageUploader::delete($row['filename']);
        }
        $this->delete($projectId);
    }

    public function countAll(): int
    {
        return $this->count();
    }
}
