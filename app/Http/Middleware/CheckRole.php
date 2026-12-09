<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  int|string  ...$roles  [1 = admin | 2 = cashier]
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        if ($user && in_array((string) $user->role, $roles, true)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if (! $user || ! in_array((int) $user->role, [1, 2], true)) {
            abort(403, 'Your account does not have an assigned POS role.');
        }

        return redirect()->route('dashboard');
    }
}
