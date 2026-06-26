<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\LMS\Http\Requests\Assessments\DestroyBulkQuizQuestionItemsRequest;
use Modules\LMS\Http\Requests\Assessments\ReorderQuizQuestionItemsRequest;
use Modules\LMS\Http\Requests\Assessments\StoreBulkQuizQuestionItemsRequest;
use Modules\LMS\Http\Requests\Assessments\StoreQuizQuestionItemRequest;
use Modules\LMS\Http\Requests\Assessments\UpdateQuizQuestionItemRequest;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Services\Assessment\QuizMutationService;

class QuizQuestionItemController extends Controller
{
    public function store(
        StoreQuizQuestionItemRequest $request,
        Quiz $quiz,
        QuizMutationService $quizzes,
    ): RedirectResponse {
        $quizzes->createItem($quiz, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Quiz question item was added.',
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }

    public function bulkStore(
        StoreBulkQuizQuestionItemsRequest $request,
        Quiz $quiz,
        QuizMutationService $quizzes,
    ): RedirectResponse {
        /** @var array{section_id?: string|null, question_ids: list<string>, is_required: bool, skip_existing: bool} $attributes */
        $attributes = $request->validated();
        $result = $quizzes->createItemsFromQuestionBank($quiz, $attributes);
        $message = "{$result['created_count']} question item(s) were added.";

        if ($result['skipped_count'] > 0) {
            $message .= " {$result['skipped_count']} duplicate question item(s) were skipped.";
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $message,
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }

    public function update(
        UpdateQuizQuestionItemRequest $request,
        Quiz $quiz,
        QuizQuestionItem $item,
        QuizMutationService $quizzes,
    ): RedirectResponse {
        $quizzes->updateItem($quiz, $item, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Quiz question item was updated.',
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }

    public function reorder(
        ReorderQuizQuestionItemsRequest $request,
        Quiz $quiz,
        QuizMutationService $quizzes,
    ): RedirectResponse {
        $quizzes->reorderItems($quiz, $request->validated('items'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Quiz question items were reordered.',
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }

    public function bulkDestroy(
        DestroyBulkQuizQuestionItemsRequest $request,
        Quiz $quiz,
        QuizMutationService $quizzes,
    ): RedirectResponse {
        $deletedCount = $quizzes->deleteItems($quiz, $request->validated('item_ids'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "{$deletedCount} quiz question item(s) were deleted.",
        ]);

        return to_route('lms.quizzes.show', $quiz);
    }
}
