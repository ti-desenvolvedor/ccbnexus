<?php

/**
 * One-shot: marca 2026_10_28_000416 se a tabela já existir (MySQL DDL órfão).
 * Uso no servidor:
 *   /opt/alt/php85/usr/bin/php tools/mark-scoped-role-migration.php
 * Ou daqui (depois de enviar o ficheiro):
 *   php artisan ssh:run --cmd="cd ~/domains/ccb.tinexus.com.br/laravel && /opt/alt/php85/usr/bin/php tools/mark-scoped-role-migration.php"
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$migration = '2026_10_28_000416_create_scoped_role_assignments_tables';

if (! Schema::hasTable('scoped_role_assignments')) {
    echo "ABORT: scoped_role_assignments missing\n";
    exit(1);
}

if (! Schema::hasTable('scoped_role_assignment_event_type')) {
    Schema::create('scoped_role_assignment_event_type', function (Illuminate\Database\Schema\Blueprint $table) {
        $table->id();
        $table->foreignId('scoped_role_assignment_id')
            ->constrained('scoped_role_assignments')
            ->cascadeOnDelete();
        $table->foreignId('event_type_id')->constrained('event_types')->cascadeOnDelete();
        $table->unique(
            ['scoped_role_assignment_id', 'event_type_id'],
            'sra_event_type_unique'
        );
    });
    echo "CREATED: scoped_role_assignment_event_type\n";
} else {
    echo "OK: scoped_role_assignment_event_type exists\n";
}

if (DB::table('migrations')->where('migration', $migration)->exists()) {
    echo "OK: migration already recorded\n";
    exit(0);
}

$batch = ((int) DB::table('migrations')->max('batch')) + 1;
DB::table('migrations')->insert([
    'migration' => $migration,
    'batch' => $batch,
]);

echo "MARKED: {$migration} batch={$batch}\n";
exit(0);
