<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user() instanceof User) {
            return response()->json([
                'message' => 'شما اجازه دسترسی ندارید.'
            ], 403);
        }

        return $next($request);
    }
}
