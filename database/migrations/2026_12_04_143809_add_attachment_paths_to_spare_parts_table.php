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
        foreach (['spare_parts', 'equipment'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->json('attachment_paths')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['spare_parts', 'equipment'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('attachment_paths');
            });
        }
    }
};
