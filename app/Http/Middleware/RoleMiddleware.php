<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            auth()->logout();
            return redirect()->route('login')->withErrors(['email' => 'Your account is deactivated or session expired.']);
        }

        if ($user->role === 'ADMIN' || in_array($user->role, $roles, true)) {
            return $next($request);
        }

        abort(403, 'Unauthorized. Your current role does not grant permission to view this hospital department.');
    }
}