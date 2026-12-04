<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pm_schedules', function (Blueprint $table): void {
            $table->enum('pm_level', ['PM3', 'PM4', 'PM8'])->default('PM4')->after('title');
            $table->boolean('follows_criticality')->default(true)->after('pm_level');
        });
    }

    public function down(): void
    {
        Schema::table('pm_schedules', function (Blueprint $table): void {
            $table->dropColumn(['pm_level', 'follows_criticality']);
        });
    }
};
