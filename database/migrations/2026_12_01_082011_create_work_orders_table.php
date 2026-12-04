<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('deferred_to_shift_id')->nullable()->constrained('shifts')->nullOnDelete();

            // وضعیت
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled', 'deferred'])->default('pending');

            // زمان‌بندی
            $table->dateTime('planned_start')->nullable();
            $table->dateTime('start_time')->nullable();         // شروع کار: تاریخ و ساعت
            $table->dateTime('end_time')->nullable();           // پایان کار: تاریخ و ساعت

            // گزارش اجرا (از فرم FRPM10)

            // تأخیر
            $table->enum('delay_reason', [
                'lack_of_parts',
                'production_schedule',
                'manpower_shortage',
                'contractor_wait',
                'other',
            ])->nullable();

            // سایر
            $table->text('notes')->nullable();
            $table->boolean('repair_requires_manpower')->default(false);
            $table->unsignedInteger('estimated_repair_hours')->nullable(); // ذخیره، نمایش نمی‌شود فعلاً

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
