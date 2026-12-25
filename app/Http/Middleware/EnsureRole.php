<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        abort_if(!$user, 401);
        abort_if(!$user->is_active, 403, 'Your account is inactive. Please contact the library.');
        abort_unless(in_array($user->role, $roles, true), 403);
        return $next($request);
    }
}
