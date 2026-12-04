<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_requests', function (Blueprint $table): void {
            $table->id();
            // شناسه‌های اصلی
            $table->foreignId('factory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->foreignId('failure_mode_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reported_section_id')->nullable()->constrained('sections')->nullOnDelete();

            // اطلاعات درخواست (از فرم FRPM10)
            $table->enum('request_type', ['breakdown', 'service', 'improvement'])->default('breakdown');
            $table->enum('priority', ['low', 'medium', 'high', 'emergency'])->default('medium');
            $table->text('description')->nullable();            // شرح درخواست

            // وضعیت
            $table->enum('status', [
                'open', 'assigned', 'in_progress', 'completed', 'cancelled', 'closed_no_issue', 'reviewed',
            ])->default('open');
            $table->foreignId('requested_by')->constrained('users');

            // فیلدهای بررسی توسط مسئول بخش
            $table->boolean('has_problem')->nullable();
            $table->text('close_note')->nullable();             // توضیح بستن بدون مشکل
            $table->text('technical_notes')->nullable();        // شرح کار انجام شده
            $table->string('root_cause')->nullable();           // علت ریشه‌ای
            $table->enum('work_priority', ['normal', 'sensitive', 'critical'])->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_requests');
    }
};
