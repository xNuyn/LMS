<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\SubmitStudentQuizAttemptRequest;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Services\Student\StudentQuizAttemptService;

class StudentQuizAttemptSubmissionController extends Controller
{
    public function store(SubmitStudentQuizAttemptRequest $request, QuizAttempt $attempt, StudentQuizAttemptService $attempts): RedirectResponse
    {
        $submitted = $attempts->submitAttempt(
            $this->user(),
            $attempt,
            $request->integer('time_spent_seconds') ?: null,
        );

        return to_route('lms.student.quiz-attempts.result', $submitted);
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
