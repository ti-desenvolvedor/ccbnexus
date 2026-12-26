<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regional_id')->constrained('regionals')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('revision');
            $table->string('status', 16)->default('draft');
            $table->json('settings');
            $table->longText('document');
            $table->unsignedInteger('event_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['regional_id', 'year', 'revision'], 'agr_scope_revision_uq');
            $table->index(['regional_id', 'year', 'status'], 'agr_scope_status_idx');
        });

        Schema::create('agenda_report_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_report_id')->constrained('agenda_reports')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('checked_at');
            $table->timestamps();

            $table->unique(['agenda_report_id', 'user_id'], 'agrc_report_user_uq');
        });

        Schema::create('agenda_report_defaults', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regional_id')->unique('agrd_regional_uq')->constrained('regionals')->cascadeOnDelete();
            $table->json('settings');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('agenda_report_share_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regional_id')->constrained('regionals')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->foreignId('agenda_report_id')->nullable()
                ->constrained('agenda_reports', 'id', 'agrsl_report_fk')
                ->nullOnDelete();
            $table->string('kind', 16);
            $table->char('token_hash', 64)->unique('agrsl_token_hash_uq');
            $table->text('token');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();

            $table->index(['regional_id', 'year', 'kind'], 'agrsl_scope_kind_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_report_share_links');
        Schema::dropIfExists('agenda_report_defaults');
        Schema::dropIfExists('agenda_report_checks');
        Schema::dropIfExists('agenda_reports');
    }
};
