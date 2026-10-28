<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('events', 'administration_id')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('administration_id')
                ->nullable()
                ->after('regional_id')
                ->constrained('administrations')
                ->nullOnDelete();
            $table->index('administration_id');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('administration_id');
        });
    }
};
