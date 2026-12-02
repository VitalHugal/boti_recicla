<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hides the Swagger UI and the generated spec unless API_DOCS_ENABLED is on
 * (default: every environment except production).
 */
class EnsureApiDocsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('botirecicla.api_docs_enabled'), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
