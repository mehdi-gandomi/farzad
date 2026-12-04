<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkOrder;
use Filament\Facades\Filament;

class PartRequestPolicy
{
    public function create(User $user, WorkOrder $order): bool
    {
        $request = $order->workRequest;

        return $request?->section_id !== null
            && $user->managesMaintenanceSection($request->section_id)
            && $request->factory_id === Filament::getTenant()?->getKey()
            && (bool) ($request->has_problem || ($request->request_type === 'service'
                && $request->action_type === 'pm'
                && in_array($order->status, ['pending', 'in_progress'], true)))
            && $user->hasWorkspacePermission('create_part_request');
    }
}
