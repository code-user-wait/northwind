<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Writers are admins plus invited authors. Authors may reach the desk, but
 * every query inside must stay scoped to their own articles: this middleware
 * only decides "may enter", never "what may be seen".
 */
class EnsureUserCanAccessAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->canAccessAdmin()) {
            abort(403);
        }

        return $next($request);
    }
}