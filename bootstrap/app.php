<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: null,
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(static fn (Request $request, Throwable $exception): bool => true);

        $exceptions->render(function (ValidationException $exception, Request $request) {
            return ApiResponse::error(
                message: 'The given data was invalid.',
                code: 'validation_error',
                status: 422,
                errors: $exception->errors(),
            );
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            return ApiResponse::error(
                message: 'Unauthenticated.',
                code: 'unauthenticated',
                status: 401,
            );
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            return ApiResponse::error(
                message: $exception->getMessage() === 'This action is unauthorized.'
                    ? 'Forbidden.'
                    : $exception->getMessage(),
                code: 'forbidden',
                status: 403,
            );
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            return ApiResponse::error(
                message: 'Resource not found.',
                code: 'not_found',
                status: 404,
            );
        });

        $exceptions->render(function (Throwable $exception, Request $request) {
            return ApiResponse::error(
                message: 'Server error.',
                code: 'server_error',
                status: 500,
            );
        });
    })->create();
