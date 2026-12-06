<?php

namespace Modules\Connect\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Connect\Services\OrcidSignIn;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Connect dashboard is only for someone who has signed in with ORCID,
 * and only while sign-in is switched on.
 */
class RequireOrcidSession
{
    public function __construct(private OrcidSignIn $orcid) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->orcid->configured() || ! $request->session()->has('connect.orcid')) {
            return redirect()->route('connect.start');
        }

        return $next($request);
    }
}
