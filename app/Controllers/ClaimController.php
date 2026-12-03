<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\ProjectClaim;
use App\Models\ProjectGroup;
use App\Models\Semester;
use App\Models\WarSetting;

class ClaimController extends Controller
{
    private ProjectClaim $claimModel;
    private WarSetting $warModel;

    public function __construct()
    {
        $this->claimModel = new ProjectClaim();
        $this->warModel = new WarSetting();
    }

    private function activeGroupId(): int
    {
        $group = (new ProjectGroup())->resolveLoginGroup((int) Auth::id());
        $groupId = (int) ($group['id'] ?? 0);
        Session::set('group_id', $groupId > 0 ? $groupId : null);
        return $groupId;
    }

    public function select(): void
    {
        Auth::requireStudent();

        $studentSemester = (new Semester())->forStudent((int) Auth::id());
        $studentSemesterId = (int) ($studentSemester['id'] ?? 0);
        $groupId = $this->activeGroupId();
        $leaderSemester = $groupId > 0
            ? (new ProjectGroup())->activeLeaderSemester($groupId)
            : null;
        $allSemesterEligible = $groupId > 0
            ? !empty($leaderSemester['semester_id'])
            : $studentSemesterId > 0;

        if ($studentSemesterId <= 0 && !$allSemesterEligible) {
            $message = match ($studentSemester['status'] ?? '') {
                'not_started' => 'Semester awal masuk Anda belum dimulai dan Ketua Kelompok belum memiliki semester aktif.',
                'calendar_not_configured' => 'Kalender akademik belum dikonfigurasi Admin.',
                'cohort_incomplete' => 'Angkatan belum dilengkapi Admin.',
                default => 'Semester Anda atau Ketua Kelompok belum dapat dihitung. Hubungi Admin.',
            };
            Session::flash('error', $message);
            $this->redirect('/');
            return;
        }

        $war = $this->warModel->current();
        $warActive = $this->warModel->isWarActive($war);

        $userClaim = $this->claimModel->findForStudentAndSemester(
            (int) Auth::id(),
            $groupId,
            $studentSemesterId
        );

        if ($userClaim) {
            Session::flash('info', 'Anda atau kelompok Anda sudah memiliki tiket proyek untuk semester ini.');
            $this->redirect('/profile');
            return;
        }

        if (!$warActive) {
            Session::flash('error', 'Periode war belum aktif. Klaim tidak dapat dilakukan.');
            $this->redirect('/');
            return;
        }

        $projects = $this->claimModel->getProjectsForClaiming($studentSemesterId);

        $this->view('claims/select', [
            'title'           => 'Pilih Proyek - Klaim Proyek',
            'user'            => Auth::user(),
            'war'             => $war,
            'projects'        => $projects,
            'studentSemester' => $studentSemester,
            'studentSemesterId' => $studentSemesterId,
            'allSemesterEligible' => $allSemesterEligible,
            'hasClaim'        => $userClaim !== null,
            'warActive'       => $warActive,
            'csrf'            => Session::getCsrfToken(),
        ]);
    }

    public function store(): void
    {
        Auth::requireStudent();

        if (!$this->validateCsrf()) {
            $this->backWithError('Token keamanan tidak valid.');
            return;
        }

        $groupId = $this->activeGroupId();

        $projectId = (int) $this->input('project_id', 0);
        if ($projectId <= 0) {
            Session::flash('error', 'Pilih satu proyek terlebih dahulu.');
            $this->redirect('/claims/select');
            return;
        }

        $result = $this->claimModel->claim($projectId, (int) Auth::id(), $groupId);

        if ($result['success']) {
            Session::flash('success', $result['message']);
            if (!empty($result['claim_id'])) {
                $this->redirect('/claims/' . $result['claim_id']);
                return;
            }
            $this->redirect('/profile');
            return;
        }

        Session::flash('error', $result['message']);
        $this->redirect('/claims/select');
    }

    public function show(string $id): void
    {
        Auth::requireStudent();

        $claim = $this->claimModel->findVisibleToStudent(
            (int) $id,
            (int) Auth::id(),
            $this->activeGroupId()
        );
        if (!$claim) {
            http_response_code(404);
            echo 'Tiket tidak ditemukan.';
            return;
        }

        $this->view('claims/ticket', [
            'title' => 'Tiket ' . $claim['ticket_code'] . ' - TIF Hub',
            'user'  => Auth::user(),
            'claim' => $claim,
            'integrityDocument' => (new \App\Models\IntegrityDocument())->latestPublished(),
        ]);
    }
}
