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

class HomeController extends Controller
{
    public function index(): void
    {
        Auth::requireStudent();

        $projectModel = new Project();
        $warModel = new WarSetting();
        $claimModel = new ProjectClaim();

        $war = $warModel->current();
        $warActive = $warModel->isWarActive($war);
        $warStatus = $warModel->statusLabel($war);

        $userClaim = null;
        $group = (new ProjectGroup())->resolveLoginGroup((int) Auth::id());
        $groupId = (int) ($group['id'] ?? 0);
        Session::set('group_id', $groupId > 0 ? $groupId : null);
        $studentSemester = (new Semester())->forStudent((int) Auth::id());
        $studentSemesterId = (int) ($studentSemester['id'] ?? 0);
        $leaderSemester = $groupId > 0
            ? (new ProjectGroup())->activeLeaderSemester($groupId)
            : null;
        $allSemesterEligible = $groupId > 0
            ? !empty($leaderSemester['semester_id'])
            : $studentSemesterId > 0;
        $canOpenClaimSelection = $studentSemesterId > 0 || $allSemesterEligible;

        $availableCount = 0;
        $projects = $projectModel->getPublished([], 'newest', 6, 0, $studentSemesterId);
        // This lookup is period/group scoped; it must also run when the
        // current member has no semester but the group's leader does.
        $userClaim = $claimModel->findForStudentAndSemester((int) Auth::id(), $groupId, $studentSemesterId);
        $availableProjects = $claimModel->getAvailableProjects($studentSemesterId);
        foreach ($availableProjects as $availableProject) {
            if (!empty($availableProject['is_all_semesters'])) {
                if ($allSemesterEligible) {
                    $availableCount++;
                }
                continue;
            }
            if ($studentSemesterId > 0 && (int) ($availableProject['semester_id'] ?? 0) === $studentSemesterId) {
                $availableCount++;
            }
        }

        $this->view('student/home', [
            'title'           => 'TIF Hub - Beranda',
            'user'            => Auth::user(),
            'categories'      => $projectModel->getByCategory(),
            'semesters'       => $projectModel->getBySemester(),
            'war'             => $war,
            'warActive'       => $warActive,
            'warStatus'       => $warStatus,
            'userClaim'       => $userClaim,
            'availableCount'  => $availableCount,
            'projects'        => $projects,
            'studentSemester' => $studentSemester,
            'allSemesterEligible' => $allSemesterEligible,
            'canOpenClaimSelection' => $canOpenClaimSelection,
            'csrf'            => Session::getCsrfToken(),
        ]);
    }
}
