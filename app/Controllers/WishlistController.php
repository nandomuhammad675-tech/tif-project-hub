<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Project;
use App\Models\ProjectClaim;
use App\Models\ProjectGroup;
use App\Models\Semester;
use App\Models\WarSetting;
use App\Models\Wishlist;

class WishlistController extends Controller
{
    private Wishlist $wishlistModel;

    public function __construct()
    {
        $this->wishlistModel = new Wishlist();
    }

    private function activeGroupId(): int
    {
        $group = (new ProjectGroup())->resolveLoginGroup((int) Auth::id());
        $groupId = (int) ($group['id'] ?? 0);
        Session::set('group_id', $groupId > 0 ? $groupId : null);
        return $groupId;
    }

    public function index(): void
    {
        Auth::requireStudent();

        $groupId = $this->activeGroupId();
        $user = Auth::user();

        $warModel = new WarSetting();
        $claimModel = new ProjectClaim();
        $war = $warModel->current();
        $warActive = $warModel->isWarActive($war);
        $studentSemester = (new Semester())->forStudent((int) Auth::id());
        $semesterId = (int) ($studentSemester['id'] ?? 0);
        $leaderSemester = $groupId > 0
            ? (new ProjectGroup())->activeLeaderSemester($groupId)
            : null;
        $allSemesterEligible = $groupId > 0
            ? !empty($leaderSemester['semester_id'])
            : $semesterId > 0;

        // For "Semua Semester" wishlist status, use the leader's snapshot
        // semester when the student belongs to a group. Specific projects
        // continue to compare against the claimant's own semester in the view
        // and in ProjectClaim::claim().
        $wishlistAllSemesterId = $groupId > 0
            ? (int) ($leaderSemester['semester_id'] ?? 0)
            : $semesterId;
        $wishlists = $this->wishlistModel->getForUser((int) Auth::id(), $groupId, $wishlistAllSemesterId);

        $userClaim = $claimModel->findForStudentAndSemester(
            (int) Auth::id(),
            $groupId,
            $semesterId
        );

        $this->view('wishlists/index', [
            'title'     => 'Wishlist Saya - TIF Hub',
            'user'      => $user,
            'wishlists' => $wishlists,
            'war'       => $war,
            'warActive' => $warActive,
            'userClaim' => $userClaim,
            'studentSemester' => $studentSemester,
            'allSemesterEligible' => $allSemesterEligible,
            'csrf'      => Session::getCsrfToken(),
        ]);
    }

    private function resolveBackUrl(string $fallback): string
    {
        $back = $this->input('_back', '');
        if (is_string($back) && $back !== '') {
            $safe = $this->sanitizeRedirectUrl($back, '');
            if ($safe !== '') {
                return $safe;
            }
        }
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if (is_string($referer) && $referer !== '') {
            $safe = $this->sanitizeRedirectUrl($referer, '');
            if ($safe !== '') {
                return $safe;
            }
        }
        return $fallback;
    }

    public function add(string $projectId): void
    {
        Auth::requireStudent();

        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid.');
        }

        $id = (int) $projectId;
        $project = (new Project())->find($id);
        if (!$project || !(int) $project['is_published']) {
            Session::flash('error', 'Proyek tidak ditemukan atau sudah tidak tersedia.');
            $this->redirect($this->resolveBackUrl('/projects'));
            return;
        }

        if (!$this->wishlistModel->add($this->activeGroupId(), (int) Auth::id(), $id)) {
            Session::flash('error', 'Wishlist tidak dapat diperbarui. Muat ulang halaman dan coba lagi.');
            $this->redirect($this->resolveBackUrl('/projects'));
            return;
        }

        Session::flash('success', 'Proyek berhasil ditambahkan ke wishlist.');
        $this->redirect($this->resolveBackUrl('/projects'));
    }

    public function remove(string $projectId): void
    {
        Auth::requireStudent();

        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid.');
        }

        $this->wishlistModel->remove($this->activeGroupId(), (int) Auth::id(), (int) $projectId);

        Session::flash('success', 'Proyek dihapus dari wishlist.');
        $this->redirect($this->resolveBackUrl('/wishlists'));
    }

    /**
     * Klaim proyek langsung dari wishlist.
     *
     * Wishlist bukan reservasi: validasi ketersediaan, periode war, dan aturan
     * satu proyek per semester tetap dijalankan oleh ProjectClaim::claim()
     * secara transaksional di backend.
     */
    public function claim(string $projectId): void
    {
        Auth::requireStudent();

        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid.');
        }

        $groupId = $this->activeGroupId();

        $id = (int) $projectId;

        if (!$this->wishlistModel->isWishlisted($groupId, $id, (int) Auth::id())) {
            Session::flash('error', 'Proyek ini tidak ada di wishlist kamu.');
            $this->redirect('/wishlists');
            return;
        }

        $result = (new ProjectClaim())->claim($id, (int) Auth::id(), $groupId);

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
        $this->redirect('/wishlists');
    }
}
