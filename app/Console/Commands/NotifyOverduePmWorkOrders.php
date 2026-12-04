<?php

namespace App\Console\Commands;

use App\Models\Factory;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class NotifyOverduePmWorkOrders extends Command
{
    protected $signature = 'cmms:notify-overdue-pm';

    protected $description = 'Notify the responsible team about overdue preventive maintenance';

    public function handle(): int
    {
        $now = CarbonImmutable::now('UTC');
        $count = 0;

        $this->overdue($now)->select('id')->chunkById(100, function ($orders) use (&$count, $now): void {
            foreach ($orders as $candidate) {
                $count += DB::transaction(fn () => $this->notifyOrder($candidate->id, $now), attempts: 3);
            }
        });

        $this->info((string) $count);

        return self::SUCCESS;
    }

    private function overdue(CarbonImmutable $now): Builder
    {
        return WorkOrder::query()
            ->whereIn('status', ['pending', 'in_progress', 'deferred'])
            ->where('planned_start', '<', $now)
            ->whereHas('workRequest', fn (Builder $query) => $query->where('action_type', 'pm'));
    }

    private function notifyOrder(int $orderId, CarbonImmutable $now): int
    {
        $order = $this->overdue($now)->lockForUpdate()->find($orderId);
        if (! $order) {
            return 0;
        }

        $request = $order->workRequest;
        $factory = $request->factory;
        $panel = Filament::getPanel('maintenance');
        if (! $factory || ! $factory->offersPanel($panel) || (! config('factories.enabled') && $factory->slug !== Factory::DEFAULT_SLUG)) {
            return 0;
        }

        $members = User::query()->whereHas('factoryPanelAccesses', fn (Builder $query) => $query
            ->where('factory_id', $factory->id)->where('panel_id', 'maintenance'));
        $managers = (clone $members)->whereHas('factoryPanelAccesses', fn (Builder $query) => $query
            ->where('factory_id', $factory->id)->where('panel_id', 'maintenance')
            ->whereHas('role', fn (Builder $role) => $role->where('guard_name', 'web')->where('name', 'maintenance_admin')));
        $supervisor = $request->section()->where('factory_id', $factory->id)->value('manager_id');
        $immediate = (clone $members)->whereKey(array_values(array_unique(array_filter([$supervisor, $order->assigned_to]))))->get();
        $due = CarbonImmutable::parse($order->planned_start, 'UTC');

        $stages = ['due' => $immediate->isEmpty() ? (clone $managers)->get() : $immediate];
        if ($due->addDay()->lte($now)) {
            // Escalation is additional, but never send two notices to the same manager in a single pass.
            $stages['escalated'] = $managers->whereNotIn('id', $stages['due']->modelKeys())->get();
        }

        $count = 0;
        foreach ($stages as $stage => $recipients) {
            foreach ($recipients as $recipient) {
                $marker = [
                    'work_order_id' => $order->id,
                    'recipient_id' => $recipient->id,
                    'stage' => $stage,
                    'planned_start' => $due->toDateTimeString(),
                ];
                if (DB::table('pm_overdue_notices')->where($marker)->exists()) {
                    continue;
                }

                $notification = Notification::make()
                    ->title(__('pm_overdue.'.$stage))
                    ->body(__('pm_overdue.order', ['id' => $order->id]))
                    ->warning()
                    ->toDatabase();
                $recipient->notifyNow($notification);
                DB::table('pm_overdue_notices')->insert([...$marker, 'notified_at' => $now->toDateTimeString()]);
                $count++;
            }
        }

        return $count;
    }
}
