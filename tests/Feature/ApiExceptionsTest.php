<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiExceptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_errors_follow_the_json_envelope(): void
    {
        $response = $this->postJson('/api/auth/login', []);

        $response
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'The given data was invalid.',
                'code' => 'validation_error',
            ])
            ->assertJsonStructure([
                'errors' => ['email', 'password'],
            ]);
    }

    public function test_missing_routes_follow_the_json_envelope(): void
    {
        $response = $this->getJson('/api/rota-inexistente');

        $response
            ->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Resource not found.',
                'code' => 'not_found',
            ]);
    }
}
