<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Services\Reporting\OrganizationReportingService;

class OrganizationReportController extends Controller
{
    public function index(Request $request, OrganizationReportingService $reports): Response
    {
        return Inertia::render('lms/reports/organization', $reports->page($this->authorizedUser($request), 'overview'));
    }

    public function report(Request $request, string $report, OrganizationReportingService $reports): Response
    {
        abort_unless(in_array($report, ['classes', 'courses', 'learners', 'assignments', 'engagement'], true), 404);

        return Inertia::render('lms/reports/organization', $reports->page($this->authorizedUser($request), $report));
    }

    public function export(Request $request, OrganizationReportingService $reports): RedirectResponse
    {
        $data = $request->validate([
            'report' => ['required', 'in:overview,classes,courses,learners,assignments,engagement'],
        ]);
        $reports->export($this->authorizedUser($request), $data['report']);

        return to_route('lms.reports.organization.index');
    }

    private function authorizedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->can(Permission::LmsReportOrganizationView->value), 403);

        return $user;
    }
}
