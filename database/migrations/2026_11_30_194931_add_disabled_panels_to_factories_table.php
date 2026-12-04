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
        Schema::table('factories', function (Blueprint $table) {
            Schema::table('factories', function (Blueprint $table): void {
                $table->json('disabled_panels')->nullable();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('factories', function (Blueprint $table) {
            Schema::table('factories', function (Blueprint $table): void {
                $table->dropColumn('disabled_panels');
            });
        });
    }
};
