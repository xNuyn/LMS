<?php

namespace Modules\LMS\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\ShowStudentQuizAttemptRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Services\Student\StudentQuizAttemptService;

class StudentQuizAttemptController extends Controller
{
    public function show(ShowStudentQuizAttemptRequest $request, Classroom $classroom, Quiz $quiz, StudentQuizAttemptService $attempts): Response
    {
        $attempt = $attempts->startOrResumeForClassroomQuiz($this->user(), $classroom, $quiz);

        return Inertia::render('lms/student/quizzes/attempt', $attempts->attemptPayload($this->user(), $attempt));
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
