<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Focus\UpdateFocusAlarmRequest;
use App\Models\FocusAlarm;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class FocusAlarmController extends Controller
{
    /** Sets or clears when the running countdown phase ends; late, older updates change nothing. */
    public function update(UpdateFocusAlarmRequest $request): Response
    {
        $data = $request->validated();
        $userId = $request->user()->id;

        DB::transaction(function () use ($data, $userId) {
            // The user row serializes the first insert as well as later updates.
            User::whereKey($userId)->lockForUpdate()->first();
            $alarm = FocusAlarm::find($userId);

            if ($alarm && ! $this->replaces($alarm, $data)) {
                return;
            }

            $remaining = $data['remaining_ms'];
            FocusAlarm::updateOrCreate(['user_id' => $userId], [
                'session_id' => $data['session_id'],
                'revision' => $data['revision'],
                'phase' => $data['phase'] ?? 'focus',
                'ends_at' => $remaining === null ? null : now()->addMilliseconds($remaining),
                'pushed_at' => null,
            ]);
        });

        return response()->noContent();
    }

    /**
     * A new session replaces the alarm when it starts a phase. The same session replaces it only with
     * a newer revision, or the same one that has not been pushed yet.
     *
     * @param  array{session_id: string, revision: int, remaining_ms: int|null}  $data
     */
    private function replaces(FocusAlarm $alarm, array $data): bool
    {
        if ($alarm->session_id !== $data['session_id']) {
            return $data['remaining_ms'] !== null;
        }

        return $data['revision'] > $alarm->revision
            || ($data['revision'] === $alarm->revision && $alarm->pushed_at === null);
    }
}
