<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ماتریس ارزیابی درجه اهمیت تجهیز (Equipment Criticality Assessment)
     * بر اساس فرم FRPM04 - لیست ماشین‌آلات
     *
     * امتیاز هر فاکتور: 1 تا 25
     * مجموع: 4 تا 100
     *
     * رتبه‌بندی:
     *   A (75-100): حیاتی
     *   B (50-75):  مهم
     *   C (25-50):  معمولی
     */
    public function up(): void
    {
        Schema::create('equipment_criticality', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipment_id')->unique()->constrained('equipment')->cascadeOnDelete();

            // 4 فاکتور اصلی - هر کدام 1 تا 25
            $table->unsignedTinyInteger('score_safety')->default(1);       // ایمنی
            $table->unsignedTinyInteger('score_operations')->default(1);   // عملیات (تأثیر بر تولید)
            $table->unsignedTinyInteger('score_quality')->default(1);      // کیفیت تولید/خدمات
            $table->unsignedTinyInteger('score_maintainability')->default(1); // پیچیدگی تعمیرات

            // جمع امتیازات (محاسبه‌شده)
            $table->unsignedTinyInteger('total_score')->default(4);        // 4 تا 100
            $table->enum('criticality_rank', ['A', 'B', 'C'])->default('C'); // A/B/C

            $table->text('notes')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('assessed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_criticality');
    }
};
