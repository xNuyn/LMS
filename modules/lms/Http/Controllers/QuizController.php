<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Assessments\CreateQuizRequest;
use Modules\LMS\Http\Requests\Assessments\EditQuizRequest;
use Modules\LMS\Http\Requests\Assessments\IndexQuizRequest;
use Modules\LMS\Http\Requests\Assessments\PreviewQuizRequest;
use Modules\LMS\Http\Requests\Assessments\ShowQuizRequest;
use Modules\LMS\Http\Requests\Assessments\StoreQuizRequest;
use Modules\LMS\Http\Requests\Assessments\UpdateQuizRequest;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Services\Assessment\QuizMutationService;
use Modules\LMS\Services\Assessment\QuizPageService;

class QuizController extends Controller
{
    public function index(IndexQuizRequest $request, QuizPageService $quizzes): Response
    {
        return Inertia::render('lms/quizzes/index', $quizzes->indexPage(
            actor: $this->user($request->user()),
            filters: $request->filters(),
        ));
    }

    public function create(CreateQuizRequest $request, QuizPageService $quizzes): Response
    {
        return Inertia::render('lms/quizzes/create', $quizzes->createPage(
            actor: $this->user($request->user()),
        ));
    }

    public function store(StoreQuizRequest $request, QuizMutationService $quizzes): RedirectResponse
    {
        $quiz = $quizzes->create($this->user($request->user()), $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Quiz {$quiz->title} was created.",
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }

    public function show(ShowQuizRequest $request, Quiz $quiz, QuizPageService $quizzes): Response
    {
        return Inertia::render('lms/quizzes/show', $quizzes->showPage(
            actor: $this->user($request->user()),
            quiz: $quiz,
            questionPickerFilters: $request->questionPickerFilters($quiz),
        ));
    }

    public function edit(EditQuizRequest $request, Quiz $quiz, QuizPageService $quizzes): Response
    {
        return Inertia::render('lms/quizzes/edit', $quizzes->editPage(
            actor: $this->user($request->user()),
            quiz: $quiz,
        ));
    }

    public function update(
        UpdateQuizRequest $request,
        Quiz $quiz,
        QuizMutationService $quizzes,
    ): RedirectResponse {
        $quiz = $quizzes->update($quiz, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Quiz {$quiz->title} was updated.",
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }

    public function preview(PreviewQuizRequest $request, Quiz $quiz, QuizPageService $quizzes): Response
    {
        return Inertia::render('lms/quizzes/preview', $quizzes->previewPage(
            actor: $this->user($request->user()),
            quiz: $quiz,
        ));
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
