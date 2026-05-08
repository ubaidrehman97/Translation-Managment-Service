<?php

namespace Tests\Feature;

use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_crud_translation_and_search_by_tag(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $create = $this->postJson('/api/translations', [
            'locale' => 'en',
            'key' => 'home.title',
            'content' => 'Home',
            'tags' => ['web', 'desktop'],
        ])
            ->assertCreated()
            ->assertJsonFragment([
                'locale' => 'en',
                'key' => 'home.title',
                'content' => 'Home',
            ]);

        $id = $create->json('data.id');
        $this->assertNotNull($id);

        $this->getJson("/api/translations/{$id}")
            ->assertOk()
            ->assertJsonFragment(['key' => 'home.title']);

        $this->patchJson("/api/translations/{$id}", [
            'content' => 'Homepage',
            'tags' => ['mobile'],
        ])
            ->assertOk()
            ->assertJsonFragment(['content' => 'Homepage']);

        $this->getJson('/api/translations?tag=mobile&search=home')
            ->assertOk()
            ->assertJsonPath('data.0.id', $id);

        $this->deleteJson("/api/translations/{$id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('translations', ['id' => $id]);
    }

    public function test_enforces_unique_locale_key(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Translation::factory()->create([
            'locale' => 'en',
            'key' => 'dup.key',
        ]);

        $this->postJson('/api/translations', [
            'locale' => 'en',
            'key' => 'dup.key',
            'content' => 'Duplicate',
        ])->assertStatus(422);
    }
}
