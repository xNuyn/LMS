<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\LMS\Http\Requests\Options\SearchContentSeriesOptionsRequest;
use Modules\LMS\Services\Assessment\ContentSeriesOptionService;

class ContentSeriesOptionController extends Controller
{
    public function __invoke(
        SearchContentSeriesOptionsRequest $request,
        ContentSeriesOptionService $seriesOptions,
    ): JsonResponse {
        $filters = $request->filters();

        return response()->json([
            'data' => $seriesOptions->search($filters['q'], $filters['limit']),
        ]);
    }
}
