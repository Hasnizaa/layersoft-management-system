<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if ($role === 'admin' && ! $user->is_admin) {
            abort(403, 'Akses terhad kepada pentadbir sahaja.');
        }

        if ($role === 'user' && $user->is_admin) {
            abort(403);
        }

        return $next($request);
    }
}
