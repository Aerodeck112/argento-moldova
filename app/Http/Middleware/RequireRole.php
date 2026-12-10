<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(u('/contul-meu/'));
        }
        abort_unless($user->is_active && in_array($user->role, $roles, true), 403);

        return $next($request);
    }
}
