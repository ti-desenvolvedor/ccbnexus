<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agenda_reports', function (Blueprint $table) {
            $table->foreignId('administration_id')->nullable()->after('regional_id')
                ->constrained('administrations', 'id', 'agr_administration_fk')->cascadeOnDelete();
            $table->index(['regional_id', 'administration_id', 'year', 'revision'], 'agr_owner_revision_idx');
        });
        Schema::table('agenda_reports', function (Blueprint $table) {
            $table->dropUnique('agr_scope_revision_uq');
        });

        Schema::table('agenda_report_defaults', function (Blueprint $table) {
            $table->foreignId('administration_id')->nullable()->after('regional_id')
                ->constrained('administrations', 'id', 'agrd_administration_fk')->cascadeOnDelete();
            $table->index(['regional_id', 'administration_id'], 'agrd_owner_idx');
        });
        Schema::table('agenda_report_defaults', function (Blueprint $table) {
            $table->dropUnique('agrd_regional_uq');
        });

        Schema::table('agenda_report_share_links', function (Blueprint $table) {
            $table->foreignId('administration_id')->nullable()->after('regional_id')
                ->constrained('administrations', 'id', 'agrsl_administration_fk')->cascadeOnDelete();
            $table->index(['regional_id', 'administration_id', 'year', 'kind'], 'agrsl_owner_kind_idx');
        });
    }

    public function down(): void
    {
        Schema::table('agenda_report_share_links', function (Blueprint $table) {
            $table->dropIndex('agrsl_owner_kind_idx');
            $table->dropForeign('agrsl_administration_fk');
            $table->dropColumn('administration_id');
        });

        Schema::table('agenda_report_defaults', function (Blueprint $table) {
            $table->unique('regional_id', 'agrd_regional_uq');
            $table->dropIndex('agrd_owner_idx');
            $table->dropForeign('agrd_administration_fk');
            $table->dropColumn('administration_id');
        });

        Schema::table('agenda_reports', function (Blueprint $table) {
            $table->unique(['regional_id', 'year', 'revision'], 'agr_scope_revision_uq');
            $table->dropIndex('agr_owner_revision_idx');
            $table->dropForeign('agr_administration_fk');
            $table->dropColumn('administration_id');
        });
    }
};
