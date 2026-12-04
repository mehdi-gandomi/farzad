<?php

namespace App\Services\HumanResources;

use App\Models\Factory;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Policies\LeaveRequestPolicy;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeaveWorkflow
{
    public function __construct(private LeaveRequestPolicy $policy) {}

    public function submit(array $data): LeaveRequest
    {
        [$factory, $actor] = $this->context();
        abort_unless($this->policy->create($actor), 403);
        $data = Validator::make($data, [
            'kind' => ['required', Rule::in(LeaveRequest::KINDS)],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use ($data, $factory, $actor): LeaveRequest {
            $employee = LeaveRequestPolicy::activeEmployeeFor($actor, $factory)->lockForUpdate()->firstOrFail();
            $overlap = LeaveRequest::query()->where('factory_id', $factory->id)->where('employee_id', $employee->id)
                ->whereIn('status', ['pending', 'approved'])
                ->where('starts_on', '<=', $data['ends_on'])->where('ends_on', '>=', $data['starts_on'])
                ->lockForUpdate()->first(['id']);
            if ($overlap) {
                throw ValidationException::withMessages(['starts_on' => __('leave.overlap')]);
            }

            $request = (new LeaveRequest)->forceFill([
                ...$data, 'factory_id' => $factory->id, 'employee_id' => $employee->id,
                'requested_by' => $actor->id, 'status' => 'pending',
            ]);
            $request->save();

            return $request;
        }, attempts: 3);
    }

    public function decide(LeaveRequest $provided, string $status, ?string $reason): void
    {
        [$factory, $actor] = $this->context();
        $data = Validator::make(['status' => $status, 'decision_reason' => $reason === null ? null : trim($reason)], [
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'decision_reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:2000'],
        ])->validate();

        DB::transaction(function () use ($provided, $data, $factory, $actor): void {
            $record = $this->lock($factory, $provided);
            abort_unless($this->policy->decide($actor, $record), 403);
            $record->forceFill([
                'status' => $data['status'], 'decision_reason' => $data['decision_reason'],
                'decided_by' => $actor->id, 'decider_name' => $actor->name, 'decided_at' => now(),
            ])->save();
            Notification::make()->title(__('leave.result_notification'))->sendToDatabase($record->requester);
        }, attempts: 3);
    }

    public function withdraw(LeaveRequest $provided): void
    {
        [$factory, $actor] = $this->context();
        DB::transaction(function () use ($provided, $factory, $actor): void {
            $record = $this->lock($factory, $provided);
            abort_unless($this->policy->withdraw($actor, $record), 403);
            $record->forceFill(['status' => 'withdrawn', 'withdrawn_at' => now()])->save();
        }, attempts: 3);
    }

    private function context(): array
    {
        $actor = Filament::auth()->user();
        $factory = $actor instanceof User ? LeaveRequestPolicy::factoryFor($actor) : null;
        abort_unless($factory !== null && $actor instanceof User, 403);

        return [$factory, $actor];
    }

    private function lock(Factory $factory, LeaveRequest $request): LeaveRequest
    {
        return LeaveRequest::query()->where('factory_id', $factory->id)->lockForUpdate()->findOrFail($request->id);
    }
}
