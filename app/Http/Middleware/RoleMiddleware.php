<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role middleware - usage:  Route::middleware('role:admin,hospital')
 *
 * Allows the request if the authenticated user's role is in the comma list
 * passed in. Sends a 403 otherwise.
 *
 * Uses the team's role values defined in app/Models/User.php:
 *   - User::ROLE_DONOR     = 'donor'
 *   - User::ROLE_REQUESTER = 'requester'
 *   - User::ROLE_HOSPITAL  = 'hospital'
 *   - User::ROLE_ADMIN     = 'admin'
 *
 * Register the alias in bootstrap/app.php:
 *
 *   ->withMiddleware(function (Middleware $middleware) {
 *       $middleware->alias([
 *           'role' => \App\Http\Middleware\RoleMiddleware::class,
 *       ]);
 *   })
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'You are not authorised to access this section.');
        }

        return $next($request);
    }
}
