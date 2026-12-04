<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Automation\AutomationAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAutomationAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $factory = AutomationAccess::currentFactory();
        $user = $request->user();
        abort_unless($factory !== null && $user instanceof User && AutomationAccess::allows($user, $factory), 403);

        return $next($request);
    }
}
