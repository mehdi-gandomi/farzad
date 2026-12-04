<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_letters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('registry_serial')->nullable();
            $table->string('direction', 16);
            $table->string('status', 16)->default('draft');
            $table->string('confidentiality', 16)->default('internal');
            $table->string('priority', 16)->default('normal');
            $table->string('subject');
            $table->text('body');
            $table->string('external_party')->nullable();
            $table->string('external_reference', 100)->nullable();
            $table->date('due_on')->nullable();
            $table->json('attachment_paths')->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['factory_id', 'registry_serial']);
            $table->index(['factory_id', 'assignee_id', 'status']);
            $table->index(['factory_id', 'author_id', 'status']);
        });

        Schema::create('automation_letter_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('automation_letter_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('type', 24);
            $table->text('note')->nullable();
            $table->timestamp('created_at');
            $table->index(['automation_letter_id', 'recipient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_letter_events');
        Schema::dropIfExists('automation_letters');
    }
};
