<?php

/*
| Ask Loomora, the AI assistant (docs/B-058-ai-assistant-design.md).
| The key is set only on the server (Render). Without it the endpoint answers 503.
*/

return [
    'api_key' => env('ASSISTANT_API_KEY'),

    // Gemini free tier: about 500 requests a day per project for Flash-Lite (DECISIONS I10).
    'model' => env('ASSISTANT_MODEL') ?: 'gemini-3.5-flash-lite',

    'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models',

    'timeout_seconds' => 20,

    'max_output_tokens' => 400,

    'limits' => [
        'per_user_per_day' => 30,
        'per_user_per_minute' => 6,
        // Stays under the provider's free daily quota for the whole app.
        'app_per_day' => 400,
    ],
];
