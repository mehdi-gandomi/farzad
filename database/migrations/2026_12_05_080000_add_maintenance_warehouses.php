<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained()->restrictOnDelete();
            $table->string('code', 60);
            $table->string('name');
            $table->timestamps();
            $table->unique(['factory_id', 'code']);
        });
        Schema::create('warehouse_stocks', function (Blueprint $table): void {
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->primary(['warehouse_id', 'spare_part_id']);
        });
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->foreignId('warehouse_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('transfer_reference')->nullable()->index();
        });
        Schema::table('part_requests', function (Blueprint $table): void {
            $table->foreignId('warehouse_id')->nullable()->constrained()->restrictOnDelete();
            $table->index(['spare_part_id', 'warehouse_id', 'status'], 'part_request_reservation_lookup');
        });
    }

    public function down(): void
    {
        if (DB::table('warehouses')->exists()) {
            throw new RuntimeException('Warehouse allocation exists. Restore a verified pre-migration backup instead of discarding it.');
        }

        Schema::table('part_requests', function (Blueprint $table): void {
            $table->dropIndex('part_request_reservation_lookup');
            $table->dropConstrainedForeignId('warehouse_id');
        });
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->dropIndex(['transfer_reference']);
            $table->dropConstrainedForeignId('warehouse_id');
            $table->dropColumn('transfer_reference');
        });
        Schema::dropIfExists('warehouse_stocks');
        Schema::dropIfExists('warehouses');
    }
};
