<?php

namespace Modules\LMS\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\ShowStudentQuizResultRequest;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Services\Student\StudentQuizResultService;

class StudentQuizResultController extends Controller
{
    public function show(ShowStudentQuizResultRequest $request, QuizAttempt $attempt, StudentQuizResultService $results): Response
    {
        return Inertia::render('lms/student/quizzes/result', $results->result($this->user(), $attempt));
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
