<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

class ReminderSchedulerController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $expected = config('push.scheduler_token');
        $provided = $request->header('X-Scheduler-Token');

        abort_unless(is_string($expected) && strlen($expected) >= 32
            && is_string($provided) && hash_equals($expected, $provided), 401);
        abort_unless(Artisan::call('reminders:push-due') === 0, 503, __('push.unavailable'));

        return response()->noContent();
    }
}
