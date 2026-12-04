<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * آیتم‌های چک لیست PM (PM Checklist Items)
     * بر اساس فرم FRPM14 - چک لیست بازرسی
     *
     * سطوح PM:
     *   PM3  - بازرسی کوتاه‌مدت (روزانه/هفتگی)
     *   PM4  - بازرسی میان‌مدت (ماهانه)
     *   PM8  - بازرسی بلندمدت (فصلی/سالانه)
     *
     * گروه‌های بازرسی:
     *   lubrication    - سیستم روغنکاری
     *   cooling        - سیستم خنک‌کاری
     *   mechanical     - وضعیت مکانیکی
     *   electrical     - وضعیت الکتریکی
     *   cleaning       - تمیزکاری
     *   safety         - ایمنی
     *   calibration    - کالیبراسیون
     */
    public function up(): void
    {
        Schema::create('pm_checklist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipment_family_id')->constrained()->cascadeOnDelete();

            $table->enum('pm_level', ['PM3', 'PM4', 'PM8']); // سطح PM
            $table->enum('inspection_group', [
                'lubrication',   // روغنکاری
                'cooling',       // خنک‌کاری
                'mechanical',    // مکانیکی
                'electrical',    // الکتریکی
                'cleaning',      // تمیزکاری
                'safety',        // ایمنی
                'calibration',   // کالیبراسیون
                'other',
            ]);

            $table->string('item_title');               // عنوان آیتم بازرسی (فارسی)
            $table->text('description')->nullable();    // توضیحات و معیار قبولی
            $table->string('standard_value')->nullable(); // مقدار استاندارد
            $table->string('unit')->nullable();         // واحد اندازه‌گیری
            $table->boolean('requires_measurement')->default(false); // نیاز به اندازه‌گیری دارد؟
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // جدول نتایج اجرای چک لیست (هنگامی که PM اجرا می‌شود)
        Schema::create('pm_execution_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pm_checklist_item_id')->constrained('pm_checklist_items')->cascadeOnDelete();

            $table->enum('result', ['ok', 'nok', 'na'])->default('na'); // قبول/رد/غیر قابل اجرا
            $table->string('measured_value')->nullable();  // مقدار اندازه‌گیری شده
            $table->text('notes')->nullable();             // توضیحات
            $table->enum('fault_priority', ['normal', 'sensitive', 'critical'])->nullable(); // اولویت عیب (معمولی/حساس/فوق حساس)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pm_execution_results');
        Schema::dropIfExists('pm_checklist_items');
    }
};
