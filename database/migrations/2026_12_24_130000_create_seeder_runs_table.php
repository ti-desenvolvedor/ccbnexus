<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seeders de dados que já rodaram antes deste registo existir. Numa base com dados
     * (produção), contam como rodados para o deploy não duplicar a agenda.
     */
    private const ALREADY_SEEDED = [
        'Database\\Seeders\\CcbReferenceDataSeeder',
        'Database\\Seeders\\EventTypeAudiencePresetSeeder',
        'Database\\Seeders\\RegionalEmbuArtesAgenda2026Seeder',
        'Database\\Seeders\\RegionalEmbuArtesAgenda2027Seeder',
        'Database\\Seeders\\RegionalBaptismListNoticesSeeder',
        'Database\\Seeders\\EmbuMinistryServantsSeeder',
        'Database\\Seeders\\EmbuMarkings2027Seeder',
    ];

    public function up(): void
    {
        Schema::create('seeder_runs', function (Blueprint $table) {
            $table->id();
            $table->string('seeder')->unique();
            $table->timestamp('ran_at');
            $table->string('note')->nullable();
        });

        if (! DB::table('event_types')->exists() && ! DB::table('events')->exists()) {
            return;
        }

        $now = now();
        DB::table('seeder_runs')->insert(array_map(fn (string $seeder) => [
            'seeder' => $seeder,
            'ran_at' => $now,
            'note' => 'Base já semeada antes do registo de seeders.',
        ], self::ALREADY_SEEDED));
    }

    public function down(): void
    {
        Schema::dropIfExists('seeder_runs');
    }
};
