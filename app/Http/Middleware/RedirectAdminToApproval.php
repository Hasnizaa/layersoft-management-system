<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectAdminToApproval
{
    /**
     * Redirect administrators away from personal user-only pages to the matching approval page.
     */
    public function handle(Request $request, Closure $next, string $targetRoute, string $messageKey = ''): Response
    {
        if ($request->user()?->is_admin) {
            $redirect = redirect()->route($targetRoute);

            if ($messageKey !== '') {
                $redirect->with('status', __($messageKey));
            }

            return $redirect;
        }

        return $next($request);
    }
}
