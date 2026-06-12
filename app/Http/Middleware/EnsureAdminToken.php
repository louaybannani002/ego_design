<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the lightweight admin API with a shared secret sent in the
 * X-Admin-Token header. Set ADMIN_TOKEN in the environment.
 */
class EnsureAdminToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = config('app.admin_token');

        if (blank($token) || ! hash_equals($token, (string) $request->header('X-Admin-Token'))) {
            abort(401, 'Invalid admin token.');
        }

        return $next($request);
    }
}
