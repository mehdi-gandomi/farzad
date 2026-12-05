<?php

namespace App\Listeners;

use Illuminate\Support\Facades\Log;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

class RefreshImpersonationSession
{
    public function handle(EnterImpersonation|LeaveImpersonation $event): void
    {
        session()->regenerate(true);

        Log::notice($event instanceof EnterImpersonation ? 'User impersonation started' : 'User impersonation ended', [
            'administrator_id' => $event->impersonator->getAuthIdentifier(),
            'user_id' => $event->impersonated?->getAuthIdentifier(),
        ]);
    }
}
