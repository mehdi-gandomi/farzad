<?php

namespace App\Http\Middleware;

use App\Filament\HumanResources\Resources\Leave\LeaveRequestResource;
use App\Models\User;
use App\Policies\LeaveRequestPolicy;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHumanResourcesAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();
        if ($user?->hasWorkspacePermission('manage_hr')) {
            return $next($request);
        }

        $factory = $user instanceof User ? LeaveRequestPolicy::factoryFor($user) : null;
        abort_unless($factory !== null && LeaveRequestPolicy::activeEmployeeFor($user, $factory)->exists(), 403);

        // Linked employees can reach their own leave request page, not HR's other resources.
        // On Livewire POSTs this persistent middleware sees the authenticated snapshot's original route.
        if ($request->routeIs('filament.hr.pages.dashboard')) {
            return redirect()->to(LeaveRequestResource::getUrl('index', panel: 'hr', tenant: $factory));
        }

        abort_unless($request->routeIs('filament.hr.resources.leave-requests.index', 'filament.hr.pages.shared-forms'), 403);

        return $next($request);
    }
}
