<?php

namespace App\Console\Commands;

use App\Models\PmSchedule;
use App\Models\User;
use Illuminate\Console\Command;

class GenerateDuePmWorkOrders extends Command
{
    protected $signature = 'cmms:generate-pm-orders';

    protected $description = 'ایجاد دستور کارهای PM برای برنامه‌های سررسیده شده';

    public function handle(): int
    {
        $dueSchedules = PmSchedule::query()
            ->where('is_active', true)
            ->where('next_due_at', '<=', now())
            ->get();

        if ($dueSchedules->isEmpty()) {
            $this->info('هیچ برنامه PM سررسیده‌ای وجود ندارد.');

            return self::SUCCESS;
        }

        $systemUser = User::where('username', 'admin')
            ->orWhereHas('roles', fn ($q) => $q->where('name', 'super_admin'))
            ->first();

        if ($systemUser === null) {
            $this->error('حساب سیستمی برای ثبت دستور کار خودکار پیدا نشد.');

            return self::FAILURE;
        }

        $count = 0;
        foreach ($dueSchedules as $candidate) {
            $generated = $candidate->generateOccurrence($systemUser, onlyWhenDue: true);

            if ($generated) {
                $count++;
                $this->line("دستور کار ایجاد شد: {$candidate->title}");
            }
        }

        $this->info("✅ {$count} دستور کار PM ایجاد شد.");

        return self::SUCCESS;
    }
}
