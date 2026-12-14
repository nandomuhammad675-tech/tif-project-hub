<?php

namespace App\Controllers\Api;

use App\Helpers\ImageUploader;
use App\Helpers\RateLimiter;
use App\Helpers\SecurityLogger;
use App\Models\Category;
use App\Models\Project;
use App\Models\ProjectClaim;
use App\Models\ProjectGroup;
use App\Models\Semester;
use App\Models\WarSetting;
use App\Models\Wishlist;

/**
 * Project API Controller untuk aplikasi mobile TIF Hub.
 * Menyediakan katalog proyek, detail proyek + galeri + anggota, klaim Project War,
 * dan toggle wishlist menggunakan model bisnis inti yang sama dengan web.
 */
class ProjectController extends ApiController
{
    private ?Project $projectModel = null;
    private ?Category $categoryModel = null;
    private ?Semester $semesterModel = null;

    private function projectModel(): Project
    {
        return $this->projectModel ??= new Project();
    }

    private function categoryModel(): Category
    {
        return $this->categoryModel ??= new Category();
    }

    private function semesterModel(): Semester
    {
        return $this->semesterModel ??= new Semester();
    }

    public function index(): never
    {
        $user = $this->requireAuth();
        $isStudent = ($user['role'] ?? '') === 'mahasiswa';
        $userId = (int) $user['id'];

        $studentSemester   = $isStudent ? $this->semesterModel()->forStudent($userId) : null;
        $studentSemesterId = (int) ($studentSemester['id'] ?? 0);
        $group             = $isStudent ? (new ProjectGroup())->resolveLoginGroup($userId) : null;
        $groupId           = (int) ($group['id'] ?? 0);
        $leaderSemester    = ($isStudent && $groupId > 0)
            ? (new ProjectGroup())->activeLeaderSemester($groupId)
            : null;
        $allSemesterEligible = $isStudent && ($groupId > 0
            ? !empty($leaderSemester['semester_id'])
            : $studentSemesterId > 0);

        $filters = [
            'q'            => $this->queryString('q'),
            'category_id'  => $this->queryString('category_id'),
            'semester_id'  => $this->queryString('semester_id'),
            'course'       => $this->queryString('course'),
            'tech'         => $this->queryString('tech'),
            'availability' => $this->queryString('availability'),
        ];
        $sort    = $this->queryString('sort', 'newest');
        $page    = max(1, $this->queryInt('page', 1));
        $perPage = max(1, min(30, $this->queryInt('limit', 12)));
        $offset  = ($page - 1) * $perPage;

        $scopeSemesterId = $isStudent ? $studentSemesterId : 0;
        $rows  = $this->projectModel()->getPublished($filters, $sort, $perPage, $offset, $scopeSemesterId);
        $total = $this->projectModel()->countPublished($filters, $scopeSemesterId);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $warModel  = new WarSetting();
        $war       = $warModel->current();
        $warActive = $warModel->isWarActive($war);
        $warStatus = $warModel->statusLabel($war);

        $claimModel = new ProjectClaim();
        $userClaim  = $isStudent ? $claimModel->findForStudentAndSemester($userId, $groupId, $studentSemesterId) : null;
        $wishlistIds = $isStudent ? (new Wishlist())->getProjectIdsForUser($groupId, $userId) : [];
        $wishlistSet = array_flip(array_map('intval', $wishlistIds));

        $items = array_map(function (array $row) use (
            $isStudent,
            $warActive,
            $userClaim,
            $studentSemesterId,
            $allSemesterEligible,
            $wishlistSet
        ): array {
            $id = (int) $row['id'];
            $isTaken = (int) ($row['member_count'] ?? 0) > 0;
            $isAllSem = !empty($row['is_all_semesters']);
            $isClaimable = !isset($row['is_claimable']) || (int) $row['is_claimable'] === 1;
            $semesterMatches = $isStudent && ($isAllSem
                ? $allSemesterEligible
                : ($studentSemesterId > 0 && (int) ($row['semester_id'] ?? 0) === $studentSemesterId));
            $canClaim = $isStudent && $warActive && $isClaimable && !$isTaken && $userClaim === null && $semesterMatches;

            return $this->formatProject($row, [
                'is_taken'         => $isTaken,
                'semester_matches' => $semesterMatches,
                'can_claim'        => $canClaim,
                'is_wishlisted'    => isset($wishlistSet[$id]),
            ]);
        }, $rows);

        $this->ok([
            'projects' => $items,
            'meta'     => [
                'page'                => $page,
                'per_page'            => $perPage,
                'total'               => $total,
                'total_pages'         => $totalPages,
                'has_claim'           => $userClaim !== null,
                'active_claim_id'     => $userClaim ? (int) $userClaim['id'] : null,
                'active_ticket_code'  => $userClaim ? (string) ($userClaim['ticket_code'] ?? '') : null,
                'student_semester_id' => $studentSemesterId > 0 ? $studentSemesterId : null,
                'war'                 => [
                    'is_active'     => $warActive,
                    'status'        => $warStatus,
                    'semester_name' => $war['semester_name'] ?? null,
                    'starts_at'     => $war['starts_at'] ?? null,
                    'ends_at'       => $war['ends_at'] ?? null,
                ],
                'categories' => array_map(static fn(array $c): array => [
                    'id'   => (int) $c['id'],
                    'name' => (string) $c['name'],
                    'slug' => (string) $c['slug'],
                    'icon' => $c['icon'] ?? null,
                ], $this->categoryModel()->forProjects()),
                'semesters' => array_map(static fn(array $s): array => [
                    'id'   => (int) $s['id'],
                    'name' => (string) $s['name'],
                    'code' => (string) $s['code'],
                ], $this->semesterModel()->allOrdered()),
            ],
        ], 'Daftar proyek dimuat.');
    }

    public function show(string $idOrSlug): never
    {
        $user = $this->requireAuth();
        $isStudent = ($user['role'] ?? '') === 'mahasiswa';
        $userId = (int) $user['id'];

        $studentSemester   = $isStudent ? $this->semesterModel()->forStudent($userId) : null;
        $studentSemesterId = (int) ($studentSemester['id'] ?? 0);
        $scopeSemesterId   = $isStudent ? $studentSemesterId : 0;

        $project = ctype_digit($idOrSlug)
            ? $this->findPublishedById((int) $idOrSlug, $scopeSemesterId)
            : $this->projectModel()->findBySlug($idOrSlug, $scopeSemesterId);

        if (!$project) {
            $this->error('Proyek tidak ditemukan.', 404);
        }

        $projectId = (int) $project['id'];
        // Cegah spam inflasi view_count berulang oleh user yang sama dalam 2 menit
        $viewRateKey = 'api_view:' . $userId . ':' . $projectId;
        $viewLimit = RateLimiter::check($viewRateKey, 1, 120);
        if (!$viewLimit['blocked']) {
            RateLimiter::hit($viewRateKey, 120);
            $this->projectModel()->incrementViews($projectId);
            $project['view_count'] = (int) ($project['view_count'] ?? 0) + 1;
        }

        $group = $isStudent ? (new ProjectGroup())->resolveLoginGroup($userId) : null;
        $groupId = (int) ($group['id'] ?? 0);
        $leaderSemester = ($isStudent && $groupId > 0)
            ? (new ProjectGroup())->activeLeaderSemester($groupId)
            : null;
        $allSemesterEligible = $isStudent && ($groupId > 0
            ? !empty($leaderSemester['semester_id'])
            : $studentSemesterId > 0);

        $claimModel = new ProjectClaim();
        $claimInfo = $claimModel->findByProjectAndSemester($projectId, $scopeSemesterId);
        $members = ($claimInfo && !empty($claimInfo['group_id']))
            ? $claimModel->getGroupMembers((int) $claimInfo['group_id'])
            : $this->projectModel()->getMembers($projectId);

        $userClaim = $isStudent ? $claimModel->findForStudentAndSemester($userId, $groupId, $studentSemesterId) : null;
        $isWishlisted = $isStudent ? (new Wishlist())->isWishlisted($groupId, $projectId, $userId) : false;

        $warModel = new WarSetting();
        $war = $warModel->current();
        $warActive = $warModel->isWarActive($war);

        $isTaken = $claimInfo !== null || (int) ($project['member_count'] ?? 0) > 0;
        $isClaimable = !isset($project['is_claimable']) || (int) $project['is_claimable'] === 1;
        $semesterMatches = $isStudent && (!empty($project['is_all_semesters'])
            ? $allSemesterEligible
            : ($studentSemesterId > 0 && (int) ($project['semester_id'] ?? 0) === $studentSemesterId));
        $canClaim = $isStudent && $warActive && $isClaimable && !$isTaken && $userClaim === null && $semesterMatches;

        $images = array_map(static fn(array $im): array => [
            'id'         => (int) $im['id'],
            'filename'   => (string) $im['filename'],
            'url'        => ImageUploader::url((string) $im['filename']),
            'is_cover'   => !empty($im['is_cover']),
            'sort_order' => (int) ($im['sort_order'] ?? 0),
        ], $this->projectModel()->getImages($projectId));

        $formattedMembers = array_map(static fn(array $m): array => [
            'id'              => isset($m['user_id']) ? (int) $m['user_id'] : (isset($m['id']) ? (int) $m['id'] : null),
            'name'            => (string) ($m['name'] ?? ''),
            'nim'             => isset($m['nim']) ? (string) $m['nim'] : null,
            'class'           => isset($m['class']) ? (string) $m['class'] : null,
            'role_in_project' => (string) ($m['role_in_project'] ?? 'Anggota'),
        ], $members);

        $claimIsMine = $claimInfo !== null && $isStudent && (
            (int) ($claimInfo['user_id'] ?? 0) === $userId
            || ($groupId > 0 && (int) ($claimInfo['group_id'] ?? 0) === $groupId)
        );
        $canSeeTicket = $claimIsMine || !$isStudent;

        $formattedClaim = $claimInfo ? [
            'id'           => (int) $claimInfo['id'],
            'ticket_code'  => $canSeeTicket ? (string) ($claimInfo['ticket_code'] ?? '') : '',
            'student_name' => $claimInfo['student_name'] ?? null,
            'student_nim'  => $claimInfo['student_nim'] ?? null,
            'group_name'   => $claimInfo['group_name'] ?? null,
            'leader_name'  => $claimInfo['leader_name'] ?? null,
            'semester_name'=> $claimInfo['semester_name'] ?? null,
            'claimed_at'   => $claimInfo['claimed_at'] ?? null,
            'is_mine'      => $claimIsMine,
        ] : null;

        $this->ok([
            'project' => $this->formatProject($project, [
                'is_taken'         => $isTaken,
                'semester_matches' => $semesterMatches,
                'can_claim'        => $canClaim,
                'is_wishlisted'    => $isWishlisted,
                'war_active'       => $warActive,
                'has_user_claim'   => $userClaim !== null,
                'user_ticket_code' => $userClaim ? (string) ($userClaim['ticket_code'] ?? '') : null,
                'images'           => $images,
                'members'          => $formattedMembers,
                'claim_info'       => $formattedClaim,
            ]),
        ], 'Detail proyek dimuat.');
    }

    public function claim(string $id): never
    {
        $user = $this->requireAuth();
        if (($user['role'] ?? '') !== 'mahasiswa') {
            $this->error('Klaim proyek hanya tersedia untuk akun mahasiswa.', 403);
        }

        if (!ctype_digit($id)) {
            $this->error('Proyek tidak valid.', 422);
        }
        $projectId = (int) $id;
        if ($projectId <= 0) {
            $this->error('Proyek tidak valid.', 422);
        }

        $userId = (int) $user['id'];
        $claimRateKey = 'api_claim:' . $userId . '|' . RateLimiter::clientIp();
        $claimLimit = RateLimiter::check($claimRateKey, 15, 60);
        if ($claimLimit['blocked']) {
            SecurityLogger::log('api.claim_rate_limited', ['user_id' => $userId, 'project_id' => $projectId], 'alert');
            $this->error('Terlalu banyak permintaan klaim. Tunggu sebentar lalu coba lagi.', 429, [
                'retry_after' => $claimLimit['retry_after'],
            ]);
        }
        RateLimiter::hit($claimRateKey, 60);
        $group = (new ProjectGroup())->resolveLoginGroup($userId);
        $groupId = (int) ($group['id'] ?? 0);

        $result = (new ProjectClaim())->claim($projectId, $userId, $groupId);
        if (empty($result['success'])) {
            $this->error((string) ($result['message'] ?? 'Klaim proyek gagal.'), 422);
        }

        SecurityLogger::log('api.project_claimed', [
            'user_id'     => $userId,
            'group_id'    => $groupId ?: null,
            'project_id'  => $projectId,
            'claim_id'    => $result['claim_id'] ?? null,
            'ticket_code' => $result['ticket_code'] ?? null,
        ], 'info');

        $this->ok([
            'claim_id'    => !empty($result['claim_id']) ? (int) $result['claim_id'] : null,
            'ticket_code' => $result['ticket_code'] ?? null,
        ], (string) $result['message'], 201);
    }

    public function toggleWishlist(string $id): never
    {
        $user = $this->requireAuth();
        if (($user['role'] ?? '') !== 'mahasiswa') {
            $this->error('Wishlist hanya tersedia untuk akun mahasiswa.', 403);
        }

        if (!ctype_digit($id)) {
            $this->error('Proyek tidak valid.', 422);
        }
        $projectId = (int) $id;
        $userId = (int) $user['id'];

        $wishRateKey = 'api_wishlist:' . $userId . '|' . RateLimiter::clientIp();
        $wishLimit = RateLimiter::check($wishRateKey, 40, 60);
        if ($wishLimit['blocked']) {
            $this->error('Terlalu banyak perubahan wishlist. Coba lagi sebentar lagi.', 429);
        }
        RateLimiter::hit($wishRateKey, 60);

        $project = $this->projectModel()->find($projectId);
        if (!$project || empty($project['is_published'])) {
            $this->error('Proyek tidak ditemukan.', 404);
        }

        $group = (new ProjectGroup())->resolveLoginGroup($userId);
        $groupId = (int) ($group['id'] ?? 0);

        $wishlistModel = new Wishlist();
        $exists = $wishlistModel->isWishlisted($groupId, $projectId, $userId);
        if ($exists) {
            $wishlistModel->remove($groupId, $userId, $projectId);
            $wishlisted = false;
            $message = 'Proyek dihapus dari wishlist.';
        } else {
            if (!$wishlistModel->add($groupId, $userId, $projectId)) {
                $this->error('Wishlist gagal diperbarui.', 422);
            }
            $wishlisted = true;
            $message = 'Proyek ditambahkan ke wishlist.';
        }

        $this->ok([
            'project_id'    => $projectId,
            'is_wishlisted' => $wishlisted,
        ], $message);
    }

    /**
     * GET /api.php/claims/mine
     * Mengembalikan detail lengkap tiket digital & project yang diklaim akun/kelompok ini.
     */
    public function myClaim(): never
    {
        $user = $this->requireAuth();
        if (($user['role'] ?? '') !== 'mahasiswa') {
            $this->ok(['claim' => null, 'project' => null], 'Khusus akun mahasiswa.');
        }

        $userId = (int) $user['id'];
        $studentSemester = $this->semesterModel()->forStudent($userId);
        $studentSemesterId = (int) ($studentSemester['id'] ?? 0);
        $group = (new ProjectGroup())->resolveLoginGroup($userId);
        $groupId = (int) ($group['id'] ?? 0);

        $claimModel = new ProjectClaim();
        $claimRow = $claimModel->findForStudentAndSemester($userId, $groupId, $studentSemesterId);
        if (!$claimRow) {
            $this->ok(['claim' => null, 'project' => null], 'Belum ada klaim project aktif.');
        }

        $ticketCode = (string) ($claimRow['ticket_code'] ?? '');
        $detail = $ticketCode !== '' ? ($claimModel->findByCode($ticketCode) ?: $claimRow) : $claimRow;
        $claimGroupId = !empty($detail['group_id']) ? (int) $detail['group_id'] : $groupId;
        $projectId = (int) ($detail['project_id'] ?? $claimRow['project_id'] ?? 0);

        $membersRaw = $claimGroupId > 0 ? $claimModel->getGroupMembers($claimGroupId) : [];
        $members = array_map(static fn(array $m): array => [
            'id'              => isset($m['user_id']) ? (int) $m['user_id'] : null,
            'name'            => (string) ($m['name'] ?? ''),
            'nim'             => isset($m['nim']) && $m['nim'] !== '' ? (string) $m['nim'] : null,
            'class'           => isset($m['class']) && $m['class'] !== '' ? (string) $m['class'] : null,
            'role_in_project' => (string) ($m['role_in_project'] ?? 'Anggota'),
        ], $membersRaw);

        $formattedProject = null;
        if ($projectId > 0) {
            $projectRow = $this->findPublishedById($projectId, $studentSemesterId)
                ?: $this->projectModel()->find($projectId);
            if ($projectRow) {
                $images = array_map(static fn(array $im): array => [
                    'id'         => (int) $im['id'],
                    'filename'   => (string) $im['filename'],
                    'url'        => ImageUploader::url((string) $im['filename']),
                    'is_cover'   => !empty($im['is_cover']),
                    'sort_order' => (int) ($im['sort_order'] ?? 0),
                ], $this->projectModel()->getImages($projectId));

                $formattedProject = $this->formatProject($projectRow, [
                    'is_taken'   => true,
                    'can_claim'  => false,
                    'images'     => $images,
                    'members'    => $members,
                ]);
            }
        }

        $this->ok([
            'claim' => [
                'id'            => (int) ($detail['id'] ?? $claimRow['id']),
                'project_id'    => $projectId,
                'ticket_code'   => $ticketCode,
                'status'        => (string) ($detail['status'] ?? 'claimed'),
                'claimed_at'    => $detail['claimed_at'] ?? null,
                'project_title' => (string) ($detail['project_title'] ?? $claimRow['project_title'] ?? ''),
                'category_name' => $detail['category_name'] ?? ($formattedProject['category_name'] ?? null),
                'course_name'   => $detail['course_name'] ?? ($formattedProject['course_name'] ?? null),
                'semester_name' => $detail['semester_name'] ?? ($claimRow['semester_name'] ?? null),
                'academic_year' => $detail['academic_year'] ?? ($detail['claimed_academic_year'] ?? null),
                'claimed_term'  => $detail['claimed_term'] ?? null,
                'student_name'  => $detail['student_name'] ?? ($user['name'] ?? null),
                'student_nim'   => $detail['student_nim'] ?? ($user['nim'] ?? null),
                'group_id'      => $claimGroupId > 0 ? $claimGroupId : null,
                'group_name'    => $detail['group_name'] ?? ($group['name'] ?? null),
                'members'       => $members,
            ],
            'project' => $formattedProject,
        ], 'Detail klaim project dimuat.');
    }

    private function findPublishedById(int $id, int $scopeSemesterId): ?array
    {
        $row = $this->projectModel()->find($id);
        if (!$row || empty($row['is_published'])) {
            return null;
        }
        return $this->projectModel()->findBySlug((string) $row['slug'], $scopeSemesterId);
    }

    private function formatProject(array $row, array $extra = []): array
    {
        $thumb = !empty($row['thumbnail']) ? (string) $row['thumbnail'] : null;
        $github = safe_external_url($row['github_url'] ?? null);
        $demo   = safe_external_url($row['demo_url'] ?? null);

        $techRaw = (string) ($row['technologies'] ?? '');
        $techs = array_values(array_filter(array_map('trim', explode(',', $techRaw)), static fn(string $t): bool => $t !== ''));

        return array_merge([
            'id'               => (int) $row['id'],
            'title'            => (string) $row['title'],
            'slug'             => (string) $row['slug'],
            'short_desc'       => $row['short_desc'] !== null ? (string) $row['short_desc'] : null,
            'description'      => (string) ($row['description'] ?? ''),
            'thumbnail'        => $thumb,
            'thumbnail_url'    => $thumb ? ('/uploads/projects/' . rawurlencode($thumb)) : null,
            'category_id'      => !empty($row['category_id']) ? (int) $row['category_id'] : null,
            'category_name'    => $row['category_name'] ?? null,
            'category_icon'    => $row['category_icon'] ?? null,
            'semester_id'      => !empty($row['semester_id']) ? (int) $row['semester_id'] : null,
            'semester_name'    => $row['semester_name'] ?? (!empty($row['is_all_semesters']) ? 'Semua Semester' : null),
            'semester_code'    => $row['semester_code'] ?? null,
            'is_all_semesters' => !empty($row['is_all_semesters']),
            'course_name'      => $row['course_name'] ?? null,
            'academic_year'    => $row['academic_year'] ?? null,
            'technologies'     => $techs,
            'github_url'       => $github,
            'demo_url'         => $demo,
            'is_published'     => !empty($row['is_published']),
            'is_claimable'     => !isset($row['is_claimable']) || (int) $row['is_claimable'] === 1,
            'view_count'       => (int) ($row['view_count'] ?? 0),
            'member_count'     => (int) ($row['member_count'] ?? 0),
        ], $extra);
    }
}
