<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StatsSummaryRequest;
use App\Services\TrackerStatsService;
use Illuminate\Http\JsonResponse;

class TrackerStatsController extends Controller
{
    /** Same range rules as the stats summary (at most 92 days). */
    public function __invoke(StatsSummaryRequest $request, TrackerStatsService $stats): JsonResponse
    {
        return response()->json([
            'data' => $stats->forRange($request->user(), $request->validated('from'), $request->validated('to')),
        ]);
    }
}
