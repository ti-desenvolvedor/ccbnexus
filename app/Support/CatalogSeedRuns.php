<?php

namespace App\Support;

use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\EmbuMarkings2027Seeder;
use Database\Seeders\EmbuMinistryServantsSeeder;
use Database\Seeders\EventTypeAudiencePresetSeeder;
use Database\Seeders\RegionalBaptismListNoticesSeeder;
use Database\Seeders\RegionalEmbuArtesAgenda2026Seeder;
use Database\Seeders\RegionalEmbuArtesAgenda2027Seeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeders de produção. Permissões são idempotentes e rodam em todo deploy (entram permissões novas).
 * Os de dados (agenda, avisos, servos, marcações, tipos) rodam uma vez só: repetir duplica séries
 * e sobrescreve o que foi editado no sistema.
 */
class CatalogSeedRuns
{
    /** @var list<class-string> */
    public const ALWAYS = [
        RolesAndPermissionsSeeder::class,
    ];

    /** @var list<class-string> */
    public const ONCE = [
        CcbReferenceDataSeeder::class,
        EventTypeAudiencePresetSeeder::class,
        RegionalEmbuArtesAgenda2026Seeder::class,
        RegionalEmbuArtesAgenda2027Seeder::class,
        RegionalBaptismListNoticesSeeder::class,
        EmbuMinistryServantsSeeder::class,
        EmbuMarkings2027Seeder::class,
    ];

    public static function hasRun(string $seeder): bool
    {
        return DB::table('seeder_runs')->where('seeder', $seeder)->exists();
    }

    public static function markRun(string $seeder, ?string $note = null): void
    {
        DB::table('seeder_runs')->updateOrInsert(['seeder' => $seeder], ['ran_at' => now(), 'note' => $note]);
    }

    /** Aceita o nome curto (RegionalEmbuArtesAgenda2027Seeder) ou a classe completa. */
    public static function resolve(string $name): ?string
    {
        foreach (self::ONCE as $seeder) {
            if ($name === $seeder || $name === class_basename($seeder)) {
                return $seeder;
            }
        }

        return null;
    }
}
