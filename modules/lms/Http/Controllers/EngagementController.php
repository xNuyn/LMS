<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Services\Engagement\EngagementService;

class EngagementController extends Controller
{
    public function index(Request $request, EngagementService $engagement): Response
    {
        $user = $this->user($request);
        abort_unless($user->can(Permission::LmsReportTeacherView->value) || $user->can(Permission::LmsGradeManage->value), 403);

        return Inertia::render('lms/engagement/index', $engagement->page($user));
    }

    public function storeCheckin(Request $request, EngagementService $engagement): RedirectResponse
    {
        $data = $request->validate([
            'classroom_id' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'checkin_type' => ['required', 'string', 'max:50'],
            'questions_json' => ['nullable', 'array'],
            'status' => ['nullable', 'in:draft,open,closed,archived'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after_or_equal:opens_at'],
        ]);
        $engagement->createCheckin($this->user($request), $data);

        return to_route('lms.engagement.index');
    }

    public function respond(Request $request, string $checkin, EngagementService $engagement): RedirectResponse
    {
        $data = $request->validate([
            'answers_json' => ['required', 'array'],
        ]);
        $engagement->respond($this->user($request), $checkin, $data);

        return to_route('lms.engagement.index');
    }

    public function storeReminder(Request $request, EngagementService $engagement): RedirectResponse
    {
        $data = $request->validate([
            'classroom_id' => ['required', 'uuid'],
            'user_id' => ['required', 'uuid'],
            'reminder_type' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['nullable', 'string'],
            'scheduled_at' => ['nullable', 'date'],
        ]);
        $engagement->createReminder($this->user($request), $data);

        return to_route('lms.engagement.index');
    }

    public function storeTemplate(Request $request, EngagementService $engagement): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body_md' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);
        $engagement->createTemplate($this->user($request), $data);

        return to_route('lms.engagement.index');
    }

    public function resolveAlert(Request $request, string $alert, EngagementService $engagement): RedirectResponse
    {
        $engagement->resolveAlert($this->user($request), $alert);

        return to_route('lms.engagement.index');
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
