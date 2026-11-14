<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     * Usage: middleware('role:admin') or middleware('role:admin,operator')
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }
            return redirect()->route('login')->with('error', 'Please log in to continue.');
        }

        // If user is admin, allow access everywhere
        if ($user->role === 'admin') {
            return $next($request);
        }

        // Check if user role is in the allowed roles
        if (!in_array($user->role, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden: You do not have permission to access this resource.',
                    'required_roles' => $roles,
                    'your_role' => $user->role,
                ], 403);
            }
            abort(403, 'Forbidden: You do not have permission to access this page.');
        }

        return $next($request);
    }
}
