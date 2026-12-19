<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baptism_list_share_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regional_id')->constrained('regionals')->cascadeOnDelete();
            $table->date('issue_date');
            $table->foreignId('baptism_list_report_id')->nullable()
                ->constrained('baptism_list_reports', 'id', 'blsl_report_fk')
                ->nullOnDelete();
            $table->string('kind', 16);
            $table->char('token_hash', 64)->unique('blsl_token_hash_uq');
            $table->text('token');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();

            $table->index(['regional_id', 'issue_date', 'kind'], 'blsl_scope_kind_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baptism_list_share_links');
    }
};
