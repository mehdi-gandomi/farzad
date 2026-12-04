<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('factories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });
        Schema::create('factory_panel_accesses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('factory_id')->constrained()->cascadeOnDelete();
            $table->string('panel_id', 64);
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'factory_id', 'panel_id'], 'factory_panel_access_unique');
        });

        $tileFactory = DB::table('factories')->insertGetId(['name' => 'کارخانه کاشی فرزاد', 'slug' => 'tile']);
        DB::table('factories')->insert([
            ['name' => 'کارخانه لعاب‌سازی', 'slug' => 'glaze'],
            ['name' => 'کارخانه نایلون‌سازی', 'slug' => 'nylon'],
            ['name' => 'کارخانه کارتن و کاغذسازی', 'slug' => 'paper-carton'],
        ]);
        Schema::table('equipment', function (Blueprint $table): void {
            $table->foreignId('factory_id')->nullable();
        });
        DB::table('equipment')->update(['factory_id' => $tileFactory]);
        Schema::table('equipment', function (Blueprint $table): void {
            $table->unsignedBigInteger('factory_id')->change();
        });
        Schema::table('equipment', function (Blueprint $table): void {
            $table->foreign('factory_id')->references('id')->on('factories')->restrictOnDelete();
        });

        $role = DB::table('roles')->where('name', 'maintenance')->where('guard_name', 'web')->value('id');
        if ($role !== null) {
            DB::table('factory_panel_accesses')->insertUsing(
                ['user_id', 'factory_id', 'panel_id', 'role_id'],
                DB::table('model_has_roles')->where('role_id', $role)->where('model_type', 'App\\Models\\User')
                    ->select('model_id')->selectRaw('? as factory_id, ? as panel_id, role_id', [$tileFactory, 'maintenance']),
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('factory_id');
        });
        Schema::dropIfExists('factory_panel_accesses');
        Schema::dropIfExists('factories');
    }
};
