<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates machine clients (totem, partner) with a static bearer token.
 *
 * Usage: ->middleware('static.token:totem')
 */
class AuthenticateStaticToken
{
    public function handle(Request $request, Closure $next, string $client): Response
    {
        $expected = config("botirecicla.tokens.{$client}");

        if (! is_string($expected) || $expected === '') {
            Log::critical('Static API token is not configured.', ['client' => $client]);

            return $this->unauthorized();
        }

        $provided = $request->bearerToken();

        if (! is_string($provided) || ! hash_equals($expected, $provided)) {
            return $this->unauthorized();
        }

        return $next($request);
    }

    private function unauthorized(): Response
    {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized',
        ], Response::HTTP_UNAUTHORIZED);
    }
}
