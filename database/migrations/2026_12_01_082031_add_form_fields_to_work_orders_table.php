<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * افزودن فیلدهای فرم FRPM10 به جدول work_orders
     */
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table): void {
            $table->text('work_description')->nullable()->after('notes');         // شرح کار انجام‌شده
            $table->json('team_members')->nullable()->after('work_description');  // اسامی تیم اجرایی
            $table->string('supervisor_name')->nullable()->after('team_members'); // مسئول انجام/سرپرست نت
            $table->string('handover_receiver')->nullable()->after('supervisor_name'); // تحویل‌گیرنده
            $table->string('handover_unit')->nullable()->after('handover_receiver');   // نام واحد
            $table->unsignedInteger('delay_duration_hours')->nullable()->after('delay_reason');
            // pm_level برای این work order (اگر از PM schedule ایجاد شده)
            $table->enum('pm_level', ['PM3', 'PM4', 'PM8'])->nullable()->after('status');

            // تغییر delay_reason برای انطباق با فرم FRPM10
            // (مقادیر قبلی را حفظ می‌کنیم و production_schedule اضافه می‌کنیم)
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table): void {
            $table->dropColumn([
                'work_description',
                'team_members',
                'supervisor_name',
                'handover_receiver',
                'handover_unit',
                'delay_duration_hours',
                'pm_level',
            ]);
        });
    }
};
