<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table): void {
            $table->string('code')->unique()->nullable()->after('name');
            $table->foreignId('equipment_family_id')->nullable()->after('code')
                ->constrained()->nullOnDelete();
            $table->foreignId('location_id')->nullable()->after('equipment_family_id')
                ->constrained('locations')->nullOnDelete();
            $table->string('serial_number')->nullable()->after('location_id');
            $table->date('installation_date')->nullable()->after('serial_number');
        });
    }

    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('equipment_family_id');
            $table->dropConstrainedForeignId('location_id');
            $table->dropColumn(['code', 'serial_number', 'installation_date']);
        });
    }
};
