<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        // Email changes aren't allowed through this self-service endpoint yet —
        // it doubles as the login identifier, so changing it needs its own
        // verified flow (not built yet). Silently ignored rather than
        // validated/rejected, so existing clients that still send the
        // (unchanged) current email don't break.
        $data = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:255'],
            'last_name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'birthday' => ['nullable', 'date'],
        ]);

        $user->update($data);

        return response()->json($user);
    }
}
