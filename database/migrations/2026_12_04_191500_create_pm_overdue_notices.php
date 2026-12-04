<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_overdue_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('stage', 20);
            $table->dateTime('planned_start');
            $table->dateTime('notified_at');
            $table->unique(['work_order_id', 'recipient_id', 'stage', 'planned_start'], 'pm_overdue_notice_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pm_overdue_notices');
    }
};
