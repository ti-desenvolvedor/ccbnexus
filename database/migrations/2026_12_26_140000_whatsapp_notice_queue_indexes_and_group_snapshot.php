<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_notices', function (Blueprint $table) {
            // Snapshot dos grupos no envio manual; o histórico não depende do cadastro atual.
            $table->json('target_group_names')->nullable()->after('sent_by');
            // Fila: último aviso do evento e filtro rascunho/enviado.
            $table->index(['event_id', 'status'], 'whatsapp_notices_event_status_idx');
        });

        Schema::table('events', function (Blueprint $table) {
            // Fila WhatsApp: whatsapp_enabled + regional + início.
            $table->index(['whatsapp_enabled', 'regional_id', 'starts_at'], 'events_whatsapp_regional_starts_idx');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_whatsapp_regional_starts_idx');
        });

        Schema::table('whatsapp_notices', function (Blueprint $table) {
            $table->dropIndex('whatsapp_notices_event_status_idx');
            $table->dropColumn('target_group_names');
        });
    }
};
