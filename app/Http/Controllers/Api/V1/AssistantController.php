<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistant\AssistantMessageRequest;
use App\Services\Assistant\AssistantService;
use Illuminate\Http\JsonResponse;

class AssistantController extends Controller
{
    /** Ask Loomora. Nothing is stored; suggested actions are saved by the app through the usual endpoints. */
    public function __invoke(AssistantMessageRequest $request, AssistantService $assistant): JsonResponse
    {
        return response()->json(['data' => $assistant->reply($request->user(), $request->validated('messages'))]);
    }
}
