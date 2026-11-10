<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Emoji (4 bytes) exige utf8mb4. Em MySQL antigo / Hostinger, tabelas criadas
 * como utf8 (3 bytes) gravam 📝📍👔 como caractere de substituição.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        $statements = [
            'whatsapp_notice_templates' => [
                "ALTER TABLE `whatsapp_notice_templates` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
                "ALTER TABLE `whatsapp_notice_templates` MODIFY `body` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL",
            ],
            'whatsapp_notices' => [
                "ALTER TABLE `whatsapp_notices` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
                "ALTER TABLE `whatsapp_notices` MODIFY `title` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL",
                "ALTER TABLE `whatsapp_notices` MODIFY `body_final` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL",
            ],
        ];

        foreach ($statements as $table => $sqlList) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($sqlList as $sql) {
                DB::statement($sql);
            }
        }
    }

    public function down(): void
    {
        // Irreversível de propósito: voltar a utf8 quebraria os emoji de novo.
    }
};
