<?php

namespace App\Http\Middleware;

use App\Models\Factory;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPanelAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $panel = Filament::getCurrentPanel();

        if (! $user || ! $panel) {
            return $next($request);
        }

        abort_unless($user->canAccessPanel($panel), 403);

        if ($panel->hasTenancy() && ($tenantKey = $request->route('tenant')) !== null) {
            try {
                $tenant = $panel->getTenant($tenantKey);
            } catch (ModelNotFoundException) {
                abort(404);
            }

            abort_unless($user->canAccessTenant($tenant), 403);

            if ($tenant instanceof Factory && config('factories.enabled')) {
                $user->rememberFactory($tenant);
            }
        }

        return $next($request);
    }
}
