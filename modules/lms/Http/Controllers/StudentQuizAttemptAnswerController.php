<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\SaveStudentQuizAttemptAnswersRequest;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Services\Student\StudentQuizAttemptService;

class StudentQuizAttemptAnswerController extends Controller
{
    public function update(SaveStudentQuizAttemptAnswersRequest $request, QuizAttempt $attempt, StudentQuizAttemptService $attempts): Response|RedirectResponse
    {
        $validated = $request->validated();

        $attempts->saveDraftAnswers(
            $this->user(),
            $attempt,
            $validated['answers'],
            (int) $validated['save_sequence'],
        );

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back();
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
