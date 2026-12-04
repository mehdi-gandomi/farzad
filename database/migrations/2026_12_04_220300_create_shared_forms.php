<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shared_forms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->json('draft');
            $table->unsignedInteger('draft_revision')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['factory_id', 'archived_at']);
        });

        Schema::create('shared_form_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shared_form_id')->constrained()->restrictOnDelete();
            $table->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->string('target_panel', 32);
            $table->json('target_role_ids');
            $table->json('definition');
            $table->timestamps();
            $table->unique(['shared_form_id', 'number']);
        });

        Schema::create('shared_form_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shared_form_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->uuid('response_token');
            $table->json('answers');
            $table->timestamps();
            $table->unique(['submitted_by', 'response_token'], 'shared_forms_response_token_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shared_form_submissions');
        Schema::dropIfExists('shared_form_versions');
        Schema::dropIfExists('shared_forms');
    }
};
