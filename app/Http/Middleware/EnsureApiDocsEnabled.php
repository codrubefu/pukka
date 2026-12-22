<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Swagger UI / OpenAPI JSON are only served when API_DOCS_ENABLED=true
 * (on in development, off by default in production).
 */
class EnsureApiDocsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('app.api_docs_enabled'), 404);

        return $next($request);
    }
}
