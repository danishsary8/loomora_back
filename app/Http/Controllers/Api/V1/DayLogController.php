<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Day\IntentionDateRequest;
use App\Http\Requests\Day\SaveDayLogRequest;
use App\Models\DayLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DayLogController extends Controller
{
    private const EMPTY = ['water_glasses' => 0, 'mood' => null, 'energy' => null];

    /** The day's water, mood and energy; an empty log when nothing is saved. */
    public function show(IntentionDateRequest $request): JsonResponse
    {
        $date = $request->localDate()->toDateString();
        $log = $this->find($request->user(), $date);

        return $this->respond($date, $log === null ? self::EMPTY : [
            'water_glasses' => $log->water_glasses,
            'mood' => $log->mood,
            'energy' => $log->energy,
        ]);
    }

    /** Saves the whole log; an empty log removes the day's row. */
    public function update(SaveDayLogRequest $request): JsonResponse
    {
        $date = $request->localDate()->toDateString();
        $values = $request->log();

        if ($values === self::EMPTY) {
            $request->user()->dayLogs()->where('local_date', $date)->delete();
        } else {
            $request->user()->dayLogs()->updateOrCreate(['local_date' => $date], $values);
        }

        return $this->respond($date, $values);
    }

    private function find(User $user, string $date): ?DayLog
    {
        return $user->dayLogs()->where('local_date', $date)->first();
    }

    /**
     * @param  array{water_glasses: int, mood: string|null, energy: int|null}  $values
     */
    private function respond(string $date, array $values): JsonResponse
    {
        return response()->json(['data' => ['date' => $date, ...$values]]);
    }
}
