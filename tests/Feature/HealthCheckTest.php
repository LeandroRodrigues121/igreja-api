<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_returns_ok_when_database_is_available(): void
    {
        $response = $this->getJson('/health');

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'API is healthy.',
                'data' => [
                    'status' => 'ok',
                    'services' => [
                        'app' => 'up',
                        'database' => 'up',
                    ],
                ],
            ]);
    }

    public function test_health_returns_service_unavailable_when_database_fails(): void
    {
        DB::shouldReceive('connection->getPdo')
            ->once()
            ->andThrow(new RuntimeException('Connection failed.'));

        $response = $this->getJson('/health');

        $response
            ->assertStatus(503)
            ->assertJson([
                'success' => false,
                'message' => 'Database connection unavailable.',
                'code' => 'service_unavailable',
            ])
            ->assertJsonStructure([
                'errors' => ['database'],
            ]);
    }
}
