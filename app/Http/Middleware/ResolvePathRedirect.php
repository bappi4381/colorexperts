<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use App\Support\PathCanonical;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolvePathRedirect
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $redirect = Redirect::findActiveForPath($request->getPathInfo());

        if ($redirect === null || $redirect->wouldLoop()) {
            return $next($request);
        }

        $currentKey = PathCanonical::normalizeKey($request->getPathInfo());
        $targetKey = $redirect->destinationKey();

        if ($currentKey === $targetKey) {
            return $next($request);
        }

        $target = PathCanonical::absoluteUrl(
            $redirect->to_path,
            $request->getSchemeAndHttpHost(),
        );

        if ($request->getQueryString()) {
            $target .= (str_contains($target, '?') ? '&' : '?').$request->getQueryString();
        }

        return new RedirectResponse($target, $redirect->status ?: 301);
    }
}
