<?php

namespace Modules\LMS\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\ShowStudentAssignmentQuizAttemptRequest;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Services\Student\StudentQuizAttemptService;

class StudentAssignmentQuizAttemptController extends Controller
{
    public function show(
        ShowStudentAssignmentQuizAttemptRequest $request,
        ClassroomAssignment $assignment,
        StudentQuizAttemptService $attempts,
    ): Response {
        $attempt = $attempts->startOrResumeForAssignment($this->user(), $assignment);

        return Inertia::render('lms/student/quizzes/attempt', $attempts->attemptPayload($this->user(), $attempt));
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
