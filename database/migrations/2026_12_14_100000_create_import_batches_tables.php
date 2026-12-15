<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 32);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('regional_id')->constrained()->cascadeOnDelete();
            $table->foreignId('administration_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            $table->string('stored_path');
            $table->char('file_hash', 64);
            $table->unsignedInteger('file_size')->default(0);
            $table->string('status', 24)->default('uploaded');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('invalid_rows')->default(0);
            $table->unsignedInteger('conflict_rows')->default(0);
            $table->unsignedInteger('apply_total')->default(0);
            $table->unsignedInteger('applied_rows')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedTinyInteger('progress')->default(0);
            $table->text('justification')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('heartbeat_at')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamps();

            $table->index(['regional_id', 'type', 'created_at']);
            $table->index(['regional_id', 'file_hash']);
            $table->index('status');
        });

        Schema::create('import_batch_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained()->cascadeOnDelete();
            $table->string('key', 32);
            $table->string('tone', 16)->default('info');
            $table->string('message', 500);
            $table->timestamp('created_at')->nullable();

            $table->index(['import_batch_id', 'id']);
        });

        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('raw');
            $table->json('data')->nullable();
            $table->json('display')->nullable();
            $table->string('signature', 64)->nullable();
            $table->string('status', 16)->default('pending');
            $table->json('errors')->nullable();
            $table->string('conflict_type', 24)->nullable();
            $table->foreignId('conflict_event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->string('resolution', 16)->nullable();
            $table->boolean('edited')->default(false);
            $table->string('applied_action', 16)->nullable();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('apply_error', 500)->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->unique(['import_batch_id', 'row_number']);
            $table->index(['import_batch_id', 'status']);
            $table->index(['import_batch_id', 'signature']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('import_batch_steps');
        Schema::dropIfExists('import_batches');
    }
};
