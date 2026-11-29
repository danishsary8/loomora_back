<?php

namespace App\Http\Requests\Push;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class PushSubscriptionRequest extends FormRequest
{
    /** @return array<string, list<string|Closure>> */
    public function rules(): array
    {
        $endpoint = ['bail', 'required', 'string', 'max:1024', 'url:https'];

        if ($this->isMethod('DELETE')) {
            return ['endpoint' => $endpoint];
        }

        $endpoint[] = function (string $attribute, string $value, Closure $fail): void {
            $parts = parse_url($value);
            $host = strtolower($parts['host'] ?? '');
            $isPushService = in_array($host, ['fcm.googleapis.com', 'updates.push.services.mozilla.com'], true)
                || str_ends_with($host, '.push.apple.com')
                || str_ends_with($host, '.notify.windows.com');

            if (! $isPushService || ($parts['port'] ?? 443) !== 443
                || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
                $fail(__('validation.push_endpoint'));
            }
        };

        return [
            'endpoint' => $endpoint,
            'keys' => ['required', 'array:p256dh,auth'],
            'keys.p256dh' => ['required', 'string', 'regex:/^B[A-Za-z0-9_-]{86}$/D'],
            'keys.auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
            'content_encoding' => ['required', 'in:aes128gcm,aesgcm'],
        ];
    }
}
