<?php

namespace App\Services;

use App\Models\AutomationLetter;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\Factory;
use App\Models\LeaveRequest;
use App\Models\PmSchedule;
use App\Models\SparePart;
use App\Models\WorkOrder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AdminOverview
{
    /** @param Collection<int, Factory> $factories */
    public function forFactories(Collection $factories): array
    {
        $groups = [
            'maintenance' => [
                'equipment' => [Equipment::query(), 'equipment.factory_id'],
                'backlog' => [WorkOrder::query()
                    ->join('work_requests', 'work_requests.id', '=', 'work_orders.work_request_id')
                    ->whereIn('work_orders.status', ['pending', 'in_progress', 'deferred']), 'work_requests.factory_id'],
                'due_pm' => [PmSchedule::query()->due(), 'pm_schedules.factory_id'],
                'low_stock' => [SparePart::query()->whereColumn('quantity', '<', 'minimum_quantity'), 'spare_parts.factory_id'],
            ],
            'automation' => [
                'open_letters' => [AutomationLetter::query()->where('status', AutomationLetter::REGISTERED)
                    ->where('confidentiality', 'internal'), 'automation_letters.factory_id'],
            ],
            'hr' => [
                'employees' => [Employee::query()->where('is_active', true), 'employees.factory_id'],
                'leave_pending' => [LeaveRequest::query()->where('status', 'pending'), 'leave_requests.factory_id'],
            ],
        ];

        $totals = [];
        $rows = $factories->mapWithKeys(fn (Factory $factory): array => [$factory->getKey() => ['name' => $factory->name, 'metrics' => []]])->all();

        foreach ($groups as $panelId => $metrics) {
            $panel = Filament::getPanel($panelId);
            $visibleIds = $factories->filter(fn (Factory $factory): bool => $factory->offersPanel($panel))->pluck('id')->all();

            /** @var Builder $query */
            foreach ($metrics as $metric => [$query, $column]) {
                $counts = $visibleIds === [] ? collect() : $query
                    ->whereIn($column, $visibleIds)
                    ->groupBy($column)
                    ->selectRaw($column.' as factory_id, count(*) as total')
                    ->pluck('total', 'factory_id');

                $totals[$metric] = $visibleIds === [] ? null : (int) $counts->sum();
                foreach ($rows as $factoryId => &$row) {
                    $row['metrics'][$metric] = in_array($factoryId, $visibleIds, true) ? (int) $counts->get($factoryId, 0) : null;
                }
                unset($row);
            }
        }

        return ['totals' => $totals, 'rows' => $rows];
    }
}
