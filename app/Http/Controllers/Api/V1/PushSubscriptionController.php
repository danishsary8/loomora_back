<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\WithActiveAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Push\PushSubscriptionRequest;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Push\WebPushSender;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PushSubscriptionController extends Controller
{
    use WithActiveAccount;

    public function publicKey(Request $request, WebPushSender $sender): JsonResponse
    {
        $this->bearerId($request->user());
        if (! $sender->available()) {
            if ($missing = $sender->missingVariables()) {
                Log::warning('Web Push is off: environment variables are missing.', ['missing' => $missing]);
            }
            abort(503, __('push.unavailable'));
        }

        return response()->json(['data' => ['key' => config('push.public_key')]]);
    }

    public function store(PushSubscriptionRequest $request, WebPushSender $sender): Response
    {
        abort_unless($sender->configured(), 503, __('push.unavailable'));

        try {
            $this->withActiveAccount($request->user(), function (User $user) use ($request) {
                $bearerId = $this->bearerId($user);
                $endpoint = $request->validated('endpoint');
                $subscription = PushSubscription::where('endpoint', $endpoint)->first();
                abort_if($subscription && $subscription->user_id !== $user->id, 409, __('push.endpoint_conflict'));

                if (! $subscription) {
                    $activeDevices = $user->pushSubscriptions()->active()->select('id');
                    $user->pushSubscriptions()->whereNotIn('id', $activeDevices)->delete();
                    abort_if($user->pushSubscriptions()->count() >= PushSubscription::MAX_PER_USER, 409, __('push.device_limit'));
                    $subscription = $user->pushSubscriptions()->make(['endpoint' => $endpoint]);
                }

                $subscription->fill([
                    'personal_access_token_id' => $bearerId,
                    'public_key' => $request->validated('keys.p256dh'),
                    'auth_token' => $request->validated('keys.auth'),
                    'content_encoding' => $request->validated('content_encoding'),
                    'user_agent' => Str::substr($request->userAgent() ?? '', 0, 255) ?: null,
                ])->save();
            });
        } catch (UniqueConstraintViolationException) {
            abort(409, __('push.endpoint_conflict'));
        } catch (QueryException) {
            Log::warning('Push subscription could not be saved.');
            abort(503, __('push.unavailable'));
        }

        return response()->noContent();
    }

    public function destroy(PushSubscriptionRequest $request): Response
    {
        try {
            $this->withActiveAccount($request->user(), function (User $user) use ($request) {
                $this->bearerId($user);
                $user->pushSubscriptions()->where('endpoint', $request->validated('endpoint'))->delete();
            });
        } catch (QueryException) {
            Log::warning('Push subscription could not be removed.');
            abort(503, __('push.unavailable'));
        }

        return response()->noContent();
    }

    private function bearerId(User $user): int
    {
        $id = data_get($user->currentAccessToken(), 'id');
        if (! is_int($id)) {
            throw new AuthenticationException;
        }

        return $id;
    }
}
