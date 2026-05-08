<?php

namespace Tests\Feature;

use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExportEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_exports_grouped_json_by_locale(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Translation::factory()->create([
            'locale' => 'en',
            'key' => 'a',
            'content' => 'A',
        ]);

        Translation::factory()->create([
            'locale' => 'fr',
            'key' => 'a',
            'content' => 'Un',
        ]);

        $response = $this->get('/api/export');
        $response->assertOk();

        $payload = json_decode($response->streamedContent(), true);
        $this->assertSame('A', $payload['en']['a']);
        $this->assertSame('Un', $payload['fr']['a']);
    }

    public function test_supports_etag_304_when_unchanged(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Translation::factory()->create([
            'locale' => 'en',
            'key' => 'a',
            'content' => 'A',
        ]);

        $first = $this->get('/api/export')->assertOk();
        $etag = $first->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $this->get('/api/export', ['If-None-Match' => $etag])
            ->assertStatus(304);
    }
}
