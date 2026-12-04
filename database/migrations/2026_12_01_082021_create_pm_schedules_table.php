<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->foreignId('equipment_family_id')->constrained()->cascadeOnDelete();

            $table->string('title');

            // سطح PM: PM3 (هفتگی)، PM4 (ماهانه)، PM8 (سالانه)

            $table->enum('frequency_type', ['daily', 'weekly', 'monthly', 'hours_based']);
            $table->unsignedInteger('frequency_value'); // هر N روز/هفته/ماه

            // ارتباط با درجه اهمیت: تجهیزات A باید PM سختگیرانه‌تر داشته باشند
            // این فیلد کمک می‌کند PM بر اساس criticality خودکار تعیین شود

            $table->dateTime('last_generated_at')->nullable();
            $table->dateTime('next_due_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pm_schedules');
    }
};
