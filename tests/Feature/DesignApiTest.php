<?php

namespace Tests\Feature;

use App\Models\Design;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DesignApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_design_can_be_saved_with_artwork_and_preview(): void
    {
        Storage::fake('public');

        $response = $this->postJson('/api/designs', [
            'artwork' => UploadedFile::fake()->image('itachi.png', 800, 800),
            'preview' => UploadedFile::fake()->image('preview.png', 1200, 800),
            'config' => json_encode(['scale' => 0.6, 'offsetX' => 0, 'grayscale' => true]),
            'source' => 'upload',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['design' => ['public_id', 'artwork_url', 'preview_url', 'config', 'status']]);

        $design = Design::first();
        $this->assertSame('draft', $design->status);
        $this->assertTrue($design->config['grayscale']);
        Storage::disk('public')->assertExists($design->artwork_path);
        Storage::disk('public')->assertExists($design->preview_path);
    }

    public function test_artwork_is_required_and_must_be_an_image(): void
    {
        $this->postJson('/api/designs', ['config' => '{}'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['artwork']);

        $this->postJson('/api/designs', [
            'artwork' => UploadedFile::fake()->create('not-an-image.pdf', 100, 'application/pdf'),
            'config' => '{}',
        ])->assertUnprocessable()->assertJsonValidationErrors(['artwork']);
    }

    public function test_a_design_can_be_fetched_by_public_id(): void
    {
        $design = Design::create(['config' => ['scale' => 0.5]]);

        $this->getJson("/api/designs/{$design->public_id}")
            ->assertOk()
            ->assertJsonPath('design.public_id', $design->public_id);
    }
}
