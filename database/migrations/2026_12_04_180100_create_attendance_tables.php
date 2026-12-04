<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained()->restrictOnDelete();
            $table->string('code', 60);
            $table->string('name');
            $table->string('timezone', 64);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['factory_id', 'code']);
        });

        Schema::create('attendance_employee_mappings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_device_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('external_employee_id', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['attendance_device_id', 'external_employee_id'], 'att_mapping_device_external_unique');
            $table->index(['factory_id', 'employee_id']);
        });

        Schema::create('attendance_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_device_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_employee_mapping_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('source_event_id', 150);
            $table->dateTime('occurred_at');
            $table->string('direction', 16);
            $table->dateTime('created_at');
            $table->unique(['attendance_device_id', 'source_event_id'], 'att_event_device_source_unique');
            $table->index(['factory_id', 'occurred_at']);
            $table->index(['employee_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_events');
        Schema::dropIfExists('attendance_employee_mappings');
        Schema::dropIfExists('attendance_devices');
    }
};
