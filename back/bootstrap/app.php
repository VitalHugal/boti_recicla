<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\AuthenticateStaticToken;
use App\Http\Middleware\EnsureApiDocsEnabled;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'static.token' => AuthenticateStaticToken::class,
            'api.docs' => EnsureApiDocsEnabled::class,
        ]);

        // Authenticate before route model binding, otherwise anonymous callers
        // can probe which user ids exist (404 vs 401).
        $middleware->prependToPriorityList(SubstituteBindings::class, AuthenticateStaticToken::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontReport(BusinessRuleException::class);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (BusinessRuleException $e) {
            return ApiResponse::error($e->getMessage(), $e->status(), $e->data());
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, errors: $e->errors());
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('Unauthorized', Response::HTTP_UNAUTHORIZED);
        });

        $exceptions->render(function (AccessDeniedHttpException|AuthorizationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('Forbidden', Response::HTTP_FORBIDDEN);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $message = $e->getPrevious() instanceof ModelNotFoundException
                ? 'Recurso não encontrado para o id informado.'
                : 'Rota não encontrada.';

            return ApiResponse::error($message, Response::HTTP_NOT_FOUND);
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') || $e instanceof HttpExceptionInterface || config('app.debug')) {
                return null;
            }

            return ApiResponse::error(
                'Ops, algo inesperado aconteceu. Tente novamente mais tarde.',
                Response::HTTP_INTERNAL_SERVER_ERROR,
            );
        });
    })->create();
