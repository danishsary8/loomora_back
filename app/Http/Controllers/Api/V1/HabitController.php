<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Day\HabitDayRequest;
use App\Http\Requests\Day\IntentionDateRequest;
use App\Http\Requests\Day\SaveHabitsRequest;
use App\Models\Habit;
use App\Services\HabitService;
use App\Support\LocalDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class HabitController extends Controller
{
    public function __construct(private readonly HabitService $habits) {}

    /** The habits in order, with `done` for the `date` query. */
    public function index(HabitDayRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->habits->forDay($request->user(), $request->localDate()->toDateString())]);
    }

    /** Replaces the list; the answer is for the user's today. */
    public function replace(SaveHabitsRequest $request): JsonResponse
    {
        $user = $request->user();
        $this->habits->replace($user, $request->items());

        return response()->json(['data' => $this->habits->forDay($user, LocalDate::todayFor($user))]);
    }

    public function check(IntentionDateRequest $request, string $habit): Response
    {
        $this->habits->check($this->owned($request, $habit), $request->localDate()->toDateString());

        return response()->noContent();
    }

    public function uncheck(IntentionDateRequest $request, string $habit): Response
    {
        $this->habits->uncheck($this->owned($request, $habit), $request->localDate()->toDateString());

        return response()->noContent();
    }

    private function owned(IntentionDateRequest $request, string $id): Habit
    {
        return $request->user()->habits()->findOrFail(strtolower($id));
    }
}
