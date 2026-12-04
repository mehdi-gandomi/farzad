<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * مجوز کار (Permit to Work - PTW)
     * بر اساس نحوه اجرای PM: "آماده کردن قالب تمامی پرمیت‌ها (مجوز های انجام کار)"
     *
     * انواع پرمیت:
     *   hot_work         - کار گرم (جوشکاری، برش)
     *   electrical       - کار برق (قطع برق، ایزولاسیون)
     *   confined_space   - فضای محدود
     *   height_work      - کار در ارتفاع
     *   general          - عمومی
     */
    public function up(): void
    {
        Schema::create('permit_to_work', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->cascadeOnDelete();

            $table->enum('permit_type', [
                'hot_work',
                'electrical',
                'confined_space',
                'height_work',
                'general',
            ]);

            $table->string('permit_number')->nullable()->unique();
            $table->text('work_description');         // شرح کار
            $table->text('hazards_identified')->nullable(); // خطرات شناسایی‌شده
            $table->text('precautions')->nullable();  // اقدامات احتیاطی

            $table->enum('status', ['draft', 'pending_approval', 'approved', 'active', 'closed', 'cancelled'])->default('draft');

            $table->foreignId('issued_by')->constrained('users');      // صادرکننده
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); // تأییدکننده
            $table->dateTime('valid_from')->nullable();
            $table->dateTime('valid_until')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->text('closure_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permit_to_work');
    }
};
