<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireInstitutionalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->hasInstitutionalAccess(), 403);

        return $next($request);
    }
}
