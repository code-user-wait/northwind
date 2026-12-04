<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeTrailingSlash
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();
        $decoded = rawurldecode($path);

        // Reject protocol-relative paths before they can become an open redirect.
        if (str_starts_with($decoded, '//') || str_contains($decoded, '\\')) {
            abort(404);
        }

        if ($path !== '/' && str_ends_with($path, '/') && in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            $target = url(rtrim($path, '/'));
            $query = $request->getQueryString();

            return redirect()->to($query ? $target.'?'.$query : $target, 301);
        }

        return $next($request);
    }
}
