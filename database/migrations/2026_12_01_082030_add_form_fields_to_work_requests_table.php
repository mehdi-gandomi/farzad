<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * افزودن فیلدهای فرم FRPM10 به جدول work_requests
     */
    public function up(): void
    {
        Schema::table('work_requests', function (Blueprint $table): void {
            $table->string('request_number')->nullable()->unique()->after('id');
            $table->string('equipment_location')->nullable()->after('reported_section_id');
            $table->enum('action_type', ['em', 'pm'])->default('em')->after('request_type');
            $table->enum('work_type', ['electrical', 'mechanical', 'facilities', 'other'])->nullable()->after('action_type');
            $table->enum('work_location', ['internal', 'external'])->default('internal')->after('work_type');
            $table->string('contractor_name')->nullable()->after('work_location');
            $table->text('fault_description')->nullable()->after('description'); // شرح عیب + علت رخداد
            $table->string('requester_unit_manager')->nullable()->after('requested_by');
        });
    }

    public function down(): void
    {
        Schema::table('work_requests', function (Blueprint $table): void {
            $table->dropColumn([
                'request_number',
                'equipment_location',
                'action_type',
                'work_type',
                'work_location',
                'contractor_name',
                'fault_description',
                'requester_unit_manager',
            ]);
        });
    }
};
