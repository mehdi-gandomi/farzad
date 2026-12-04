<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_order_closeouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('submitted_by');
            $table->string('submitter_name');
            $table->boolean('manager_required');
            $table->string('state', 24);
            $table->json('report');
            $table->timestamps();
        });

        Schema::create('work_order_closeout_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_order_closeout_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('reviewer_id');
            $table->string('reviewer_name');
            $table->string('step', 24);
            $table->string('decision', 12);
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
            $table->unique(['work_order_closeout_id', 'step']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_closeout_decisions');
        Schema::dropIfExists('work_order_closeouts');
    }
};
