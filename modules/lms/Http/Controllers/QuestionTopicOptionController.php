<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\LMS\Http\Requests\Options\SearchQuestionTopicOptionsRequest;
use Modules\LMS\Services\Assessment\QuestionTopicOptionService;

class QuestionTopicOptionController extends Controller
{
    public function __invoke(
        SearchQuestionTopicOptionsRequest $request,
        QuestionTopicOptionService $topicOptions,
    ): JsonResponse {
        $filters = $request->filters();

        return response()->json([
            'data' => $topicOptions->search($filters['q'], $filters['limit']),
        ]);
    }
}
