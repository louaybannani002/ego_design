<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Generates artwork images from text prompts so customers can create
 * designs without uploading a picture. Backed by the OpenAI Images API;
 * swap the implementation here to use another provider.
 */
class AiArtworkService
{
    public function isConfigured(): bool
    {
        return filled(config('services.openai.key'));
    }

    /**
     * Generate an image and store it on the public disk.
     *
     * @return string Public URL of the generated artwork.
     *
     * @throws RequestException|RuntimeException
     */
    public function generate(string $prompt): string
    {
        $response = Http::withToken(config('services.openai.key'))
            ->timeout(120)
            ->post('https://api.openai.com/v1/images/generations', [
                'model' => config('services.openai.image_model', 'gpt-image-1'),
                'prompt' => 'Artwork to be printed on the side panel of a white sneaker: '.$prompt,
                'size' => '1024x1024',
                'n' => 1,
            ])
            ->throw();

        $base64 = $response->json('data.0.b64_json');

        if (! $base64) {
            throw new RuntimeException('Image provider returned no image data.');
        }

        $path = 'artwork/ai-'.Str::random(20).'.png';
        Storage::disk('public')->put($path, base64_decode($base64));

        return Storage::disk('public')->url($path);
    }
}
