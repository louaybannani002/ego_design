<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Design;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DesignController extends Controller
{
    /**
     * Save a design: the user's artwork file, the customizer settings
     * (position, scale, rotation, filters...) and a rendered 3D preview.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'artwork' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:6144'],
            'preview' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:6144'],
            'config' => ['required', 'json'],
            'source' => ['nullable', 'in:upload,ai'],
        ]);

        $artworkPath = $request->file('artwork')->store('artwork', 'public');
        $previewPath = $request->hasFile('preview')
            ? $request->file('preview')->store('previews', 'public')
            : null;

        $design = Design::create([
            'artwork_path' => $artworkPath,
            'preview_path' => $previewPath,
            'config' => json_decode($validated['config'], true),
            'source' => $validated['source'] ?? 'upload',
        ]);

        return response()->json([
            'design' => $this->present($design),
        ], 201);
    }

    public function show(string $publicId): JsonResponse
    {
        $design = Design::where('public_id', $publicId)->firstOrFail();

        return response()->json(['design' => $this->present($design)]);
    }

    private function present(Design $design): array
    {
        return [
            'public_id' => $design->public_id,
            'artwork_url' => $design->artworkUrl(),
            'preview_url' => $design->previewUrl(),
            'config' => $design->config,
            'source' => $design->source,
            'status' => $design->status,
        ];
    }
}
