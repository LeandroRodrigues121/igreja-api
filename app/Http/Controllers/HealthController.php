<?php

namespace App\Http\Controllers;

use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            DB::select('select 1 as health_check');
        } catch (Throwable $exception) {
            return ApiResponse::error(
                message: 'Database connection unavailable.',
                code: 'service_unavailable',
                status: 503,
                errors: [
                    'database' => ['Could not connect to the configured database.'],
                ],
            );
        }

        return ApiResponse::success(
            data: [
                'status' => 'ok',
                'services' => [
                    'app' => 'up',
                    'database' => 'up',
                ],
            ],
            message: 'API is healthy.',
        );
    }
}
