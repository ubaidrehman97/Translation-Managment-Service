<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_issue_token_with_valid_credentials(): void
    {
        User::query()->create([
            'name' => 'User',
            'email' => 'user@example.com',
            'password' => Hash::make('secret'),
        ]);

        $this->postJson('/api/auth/token', [
            'email' => 'user@example.com',
            'password' => 'secret',
            'device_name' => 'tests',
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_rejects_invalid_credentials(): void
    {
        User::query()->create([
            'name' => 'User',
            'email' => 'user@example.com',
            'password' => Hash::make('secret'),
        ]);

        $this->postJson('/api/auth/token', [
            'email' => 'user@example.com',
            'password' => 'wrong',
        ])->assertStatus(401);
    }
}
