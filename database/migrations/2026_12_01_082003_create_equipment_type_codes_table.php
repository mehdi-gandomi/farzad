<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * جدول کدگذاری نوع دستگاه (جدول 3 در WIPM01)
     * کاراکترهای 3 و 4 در کد دستگاه = نوع دستگاه (حروف)
     */
    public function up(): void
    {
        Schema::create('equipment_type_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 2)->unique();  // 2 حرف: BM, TK, PR ...
            $table->string('name');               // نام نوع دستگاه
            $table->string('name_fa')->nullable(); // نام فارسی
            $table->timestamps();
        });

        // داده‌های اولیه - با توجه به تجهیزات کارخانه کاشی
        DB::table('equipment_type_codes')->insert([
            ['code' => 'BM', 'name' => 'Ball Mill', 'name_fa' => 'بالمیل', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'TK', 'name' => 'Tunnel Kiln', 'name_fa' => 'کوره تونلی', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'PR', 'name' => 'Press', 'name_fa' => 'پرس', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'SD', 'name' => 'Spray Dryer', 'name_fa' => 'اسپری درایر', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'GL', 'name' => 'Glazing Line', 'name_fa' => 'خط لعاب', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'CN', 'name' => 'Conveyor', 'name_fa' => 'نوار نقاله', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'CP', 'name' => 'Compressor', 'name_fa' => 'کمپرسور', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'PU', 'name' => 'Pump', 'name_fa' => 'پمپ', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'MT', 'name' => 'Motor', 'name_fa' => 'موتور', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'EL', 'name' => 'Electrical Panel', 'name_fa' => 'تابلو برق', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_type_codes');
    }
};
