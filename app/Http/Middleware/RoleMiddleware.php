<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // admin can access all routes including role:user protected ones
        if ($role === 'user' && $user->isAdmin()) {
            return $next($request);
        }

        if ($user->role !== $role) {
            abort(403);
        }

        return $next($request);
    }
}