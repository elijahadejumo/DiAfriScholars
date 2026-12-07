<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In production, send every other address (www., a second domain, the bare
 * server IP) to the one address in APP_URL, with a permanent redirect. One
 * address keeps sign-ins, ORCID's return address and search engines consistent.
 */
class RedirectToCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (app()->isProduction() && $canonical && $request->getHost() !== $canonical) {
            return redirect()->away(rtrim((string) config('app.url'), '/').$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
