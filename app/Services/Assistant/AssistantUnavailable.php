<?php

namespace App\Services\Assistant;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** No key is configured, or the AI provider failed, timed out or ran out of quota. */
class AssistantUnavailable extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => __('assistant.unavailable')], 503);
    }
}
