<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->json('completed_tasks')->nullable();
        });
        Schema::table('maintenance_tasks', function (Blueprint $table): void {
            $table->string('pm_level', 3)->nullable();
            $table->string('inspection_group', 20)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn('completed_tasks');
        });
        Schema::table('maintenance_tasks', function (Blueprint $table): void {
            $table->dropColumn(['pm_level', 'inspection_group']);
        });
    }
};
