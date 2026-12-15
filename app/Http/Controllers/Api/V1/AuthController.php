<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\RespondsWithToken;
use App\Http\Controllers\Concerns\WithActiveAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use App\Services\EmailVerification;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use RespondsWithToken, WithActiveAccount;

    public function register(RegisterRequest $request, EmailVerification $verification): JsonResponse
    {
        [$user, $response] = DB::transaction(function () use ($request) {
            try {
                $user = User::create($request->validated());
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['email' => [__('validation.unique', ['attribute' => 'email'])]]);
            }

            // A new account never inherits an email-keyed reset row left by an older version.
            $user->deletePasswordResetToken();

            return [$user, $this->tokenResponse($user, 201)];
        });

        // A mail outage must not block signup; the user can resend later.
        try {
            Mail::to($user)->send(new VerifyEmailMail($user, $verification->urlFor($user)));
        } catch (\Throwable) {
            Log::warning('Registration verification email delivery failed.');
        }

        return $response;
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $attemptsKey = self::loginAttemptsKey($request->validated('email'));
        $this->ensureLoginNotLocked($attemptsKey);

        $response = DB::transaction(function () use ($request) {
            $user = User::where('email', $request->validated('email'))->lockForUpdate()->first();

            // Keep password verification and bearer issuance under the same user lock as reset.
            return $this->passwordMatches($user, $request->validated('password')) ? $this->tokenResponse($user, 200) : null;
        });

        if ($response === null) {
            RateLimiter::hit($attemptsKey, self::LOGIN_LOCK_SECONDS);

            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }

        RateLimiter::clear($attemptsKey);

        return $response;
    }

    public function logout(Request $request): Response
    {
        $this->withActiveAccount($request->user(), function (User $user) {
            $bearer = $user->currentAccessToken();
            if (data_get($bearer, 'id') === null) {
                throw new AuthenticationException;
            }

            $bearer->delete();
        });

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** Wrong passwords for one email, from any IP, before that email is locked. */
    private const MAX_FAILED_LOGINS = 5;

    private const LOGIN_LOCK_SECONDS = 15 * 60;

    /** Checked when no usable hash exists, so an unknown email takes as long as a wrong password. */
    private const TIMING_GUARD_HASH = '$2y$12$lL4qXke4.oHQ2cX7VEj6I.8pbR5e4knA10GboGGF08ysMLl7VkXsW';

    /** @phpstan-assert-if-true User $user */
    private function passwordMatches(?User $user, #[\SensitiveParameter] string $password): bool
    {
        $hash = $user?->password;
        $matches = Hash::check($password, $hash ?? self::TIMING_GUARD_HASH);

        return $hash !== null && $matches;
    }

    private static function loginAttemptsKey(string $email): string
    {
        return 'login-failures:'.hash('sha256', $email);
    }

    private function ensureLoginNotLocked(string $key): void
    {
        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILED_LOGINS)) {
            $seconds = RateLimiter::availableIn($key);

            throw new ThrottleRequestsException(__('auth.throttle', ['seconds' => $seconds]), headers: ['Retry-After' => $seconds]);
        }
    }
}
