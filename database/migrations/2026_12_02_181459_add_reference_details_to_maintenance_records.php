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
        Schema::table('maintenance_records', function (Blueprint $table) {
            Schema::table('equipment', function (Blueprint $table): void {
                $table->string('manufacturer')->nullable();
                $table->string('model_number')->nullable();
                $table->string('barcode', 100)->nullable();
                $table->text('description')->nullable();
            });

            Schema::table('spare_parts', function (Blueprint $table): void {
                $table->string('unit', 50)->nullable();
                $table->string('barcode', 100)->nullable();
                $table->unsignedBigInteger('unit_cost')->nullable();
                $table->unsignedInteger('minimum_quantity')->nullable();
                $table->text('description')->nullable();
            });

            Schema::table('locations', function (Blueprint $table): void {
                $table->string('address')->nullable();
            });

            Schema::table('suppliers', function (Blueprint $table): void {
                $table->string('contact_name')->nullable();
                $table->string('website')->nullable();
                $table->string('address')->nullable();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            Schema::table('suppliers', fn (Blueprint $table) => $table->dropColumn(['contact_name', 'website', 'address']));
            Schema::table('locations', fn (Blueprint $table) => $table->dropColumn('address'));
            Schema::table('spare_parts', fn (Blueprint $table) => $table->dropColumn(['unit', 'barcode', 'unit_cost', 'minimum_quantity', 'description']));
            Schema::table('equipment', fn (Blueprint $table) => $table->dropColumn(['manufacturer', 'model_number', 'barcode', 'description']));
        });
    }
};
