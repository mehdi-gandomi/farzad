<?php

namespace App\Services\Cmms;

use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderCloseout;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use STS\FilamentImpersonate\Facades\Impersonation;

class WorkOrderCloseoutService
{
    public function canSubmit(WorkOrder $order, ?User $actor): bool
    {
        if (! $this->inWorkspace($order, $actor)
            || ! in_array($order->status, ['pending', 'in_progress'], true)
            || $order->latestCloseout?->awaitingReview()) {
            return false;
        }

        $section = $order->workRequest->section_id;

        return ($order->assigned_to === $actor->id && $actor->hasWorkspaceRole('technician'))
            || ($actor->hasWorkspacePermission('review_work_request')
                && ($section === null || $actor->hasRole('super_admin')
                    || $actor->hasWorkspaceRole('maintenance_admin', 'maintenance_planner')
                    || $actor->managesMaintenanceSection($section)));
    }

    public function canReview(WorkOrder $order, ?User $actor): bool
    {
        $review = $order->latestCloseout;
        if (! $this->inWorkspace($order, $actor)
            || ! in_array($order->status, ['pending', 'in_progress'], true)
            || ! $review?->awaitingReview()
            || $review->section_id !== $order->workRequest->section_id
            || $review->submitted_by === $actor->id) {
            return false;
        }

        return match ($review->state) {
            WorkOrderCloseout::SUPERVISOR => $actor->managesMaintenanceSection($review->section_id)
                && $actor->hasWorkspacePermission('close_work_request'),
            WorkOrderCloseout::MANAGER => $actor->hasWorkspaceRole('maintenance_admin')
                && $actor->hasWorkspacePermission('close_work_request')
                && ! $review->decisions()->where('reviewer_id', $actor->id)->exists(),
            default => false,
        };
    }

    public function submit(WorkOrder $providedOrder, User $actor, array $data, array $tasks): void
    {
        DB::transaction(function () use ($providedOrder, $actor, $data, $tasks): void {
            $order = $this->lockOrder($providedOrder);
            abort_unless($this->canSubmit($order, $actor), 403);
            $request = $order->workRequest;
            $sectionId = $request->section_id;
            $managerRequired = $request->work_priority === 'critical';
            if ($managerRequired && $sectionId === null) {
                throw ValidationException::withMessages(['work_description' => __('closeout.section_required')]);
            }
            if ($sectionId !== null && ! $request->section()->where('factory_id', $request->factory_id)
                ->whereNotNull('manager_id')->exists()) {
                throw ValidationException::withMessages(['work_description' => __('closeout.supervisor_required')]);
            }

            $start = $order->start_time;
            $end = now();
            if ($request->action_type === 'em') {
                if (blank($data['actual_start'] ?? null) || blank($data['actual_end'] ?? null)) {
                    throw ValidationException::withMessages(['actual_end' => __('closeout.actual_times_required')]);
                }
                $start = Carbon::parse($data['actual_start']);
                $end = Carbon::parse($data['actual_end']);
                if ($end->lessThan($start) || $end->isFuture()) {
                    throw ValidationException::withMessages(['actual_end' => __('interface.invalid_downtime')]);
                }
            }

            $allowedCost = $actor->hasWorkspacePermission('view_maintenance_costs');
            $withoutCosts = fn (array $rows): array => array_values(array_map(
                fn (array $row): array => $allowedCost ? $row : array_diff_key($row, ['cost_amount' => true]), $rows,
            ));
            $report = [
                'attributes' => [
                    'start_time' => $start instanceof Carbon ? $start->toDateTimeString() : $start,
                    'end_time' => $end->toDateTimeString(),
                    'work_description' => $data['work_description'] ?? null,
                    'completed_tasks' => array_values(array_intersect_key($tasks, array_flip($data['completed_tasks'] ?? []))),
                    'delay_reason' => $data['delay_reason'] ?? null,
                    'delay_duration_hours' => $data['delay_duration_hours'] ?? null,
                    'supervisor_name' => $data['supervisor_name'] ?? null,
                    'handover_receiver' => $data['handover_receiver'] ?? null,
                    'handover_unit' => $data['handover_unit'] ?? null,
                ],
                'labors' => $withoutCosts($data['labors'] ?? []),
                'parts' => $withoutCosts($data['parts'] ?? []),
                'attachments' => array_values(array_filter([...(array) ($data['attachments'] ?? []), $data['camera_photo'] ?? null])),
            ];

            if ($sectionId === null) {
                $this->finalize($order, $report);

                return;
            }

            $order->closeouts()->create([
                'section_id' => $sectionId,
                'submitted_by' => $actor->id,
                'submitter_name' => $actor->name,
                'manager_required' => $managerRequired,
                'state' => WorkOrderCloseout::SUPERVISOR,
                'report' => $report,
            ]);
        }, attempts: 3);
    }

    public function decide(WorkOrder $providedOrder, User $actor, int $revisionId, string $step, string $decision, ?string $reason): void
    {
        DB::transaction(function () use ($providedOrder, $actor, $revisionId, $step, $decision, $reason): void {
            $order = $this->lockOrder($providedOrder);
            $review = $order->latestCloseout;
            abort_unless($review?->getKey() === $revisionId && $review->state === $step, 409);
            abort_unless($this->canReview($order, $actor), 403);
            abort_unless(in_array($decision, ['approved', 'returned'], true), 422);
            if ($decision === 'returned' && blank(trim($reason ?? ''))) {
                throw ValidationException::withMessages(['reason' => __('closeout.reason_required')]);
            }

            $review->decisions()->create([
                'step' => $step,
                'decision' => $decision,
                'reviewer_id' => $actor->id,
                'reviewer_name' => $actor->name,
                'reason' => $reason,
                'created_at' => now(),
            ]);
            $state = match (true) {
                $decision === 'returned' => WorkOrderCloseout::RETURNED,
                $step === WorkOrderCloseout::SUPERVISOR && ($review->manager_required || $order->workRequest->work_priority === 'critical') => WorkOrderCloseout::MANAGER,
                default => WorkOrderCloseout::APPROVED,
            };
            $review->update(['state' => $state]);
            if ($state === WorkOrderCloseout::APPROVED) {
                $this->finalize($order, $review->report);
            }
        }, attempts: 3);
    }

    private function finalize(WorkOrder $order, array $report): void
    {
        $order->update(['status' => 'completed', ...$report['attributes']]);
        $order->labors()->createMany($report['labors']);
        $order->parts()->createMany($report['parts']);
        $order->addAttachmentPaths($report['attachments']);
        $order->workRequest->update(['status' => 'completed']);
    }

    private function lockOrder(WorkOrder $order): WorkOrder
    {
        return WorkOrder::whereHas('workRequest', fn ($query) => $query->where('factory_id', Filament::getTenant()?->getKey()))
            ->lockForUpdate()->findOrFail($order->getKey())->load(['workRequest', 'latestCloseout']);
    }

    private function inWorkspace(WorkOrder $order, ?User $actor): bool
    {
        return $actor !== null && $actor->id === Filament::auth()->id() && ! Impersonation::isImpersonating()
            && Filament::getCurrentPanel()?->getId() === 'maintenance'
            && Filament::getTenant() !== null
            && $order->workRequest?->factory_id === Filament::getTenant()->getKey()
            && $actor->canAccessTenant(Filament::getTenant());
    }
}
