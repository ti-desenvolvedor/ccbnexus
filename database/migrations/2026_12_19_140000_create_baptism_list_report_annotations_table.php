<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baptism_list_report_annotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('baptism_list_report_id')
                ->constrained('baptism_list_reports', 'id', 'blra_report_fk')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('section_key', 60)->nullable();
            $table->unsignedSmallInteger('page');
            $table->decimal('x_pct', 5, 2);
            $table->decimal('y_pct', 5, 2);
            $table->text('body');
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['baptism_list_report_id', 'resolved_at'], 'blra_report_resolved_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baptism_list_report_annotations');
    }
};
