<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GivingFeatureMiddleware
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        if ($permission !== null) {
            $user = $request->user();
            abort_unless($user && $user->hasGivingPermission($permission), 403);
        }

        return $next($request);
    }
}
