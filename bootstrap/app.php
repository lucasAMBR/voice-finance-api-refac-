<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api/index.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $jsonErrorResponse = function (
            string $message,
            int $code,
            mixed $data = null
        ) {
            return response()->json([
                'error' => true,
                'message' => $message,
                'data' => $data,
            ], $code);
        };

        $exceptions->render(function (ValidationException $e, Request $request) use ($jsonErrorResponse) {
            if ($request->expectsJson()) {
                return $jsonErrorResponse(
                    'The data provided is invalid.',
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                    $e->errors()
                );
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($jsonErrorResponse) {
            if ($request->expectsJson()) {
                return $jsonErrorResponse(
                    'Unauthenticated. A valid access token is required.',
                    Response::HTTP_UNAUTHORIZED
                );
            }
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($jsonErrorResponse) {
            if ($request->expectsJson()) {
                return $jsonErrorResponse(
                    $e->getMessage() ?: 'This action is not authorized.',
                    Response::HTTP_FORBIDDEN
                );
            }
        });

        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, Request $request) use ($jsonErrorResponse) {
            if ($request->expectsJson()) {
                return $jsonErrorResponse(
                    'The requested resource was not found.',
                    Response::HTTP_NOT_FOUND
                );
            }
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) use ($jsonErrorResponse) {
            if ($request->expectsJson()) {
                return $jsonErrorResponse(
                    'The specified HTTP method is not allowed for this route.',
                    Response::HTTP_METHOD_NOT_ALLOWED
                );
            }
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($jsonErrorResponse) {
            if ($request->expectsJson()) {
                $message = app()->isProduction()
                    ? 'Ocorreu um erro interno no servidor.'
                    : $e->getMessage();

                $data = app()->isProduction()
                    ? null
                    : [
                        'exception' => get_class($e),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTraceAsString(),
                    ];

                $code = method_exists($e, 'getStatusCode')
                    ? $e->getCode()
                    : Response::HTTP_INTERNAL_SERVER_ERROR;

                if (!is_numeric($code) || $code < 400 || $code > 599) {
                    $code = 500;
                }

                return $jsonErrorResponse($message, $code, $data);
            }
        });
    })->create();
