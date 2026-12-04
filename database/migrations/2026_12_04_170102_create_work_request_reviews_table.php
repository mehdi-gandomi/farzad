<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_request_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_request_id')->nullable()->unique()->constrained()->nullOnDelete();
            // Keep the historical IDs and actor name even if a source record is removed.
            $table->unsignedBigInteger('source_request_id');
            $table->unsignedBigInteger('factory_id');
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('reviewer_id');
            $table->string('reviewer_name');
            $table->boolean('confirmed');
            $table->text('reason');
            $table->timestamp('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_request_reviews');
    }
};
