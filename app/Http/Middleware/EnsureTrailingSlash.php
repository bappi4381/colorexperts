<?php

namespace App\Http\Middleware;

use App\Support\PathCanonical;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTrailingSlash
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = $request->getPathInfo();

        if ($path === '/' || str_ends_with($path, '/')) {
            return $next($request);
        }

        if (PathCanonical::isExemptFromTrailingSlash($path)) {
            return $next($request);
        }

        $target = $request->getSchemeAndHttpHost().$path.'/';

        if ($request->getQueryString()) {
            $target .= '?'.$request->getQueryString();
        }

        return new RedirectResponse($target, 301);
    }
}
