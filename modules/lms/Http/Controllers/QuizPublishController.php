<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Assessments\PublishQuizRequest;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Services\Assessment\QuizPublishService;

class QuizPublishController extends Controller
{
    public function store(
        PublishQuizRequest $request,
        Quiz $quiz,
        QuizPublishService $publisher,
    ): RedirectResponse {
        $version = $publisher->publish($quiz, $this->user($request->user()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Quiz version v{$version->version_no} was published.",
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
