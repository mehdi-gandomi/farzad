<?php

namespace App\Services\Cmms;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReliabilityCalculatorService
{
    /**
     * محاسبه MTBF (Mean Time Between Failures) به ساعت
     * فرمول: (کل ساعت بازه زمانی - کل زمان توقف) / تعداد خرابی‌های اضطراری
     */
    public function calculateMtbf(int $equipmentId, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        $startDate ??= Carbon::now()->subDays(30);
        $endDate ??= Carbon::now();

        $totalPeriodHours = $startDate->diffInHours($endDate);

        $breakdownOrders = DB::table('work_orders')
            ->join('work_requests', 'work_orders.work_request_id', '=', 'work_requests.id')
            ->where('work_requests.equipment_id', $equipmentId)
            ->where('work_requests.action_type', 'em')
            ->where('work_orders.status', 'completed')
            ->whereNotNull('work_orders.start_time')
            ->whereNotNull('work_orders.end_time')
            ->where('work_orders.start_time', '>=', $startDate)
            ->where('work_orders.start_time', '<', $endDate)
            ->select('work_orders.start_time', 'work_orders.end_time')
            ->get();

        $failureCount = $breakdownOrders->count();

        if ($failureCount === 0) {
            return (float) $totalPeriodHours;
        }

        $totalDowntimeHours = $breakdownOrders->sum(function ($order): float {
            return Carbon::parse($order->start_time)->diffInMinutes(Carbon::parse($order->end_time)) / 60;
        });

        $operatingTime = max(0, $totalPeriodHours - $totalDowntimeHours);

        return round($operatingTime / $failureCount, 2);
    }

    /**
     * محاسبه MTTR (Mean Time To Repair) به ساعت
     * فرمول: کل زمان تعمیر / تعداد تعمیرات انجام‌شده
     */
    public function calculateMttr(int $equipmentId, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        $startDate ??= Carbon::now()->subDays(30);
        $endDate ??= Carbon::now();

        $repairOrders = DB::table('work_orders')
            ->join('work_requests', 'work_orders.work_request_id', '=', 'work_requests.id')
            ->where('work_requests.equipment_id', $equipmentId)
            ->where('work_requests.action_type', 'em')
            ->where('work_orders.status', 'completed')
            ->whereNotNull('work_orders.start_time')
            ->whereNotNull('work_orders.end_time')
            ->where('work_orders.end_time', '>=', $startDate)
            ->where('work_orders.end_time', '<', $endDate)
            ->select('work_orders.start_time', 'work_orders.end_time')
            ->get();

        $repairCount = $repairOrders->count();

        if ($repairCount === 0) {
            return 0.0;
        }

        $totalRepairHours = $repairOrders->sum(function ($order): float {
            return Carbon::parse($order->start_time)->diffInMinutes(Carbon::parse($order->end_time)) / 60;
        });

        return round($totalRepairHours / $repairCount, 2);
    }

    /** Availability over the reporting window, excluding actual emergency downtime. */
    public function calculateAvailability(int $equipmentId, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        $endDate ??= Carbon::now();
        $startDate ??= $endDate->copy()->subDays(30);

        $windowStart = $startDate->getTimestamp();
        $windowEnd = $endDate->getTimestamp();
        if ($windowEnd <= $windowStart) {
            return 100.0;
        }

        $orders = DB::table('work_orders')
            ->join('work_requests', 'work_orders.work_request_id', '=', 'work_requests.id')
            ->where('work_requests.equipment_id', $equipmentId)
            ->where('work_requests.action_type', 'em')
            ->where('work_orders.status', 'completed')
            ->where('work_orders.start_time', '<', $endDate)
            ->where('work_orders.end_time', '>', $startDate)
            ->whereColumn('work_orders.end_time', '>', 'work_orders.start_time')
            ->orderBy('work_orders.start_time')
            ->get(['work_orders.start_time', 'work_orders.end_time']);

        $downtime = 0;
        $coveredUntil = $windowStart;
        foreach ($orders as $order) {
            $start = max($coveredUntil, Carbon::parse($order->start_time)->getTimestamp());
            $end = min($windowEnd, Carbon::parse($order->end_time)->getTimestamp());
            if ($end > $start) {
                $downtime += $end - $start;
                $coveredUntil = $end;
            }
        }

        return round(100 * (1 - $downtime / ($windowEnd - $windowStart)), 2);
    }

    /**
     * استخراج ۱۰ تجهیز پر خرابی (Pareto Analysis)
     * مرتب‌شده بر اساس کل زمان توقف (نزولی)
     */
    public function getParetoTopEquipment(int $limit = 10, ?Carbon $startDate = null, ?Carbon $endDate = null, ?int $factoryId = null): Collection
    {
        $startDate ??= Carbon::now()->subDays(90);
        $endDate ??= Carbon::now();
        $durationInMinutes = DB::getDriverName() === 'sqlite'
            ? "CAST((strftime('%s', work_orders.end_time) - strftime('%s', work_orders.start_time)) / 60 AS INTEGER)"
            : 'TIMESTAMPDIFF(MINUTE, work_orders.start_time, work_orders.end_time)';

        $query = DB::table('work_orders')
            ->join('work_requests', 'work_orders.work_request_id', '=', 'work_requests.id')
            ->join('equipment', 'work_requests.equipment_id', '=', 'equipment.id')
            ->select(
                'equipment.id',
                'equipment.code',
                'equipment.name',
                DB::raw('COUNT(work_orders.id) as total_failures'),
                DB::raw("SUM({$durationInMinutes}) / 60.0 as total_downtime_hours")
            )
            ->where('work_requests.action_type', 'em')
            ->where('work_orders.status', 'completed')
            ->whereNotNull('work_orders.start_time')
            ->whereNotNull('work_orders.end_time')
            ->whereBetween('work_orders.created_at', [$startDate, $endDate]);

        if ($factoryId) {
            $query->where('work_requests.factory_id', $factoryId);
        }

        return $query
            ->groupBy('equipment.id', 'equipment.code', 'equipment.name')
            ->orderByDesc('total_downtime_hours')
            ->limit($limit)
            ->get();
    }

    /**
     * محاسبه میانگین MTBF و MTTR و Availability برای کل کارخانه
     */
    public function getFactoryAverages(int $factoryId, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $startDate ??= Carbon::now()->subDays(30);
        $endDate ??= Carbon::now();

        $equipmentIds = DB::table('equipment')
            ->where('factory_id', $factoryId)
            ->pluck('id');

        if ($equipmentIds->isEmpty()) {
            return ['avg_mtbf' => 0, 'avg_mttr' => 0, 'avg_availability' => 100];
        }

        $mtbfValues = $equipmentIds->map(fn ($id) => $this->calculateMtbf($id, $startDate, $endDate));
        $mttrValues = $equipmentIds->map(fn ($id) => $this->calculateMttr($id, $startDate, $endDate));

        $avgMtbf = round($mtbfValues->average(), 2);
        $avgMttr = round($mttrValues->average(), 2);
        $avgAvailability = round($equipmentIds
            ->map(fn ($id) => $this->calculateAvailability($id, $startDate, $endDate))
            ->average(), 2);

        return [
            'avg_mtbf' => $avgMtbf,
            'avg_mttr' => $avgMttr,
            'avg_availability' => $avgAvailability,
        ];
    }
}
