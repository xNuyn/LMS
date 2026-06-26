<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\StudentSubmissionRequest;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Services\Student\StudentAssignmentService;

class StudentAssignmentController extends Controller
{
    public function index(StudentAssignmentService $assignments): Response
    {
        return Inertia::render('lms/student/assignments/index', $assignments->assignments($this->user()));
    }

    public function show(ClassroomAssignment $assignment, StudentAssignmentService $assignments): Response
    {
        return Inertia::render('lms/student/assignments/show', $assignments->assignment($this->user(), $assignment));
    }

    public function draft(StudentSubmissionRequest $request, ClassroomAssignment $assignment, StudentAssignmentService $assignments): RedirectResponse
    {
        $assignments->saveDraft($this->user(), $assignment, $request->validated());

        return to_route('lms.student.assignments.show', $assignment);
    }

    public function submit(StudentSubmissionRequest $request, ClassroomAssignment $assignment, StudentAssignmentService $assignments): RedirectResponse
    {
        $assignments->submit($this->user(), $assignment, $request->validated());

        return to_route('lms.student.assignments.show', $assignment);
    }

    public function resubmit(StudentSubmissionRequest $request, ClassroomAssignment $assignment, StudentAssignmentService $assignments): RedirectResponse
    {
        $assignments->resubmit($this->user(), $assignment, $request->validated());

        return to_route('lms.student.assignments.show', $assignment);
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
