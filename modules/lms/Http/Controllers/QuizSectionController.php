<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\LMS\Http\Requests\Assessments\ReorderQuizSectionsRequest;
use Modules\LMS\Http\Requests\Assessments\StoreQuizSectionRequest;
use Modules\LMS\Http\Requests\Assessments\UpdateQuizSectionRequest;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizSection;
use Modules\LMS\Services\Assessment\QuizMutationService;

class QuizSectionController extends Controller
{
    public function store(
        StoreQuizSectionRequest $request,
        Quiz $quiz,
        QuizMutationService $quizzes,
    ): RedirectResponse {
        $section = $quizzes->createSection($quiz, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Quiz section {$section->title} was created.",
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }

    public function reorder(
        ReorderQuizSectionsRequest $request,
        Quiz $quiz,
        QuizMutationService $quizzes,
    ): RedirectResponse {
        $quizzes->reorderSections($quiz, $request->validated('sections'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Quiz sections were reordered.',
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }

    public function update(
        UpdateQuizSectionRequest $request,
        Quiz $quiz,
        QuizSection $section,
        QuizMutationService $quizzes,
    ): RedirectResponse {
        $section = $quizzes->updateSection($quiz, $section, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Quiz section {$section->title} was updated.",
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }
}
