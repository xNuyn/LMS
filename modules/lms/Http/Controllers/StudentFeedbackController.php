<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\FeedbackReadRequest;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Services\Student\StudentAssignmentService;

class StudentFeedbackController extends Controller
{
    public function index(StudentAssignmentService $assignments): Response
    {
        return Inertia::render('lms/student/feedback/index', $assignments->feedback($this->user()));
    }

    public function show(AssignmentGrade $grade, StudentAssignmentService $assignments): Response
    {
        return Inertia::render('lms/student/feedback/show', $assignments->feedbackDetail($this->user(), $grade, markRead: true));
    }

    public function read(FeedbackReadRequest $request, AssignmentGrade $grade, StudentAssignmentService $assignments): RedirectResponse
    {
        $assignments->markFeedbackRead($this->user(), $grade);

        return to_route('lms.student.feedback.show', $grade);
    }

    public function readAll(StudentAssignmentService $assignments): RedirectResponse
    {
        $assignments->markAllFeedbackRead($this->user());

        return to_route('lms.student.feedback.index');
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
