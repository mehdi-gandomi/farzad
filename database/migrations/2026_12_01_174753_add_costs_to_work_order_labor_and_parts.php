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
        foreach (['work_order_labors', 'work_order_parts'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->unsignedBigInteger('cost_amount')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['work_order_labors', 'work_order_parts'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('cost_amount');
            });
        }
    }
};
