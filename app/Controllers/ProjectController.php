<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Helpers\ImageUploader;
use App\Models\Project;
use App\Models\Category;
use App\Models\Semester;
use App\Models\ProjectClaim;
use App\Models\ProjectGroup;
use App\Models\WarSetting;
use App\Models\Wishlist;

class ProjectController extends Controller
{
    private Project $projectModel;
    private Category $categoryModel;
    private Semester $semesterModel;

    public function __construct()
    {
        $this->projectModel = new Project();
        $this->categoryModel = new Category();
        $this->semesterModel = new Semester();
    }

    private function activeGroupId(): int
    {
        $group = (new ProjectGroup())->resolveLoginGroup((int) Auth::id());
        $groupId = (int) ($group['id'] ?? 0);
        Session::set('group_id', $groupId > 0 ? $groupId : null);
        return $groupId;
    }

    /**
     * Helper untuk memvalidasi apakah user adalah pemilik klaim proyek yang sah
     */
    private function validateClaimOwnership(int $projectId): bool
    {
        $studentSemester = $this->semesterModel->forStudent((int) Auth::id());
        $semesterId = (int) ($studentSemester['id'] ?? 0);
        $groupId = $this->activeGroupId();

        return $this->projectModel->hasActiveClaim(
            $projectId,
            (int) Auth::id(),
            $groupId,
            $semesterId
        );
    }

    private function inputString(string $key): string
    {
        $value = $this->input($key, '');
        return is_string($value) ? trim($value) : '';
    }

    private function queryString(string $key, string $default = ''): string
    {
        $value = $this->query($key, $default);
        return is_string($value) ? trim($value) : $default;
    }

    private function isValidUrl(string $url): bool
    {
        return $url === '' || safe_external_url($url) !== null;
    }

    private function checkPostTooLarge(string $redirectTo): void
    {
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            Session::flash('error', 'Total ukuran foto terlalu besar (batas server ' . ini_get('post_max_size') . '). Kurangi jumlah/ukuran foto.');
            $this->redirect($redirectTo);
        }
    }

    private function handleImageUpload(int $projectId): int
    {
        $result = ImageUploader::saveMany('images');
        if ($result['saved']) {
            $this->projectModel->addImages($projectId, $result['saved']);
        }
        if ($result['errors']) {
            Session::flash('error', implode(' ', $result['errors']));
        }
        return count($result['saved']);
    }

    public function index(): void
    {
        Auth::requireStudent();

        $filters = [
            'q'            => $this->queryString('q'),
            'category_id'  => $this->queryString('category_id'),
            'semester_id'  => $this->queryString('semester_id'),
            'course'       => $this->queryString('course'),
            'tech'         => $this->queryString('tech'),
            'availability' => $this->queryString('availability'),
        ];
        $sort = $this->queryString('sort', 'newest');
        $rawPage = $this->query('page', 1);
        $page = max(1, is_scalar($rawPage) ? (int) $rawPage : 1);
        $perPage = 12;
        $offset = ($page - 1) * $perPage;
        $studentSemester = $this->semesterModel->forStudent((int) Auth::id());
        $studentSemesterId = (int) ($studentSemester['id'] ?? 0);

        $projects = $this->projectModel->getPublished($filters, $sort, $perPage, $offset, $studentSemesterId);
        $total = $this->projectModel->countPublished($filters, $studentSemesterId);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $groupId = $this->activeGroupId();
        $leaderSemester = $groupId > 0
            ? (new ProjectGroup())->activeLeaderSemester($groupId)
            : null;
        $allSemesterEligible = $groupId > 0
            ? !empty($leaderSemester['semester_id'])
            : $studentSemesterId > 0;
        $claimModel = new ProjectClaim();
        $userClaim = $claimModel->findForStudentAndSemester((int) Auth::id(), $groupId, $studentSemesterId);
        $userProject = $userClaim
            ? ['title' => $userClaim['project_title'], 'slug' => $userClaim['project_slug']]
            : null;
        $wishlistIds = (new Wishlist())->getProjectIdsForUser($groupId, (int) Auth::id());
        $warModel = new WarSetting();
        $war = $warModel->current();

        $this->view('projects/index', [
            'title'       => 'Katalog Proyek - TIF Hub',
            'user'        => Auth::user(),
            'projects'    => $projects,
            'categories'  => $this->categoryModel->forProjects(),
            'semesters'   => $this->semesterModel->allOrdered(),
            'filters'     => $filters,
            'sort'        => $sort,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'total'       => $total,
            'userProject' => $userProject,
            'wishlistIds' => $wishlistIds,
            'studentSemester' => $studentSemester,
            'studentSemesterId' => $studentSemesterId,
            'allSemesterEligible' => $allSemesterEligible,
            'userClaim'   => $userClaim,
            'hasClaim'    => $userClaim !== null,
            'warActive'   => $warModel->isWarActive($war),
            'csrf'        => Session::getCsrfToken(),
        ]);
    }

    public function show(string $slug): void
    {
        Auth::requireStudent();

        $studentSemester = $this->semesterModel->forStudent((int) Auth::id());
        $studentSemesterId = (int) ($studentSemester['id'] ?? 0);
        $project = $this->projectModel->findBySlug($slug, $studentSemesterId);
        if (!$project) {
            http_response_code(404);
            echo 'Proyek tidak ditemukan.';
            return;
        }

        $this->projectModel->incrementViews((int) $project['id']);
        $groupId = $this->activeGroupId();
        $claimModel = new ProjectClaim();
        $leaderSemester = $groupId > 0
            ? (new ProjectGroup())->activeLeaderSemester($groupId)
            : null;
        $allSemesterEligible = $groupId > 0
            ? !empty($leaderSemester['semester_id'])
            : $studentSemesterId > 0;
        // findByProjectAndSemester is scoped to the active academic period;
        // it does not use the semester argument to determine claim ownership.
        $claimInfo = $claimModel->findByProjectAndSemester(
            (int) $project['id'],
            $studentSemesterId
        );
        $members = $claimInfo && !empty($claimInfo['group_id'])
            ? $claimModel->getGroupMembers((int) $claimInfo['group_id'])
            : [];
        $groupClaim = $claimModel->findForStudentAndSemester(
            (int) Auth::id(),
            $groupId,
            $studentSemesterId
        );
        $isOwnedByCurrentGroup = $groupId > 0 && $claimInfo && (int) $claimInfo['group_id'] === $groupId;

        $wishlistModel = new Wishlist();
        $isWishlisted = $wishlistModel->isWishlisted($groupId, (int) $project['id'], (int) Auth::id());

        // Semua anggota aktif dari kelompok pemilik klaim boleh mengedit pekerjaan;
        // klaim individu hanya dapat diedit oleh mahasiswa yang mengklaim.
        $canEdit = $this->validateClaimOwnership((int) $project['id']);
        $warModel = new WarSetting();
        $war = $warModel->current();
        $warActive = $warModel->isWarActive($war);
        $semesterMatches = !empty($project['is_all_semesters'])
            ? $allSemesterEligible
            : ($studentSemesterId > 0 && (int) ($project['semester_id'] ?? 0) === $studentSemesterId);
        $isClaimable = !isset($project['is_claimable']) || (int) $project['is_claimable'] === 1;

        $this->view('projects/show', [
            'title'        => $project['title'] . ' - TIF Hub',
            'user'         => Auth::user(),
            'project'      => $project,
            'members'      => $members,
            'claimInfo'    => $claimInfo,
            'groupClaim'   => $groupClaim,
            'semesterMatches' => $semesterMatches,
            'allSemesterEligible' => $allSemesterEligible,
            'isClaimable'  => $isClaimable,
            'studentSemester' => $studentSemester,
            'warActive'    => $warActive,
            'images'       => $this->projectModel->getImages((int) $project['id']),
            'isTaken'      => $claimInfo !== null,
            'canEdit'      => $canEdit,
            'isWishlisted' => $isWishlisted,
            'csrf'         => Session::getCsrfToken(),
        ]);
    }

    public function claim(string $id): void
    {
        Auth::requireStudent();

        if (!$this->validateCsrf()) {
            Session::flash('error', 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
            $this->redirect('/projects');
            return;
        }

        $projectId = (int) $id;
        $project = $this->projectModel->find($projectId);
        $back = $project ? '/projects/' . $project['slug'] : '/projects';
        $groupId = $this->activeGroupId();
        // Aturan klaim tetap diputuskan server di ProjectClaim::claim().
        $result = (new ProjectClaim())->claim($projectId, (int) Auth::id(), $groupId);

        if (!empty($result['success'])) {
            Session::flash('success', $result['message']);
            if (!empty($result['claim_id'])) {
                $this->redirect('/claims/' . (int) $result['claim_id']);
                return;
            }
            $this->redirect('/profile');
            return;
        }

        Session::flash('error', $result['message'] ?? 'Klaim proyek gagal. Silakan coba lagi.');
        $this->redirect($back);
    }

    public function edit(string $id): void
    {
        Auth::requireStudent();
        $project = $this->projectModel->find((int)$id);
        if (!$project) {
            $this->redirect('/projects');
            return;
        }

        if (!$this->validateClaimOwnership((int)$id)) {
            Session::flash('error', 'Akses ditolak. Anda tidak memiliki klaim aktif atas proyek ini.');
            $this->redirect('/projects/' . $project['slug']);
            return;
        }

        $this->view('projects/edit', [
            'title'   => 'Edit Proyek - TIF Hub',
            'user'    => Auth::user(),
            'project' => $project,
            'images'  => $this->projectModel->getImages((int) $id),
            'limits'  => ImageUploader::limits(),
            'csrf'    => Session::getCsrfToken(),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireStudent();
        $this->checkPostTooLarge('/projects/' . (int) $id . '/edit');
        if (!$this->validateCsrf()) {
            $this->backWithError('Token tidak valid.');
            return;
        }

        $project = $this->projectModel->find((int)$id);
        if (!$project || !$this->validateClaimOwnership((int)$id)) {
            Session::flash('error', 'Akses ditolak.');
            $this->redirect('/projects');
            return;
        }

        $data = [
            'title'        => $this->inputString('title'),
            'short_desc'   => $this->inputString('short_desc'),
            'description'  => $this->inputString('description'),
            'technologies' => $this->inputString('technologies'),
            'github_url'   => $this->inputString('github_url'),
            'demo_url'     => $this->inputString('demo_url'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ];

        if ($data['title'] === '' || $data['description'] === '') {
            Session::flash('error', 'Judul dan deskripsi wajib diisi.');
            $this->redirect('/projects/' . (int) $id . '/edit');
            return;
        }

        if (mb_strlen($data['title']) > 200
            || mb_strlen($data['short_desc']) > 300
            || mb_strlen($data['description']) > 20000
            || mb_strlen($data['technologies']) > 500
            || mb_strlen($data['github_url']) > 500
            || mb_strlen($data['demo_url']) > 500) {
            Session::flash('error', 'Judul, ringkasan, teknologi, atau tautan terlalu panjang.');
            $this->redirect('/projects/' . (int) $id . '/edit');
            return;
        }

        if (!$this->isValidUrl($data['github_url']) || !$this->isValidUrl($data['demo_url'])) {
            Session::flash('error', 'Tautan GitHub dan demo harus menggunakan http:// atau https://.');
            $this->redirect('/projects/' . (int) $id . '/edit');
            return;
        }

        $this->projectModel->updateStudentFields((int)$id, $data);

        $this->projectModel->deleteImages((int)$id, (array) ($this->input('delete_images', []) ?: []));
        $this->projectModel->reorderImages((int)$id, (array) ($this->input('image_order', []) ?: []));
        $uploaded = $this->handleImageUpload((int)$id);
        $coverId = (int) $this->input('cover_image', 0);
        if ($coverId > 0) {
            $this->projectModel->setCover((int)$id, $coverId);
        }

        if (!Session::has('_flash_error')) {
            Session::flash('success', 'Proyek berhasil diperbarui.' . ($uploaded ? " dengan {$uploaded} foto baru." : ''));
        }
        $this->redirect('/projects/' . $project['slug']);
    }
}
