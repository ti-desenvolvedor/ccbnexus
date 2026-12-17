<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Data que a regra da série previa; preenchida só quando a ocorrência foi remarcada ou cancelada isoladamente.
            $table->dateTime('recurrence_original_starts_at')->nullable()->after('recurrence_until');
            $table->text('recurrence_exception_reason')->nullable()->after('recurrence_original_starts_at');

            $table->index(['parent_event_id', 'recurrence_original_starts_at'], 'events_parent_original_start_idx');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_parent_original_start_idx');
            $table->dropColumn(['recurrence_original_starts_at', 'recurrence_exception_reason']);
        });
    }
};
