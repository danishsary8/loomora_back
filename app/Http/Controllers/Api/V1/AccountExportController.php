<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\WithActiveAccount;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountExportController extends Controller
{
    use WithActiveAccount;

    /** Download my data: one consistent read of everything the account holds. */
    public function __invoke(Request $request, AccountExportService $export): JsonResponse
    {
        $data = $this->withActiveAccount($request->user(), fn (User $user) => $export->export($user, $request));

        return response()->json(['data' => $data])->header('Cache-Control', 'no-store');
    }
}
