<?php

namespace App\Services\Cmms;

use App\Models\Factory;
use App\Models\Shift;
use App\Models\User;
use App\Models\UserShift;
use Carbon\Carbon;

class ShiftResolver
{
    /**
     * تعیین شیفت فعلی کارخانه بر اساس ساعت جاری
     */
    public function currentShiftFor(Factory $factory): ?Shift
    {
        $now = Carbon::now();
        $shifts = Shift::where('factory_id', $factory->id)->get();

        foreach ($shifts as $shift) {
            $start = Carbon::today()->setTimeFromTimeString($shift->start_time);
            $end = Carbon::today()->setTimeFromTimeString($shift->end_time);

            if ($shift->crosses_midnight) {
                // شیفت شب: از ۲۲:۰۰ تا ۰۶:۰۰ فردا
                if ($now->gte($start) || $now->lt($end)) {
                    return $shift;
                }
            } else {
                if ($now->gte($start) && $now->lt($end)) {
                    return $shift;
                }
            }
        }

        return null;
    }

    /**
     * تعیین شیفت فعال یک کارمند در زمان مشخص
     */
    public function activeShiftForUser(User $user, ?Carbon $at = null): ?UserShift
    {
        $at ??= Carbon::now();

        return UserShift::where('user_id', $user->id)
            ->whereDate('effective_from', '<=', $at->toDateString())
            ->where(function ($q) use ($at): void {
                $q->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $at->toDateString());
            })
            ->latest('effective_from')
            ->first();
    }
}
