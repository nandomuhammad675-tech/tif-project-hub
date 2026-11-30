<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Project;
use App\Models\ProjectClaim;
use App\Models\WarSetting;
use App\Models\Wishlist;

class WishlistController extends Controller
{
    private Wishlist $wishlistModel;

    public function __construct()
    {
        $this->wishlistModel = new Wishlist();
    }

    public function index(): void
    {
        Auth::requireStudent();

        $user = Auth::user();
        $groupId = (int) Auth::groupId();

        $warModel = new WarSetting();
        $claimModel = new ProjectClaim();
        $war = $warModel->current();
        $warActive = $warModel->isWarActive($war);
        $semesterId = (int) ($war['active_semester_id'] ?? 0);

        $wishlists = $this->wishlistModel->getByGroup($groupId, $semesterId);

        $userClaim = null;
        if ($semesterId > 0) {
            $userClaim = $claimModel->findByGroupAndSemester($groupId, $semesterId);
        }

        $this->view('wishlists/index', [
            'title'     => 'Wishlist Saya - TIF Hub',
            'user'      => $user,
            'wishlists' => $wishlists,
            'war'       => $war,
            'warActive' => $warActive,
            'userClaim' => $userClaim,
            'csrf'      => Session::getCsrfToken(),
        ]);
    }

    private function resolveBackUrl(string $fallback): string
    {
        $back = $this->input('_back', '');
        if (is_string($back) && $back !== '' && str_starts_with($back, '/') && !str_starts_with($back, '//')) {
            return $back;
        }
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if (is_string($referer) && $referer !== '') {
            return $referer;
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

        if (!$this->wishlistModel->add((int) Auth::groupId(), (int) Auth::id(), $id)) {
            Session::flash('error', 'Wishlist kelompok tidak dapat diperbarui. Muat ulang halaman dan coba lagi.');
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

        $this->wishlistModel->remove((int) Auth::groupId(), (int) $projectId);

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

        $groupId = (int) Auth::groupId();
        $id = (int) $projectId;

        if (!$this->wishlistModel->isWishlisted($groupId, $id)) {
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
