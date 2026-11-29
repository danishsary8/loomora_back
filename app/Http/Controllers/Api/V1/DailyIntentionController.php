<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Day\IntentionDateRequest;
use App\Http\Requests\Day\SaveIntentionRequest;
use App\Http\Requests\Day\SaveIntentionsRequest;
use App\Services\DailyIntentionService;
use Illuminate\Http\JsonResponse;

class DailyIntentionController extends Controller
{
    public function __construct(private readonly DailyIntentionService $intentions) {}

    /** The day's intentions, in order. */
    public function index(IntentionDateRequest $request): JsonResponse
    {
        $date = $request->localDate()->toDateString();

        return $this->respondList($date, $this->intentions->forDay($request->user(), $date));
    }

    /** Replaces the day's intentions with `items`. */
    public function replace(SaveIntentionsRequest $request): JsonResponse
    {
        $date = $request->localDate()->toDateString();

        return $this->respondList($date, $this->intentions->replace($request->user(), $date, $request->items()));
    }

    /** Single-intention API kept for clients from before B-060: the first intention of the day. */
    public function show(IntentionDateRequest $request): JsonResponse
    {
        $date = $request->localDate()->toDateString();

        return $this->respond($date, $this->intentions->forDay($request->user(), $date)[0] ?? null);
    }

    /** Single-intention API: the day's list becomes this one text, or empty for null. */
    public function update(SaveIntentionRequest $request): JsonResponse
    {
        $date = $request->localDate()->toDateString();
        $text = $request->text();
        $this->intentions->replace($request->user(), $date, $text === null ? [] : [$text]);

        return $this->respond($date, $text);
    }

    private function respond(string $date, ?string $text): JsonResponse
    {
        return response()->json(['data' => ['date' => $date, 'text' => $text]]);
    }

    /**
     * @param  list<string>  $items
     */
    private function respondList(string $date, array $items): JsonResponse
    {
        return response()->json(['data' => ['date' => $date, 'items' => $items]]);
    }
}
