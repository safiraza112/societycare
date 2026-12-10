<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** New residents must be approved by management before they can file complaints. */
class EnsureResidentApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isResident() && ! $user->is_approved) {
            if ($request->expectsJson()) {
                abort(403, __('app.flash.awaiting_approval'));
            }

            return redirect()->route('resident.dashboard')->with('warning', __('app.flash.awaiting_approval'));
        }

        return $next($request);
    }
}
