<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * پرونده دیجیتال تجهیز (Equipment Document Repository)
     * بر اساس فرم FRPM03 - چک لیست مدارک موجود در پرونده دستگاه
     *
     * 18 نوع مدرک استاندارد:
     *   schematic, datasheet, wbs_tree, spare_parts_list,
     *   pm_plan, emergency_repair_log, catalogue,
     *   electrical_docs, mechanical_docs, plc_docs,
     *   pm_checklist_daily_weekly, pm_checklist_monthly, pm_checklist_annual,
     *   operator_cleaning_sop, operator_lubrication_sop, operator_inspection_sop,
     *   maintenance_sop, other
     */
    public function up(): void
    {
        Schema::create('equipment_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();

            $table->enum('document_type', [
                'schematic',               // 1 - نقشه شماتیک و اجزاء
                'datasheet',               // 2 - شناسنامه
                'wbs_tree',                // 3 - درخت تجهیز WBS
                'spare_parts_list',        // 4 - لیست قطعات یدکی
                'pm_plan',                 // 5 - طرح‌ریزی نت برنامه‌ریزی شده
                'emergency_repair_log',    // 6 - برگه ثبت سوابق تعمیرات اضطراری
                'catalogue',               // 7 - کاتالوگ و بروشورها
                'electrical_docs',         // 8 - مدارک فنی برق
                'mechanical_docs',         // 9 - مدارک فنی مکانیک
                'plc_docs',                // 10 - مدارک فنی PLC
                'pm_checklist_daily',      // 11 - چک لیست PM روزانه و هفتگی
                'pm_checklist_monthly',    // 12 - چک لیست PM ماهانه
                'pm_checklist_annual',     // 13 - چک لیست PM سالانه
                'operator_cleaning_sop',   // 14 - دستورالعمل تمیزکاری اپراتوری
                'operator_lubrication_sop',// 15 - دستورالعمل روغنکاری اپراتوری
                'operator_inspection_sop', // 16 - دستورالعمل بازرسی اپراتوری
                'maintenance_sop',         // 17 - دستورالعمل‌های نگهداری و تعمیرات
                'other',                   // 18 - غیره
            ]);

            $table->string('title');                          // عنوان سند
            $table->string('document_code')->nullable();      // کد سند
            $table->string('path')->nullable();               // مسیر فایل آپلود شده
            $table->enum('status', ['available', 'missing'])->default('missing'); // موجود است / موجود نیست
            $table->text('notes')->nullable();                // توضیحات
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['equipment_id', 'document_type']); // هر نوع مدرک یک بار برای هر تجهیز
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_documents');
    }
};
