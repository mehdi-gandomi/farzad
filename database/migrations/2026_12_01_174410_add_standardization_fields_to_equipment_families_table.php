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
        Schema::table('equipment_families', function (Blueprint $table): void {
            $table->string('group_name', 100)->nullable()->index();
            $table->json('technical_data')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment_families', function (Blueprint $table): void {
            $table->dropColumn(['group_name', 'technical_data']);
        });
    }
};
