<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (!$user || !$user->roles()->whereIn('name', $roles)->exists()) {
            return response()->json([
                'message' => 'شما اجازه دسترسی ندارید.',
            ], 403);
        }

        return $next($request);
    }
}
