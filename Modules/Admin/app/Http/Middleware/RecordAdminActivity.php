<?php

namespace Modules\Admin\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Admin\Models\Activity;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs every admin change that succeeded. Admin actions confirm success with a
 * flashed "status" message ("Published Jane Doe."), which becomes the entry.
 * Failed validation flashes errors instead, so nothing is logged for it.
 */
class RecordAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        $status = $request->session()->get('status');

        if ($user && ! $request->isMethodSafe() && is_string($status) && $status !== ''
            && in_array('status', (array) $request->session()->get('_flash.new', []), true)) {
            Activity::record($user, (string) $request->route()?->getName(), $status);
        }

        return $response;
    }
}
