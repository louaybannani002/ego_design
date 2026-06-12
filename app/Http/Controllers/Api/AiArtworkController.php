<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AiArtworkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiArtworkController extends Controller
{
    /**
     * Generate artwork from a text prompt using the configured
     * image-generation provider (see config/services.php).
     */
    public function generate(Request $request, AiArtworkService $service): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'min:3', 'max:600'],
        ]);

        if (! $service->isConfigured()) {
            return response()->json([
                'message' => 'AI artwork generation is not configured yet. Add an OPENAI_API_KEY to enable it, or upload your own image.',
            ], 503);
        }

        $url = $service->generate($validated['prompt']);

        return response()->json(['artwork_url' => $url], 201);
    }
}
