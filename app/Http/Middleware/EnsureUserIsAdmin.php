<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * « admin » : administrateurs seulement. « admin:staff » : administrateurs et formateurs.
     */
    public function handle(Request $request, Closure $next, ?string $level = null): Response
    {
        $user = $request->user();
        abort_unless($level === 'staff' ? $user?->isStaff() : $user?->isAdmin(), 403);

        return $next($request);
    }
}
