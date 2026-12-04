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
        Schema::table('equipment', function (Blueprint $table): void {
            $table->date('warranty_expires_on')->nullable();
        });
        Schema::table('locations', function (Blueprint $table): void {
            $table->string('floor_plan_path')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table): void {
            $table->dropColumn('warranty_expires_on');
        });
        Schema::table('locations', function (Blueprint $table): void {
            $table->dropColumn('floor_plan_path');
        });
    }
};
