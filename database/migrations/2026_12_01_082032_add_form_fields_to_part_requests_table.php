<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * افزودن فیلدهای فرم FRPM10 به جدول part_requests
     * کد قطعه/مشخصات، شماره درخواست، تاریخ و ساعت دریافت
     */
    public function up(): void
    {
        Schema::table('part_requests', function (Blueprint $table): void {
            $table->string('part_code')->nullable()->after('part_name');
            $table->string('specifications')->nullable()->after('part_code');
            $table->dateTime('received_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('part_requests', function (Blueprint $table): void {
            $table->dropColumn(['part_code', 'specifications', 'received_at']);
        });
    }
};
