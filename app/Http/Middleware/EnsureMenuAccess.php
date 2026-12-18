<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pemakaian di route: ->middleware('menu:data-market') */
class EnsureMenuAccess
{
    public function handle(Request $request, Closure $next, string $menu): Response
    {
        abort_unless($request->user()?->canAccessMenu($menu), 403, 'Anda tidak memiliki akses ke menu ini.');

        return $next($request);
    }
}