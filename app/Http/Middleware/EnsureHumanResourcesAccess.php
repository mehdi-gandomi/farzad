<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHumanResourcesAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Filament::auth()->user()?->hasWorkspacePermission('manage_hr'), 403);

        return $next($request);
    }
}
