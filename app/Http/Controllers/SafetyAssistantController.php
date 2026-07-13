<?php

namespace App\Http\Controllers;

use App\Services\SafetyAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SafetyAssistantController extends Controller
{
    public function __invoke(Request $request, SafetyAssistant $assistant): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1500'],
            'location' => ['nullable', 'string', 'max:180'],
            'history' => ['nullable', 'array', 'max:8'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:1500'],
        ]);

        try {
            $reply = $assistant->respond(
                $validated['message'],
                $validated['location'] ?? null,
                $validated['history'] ?? [],
            );
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        }

        return response()->json(['reply' => $reply]);
    }
}
