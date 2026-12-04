<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_meters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('unit', 32);
            $table->unsignedBigInteger('current_value')->nullable();
            $table->dateTime('last_read_at')->nullable();
            $table->timestamps();
            $table->unique(['equipment_id', 'name']);
        });

        Schema::create('equipment_meter_readings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipment_meter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('value');
            $table->dateTime('observed_at');
            $table->dateTime('created_at');
            $table->unique(['equipment_meter_id', 'observed_at']);
        });

        Schema::table('pm_schedules', function (Blueprint $table): void {
            $table->enum('frequency_type', ['daily', 'weekly', 'monthly', 'hours_based', 'meter_based'])->change();
            $table->foreignId('equipment_meter_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('meter_due_value')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('pm_schedules')->where('frequency_type', 'meter_based')->exists()
            || DB::table('equipment_meters')->exists()) {
            throw new RuntimeException('Export meter data and remove meter plans before rolling this migration back.');
        }

        Schema::table('pm_schedules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('equipment_meter_id');
            $table->dropColumn('meter_due_value');
            $table->enum('frequency_type', ['daily', 'weekly', 'monthly', 'hours_based'])->change();
        });

        Schema::dropIfExists('equipment_meter_readings');
        Schema::dropIfExists('equipment_meters');
    }
};
