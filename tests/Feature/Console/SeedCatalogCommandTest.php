<?php

namespace Tests\Feature\Console;

use App\Models\Event;
use App\Models\EventType;
use App\Support\CatalogSeedRuns;
use Database\Seeders\EmbuMarkings2027Seeder;
use Database\Seeders\RegionalEmbuArtesAgenda2027Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SeedCatalogCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_deploy_seed_keeps_permissions_current_and_does_not_rerun_data_seeders(): void
    {
        foreach (CatalogSeedRuns::ONCE as $seeder) {
            CatalogSeedRuns::markRun($seeder);
        }
        $types = EventType::query()->count();

        $this->artisan('nexus:seed-catalog')
            ->expectsOutputToContain('Já rodou, não repete: RegionalEmbuArtesAgenda2027Seeder')
            ->assertSuccessful();
        $this->artisan('nexus:seed-catalog')->assertSuccessful();

        $this->assertTrue(Permission::query()->where('name', 'excluir_evento')->exists());
        $this->assertSame(0, Event::query()->count());
        $this->assertSame($types, EventType::query()->count());
    }

    public function test_again_reruns_only_the_named_seeder_and_unknown_names_are_refused(): void
    {
        foreach (CatalogSeedRuns::ONCE as $seeder) {
            CatalogSeedRuns::markRun($seeder);
        }

        $permissions = Permission::query()->count();
        $this->artisan('nexus:seed-catalog', ['--again' => ['NaoExisteSeeder']])->assertFailed();
        $this->assertSame($permissions, Permission::query()->count());

        DB::table('seeder_runs')->where('seeder', EmbuMarkings2027Seeder::class)->update(['ran_at' => now()->subYear()]);
        $this->artisan('nexus:seed-catalog', ['--again' => ['EmbuMarkings2027Seeder']])->assertSuccessful();

        $this->assertSame('Rodado de novo com --again.', DB::table('seeder_runs')->where('seeder', EmbuMarkings2027Seeder::class)->value('note'));
        $this->assertNull(DB::table('seeder_runs')->where('seeder', RegionalEmbuArtesAgenda2027Seeder::class)->value('note'));
    }

    public function test_migration_marks_data_seeders_as_run_on_a_database_that_already_has_data(): void
    {
        $migration = require database_path('migrations/2026_12_24_130000_create_seeder_runs_table.php');

        $migration->down();
        $migration->up();
        $this->assertSame(0, DB::table('seeder_runs')->count());

        EventType::query()->create(['name' => 'Batismo', 'slug' => 'batismo-'.uniqid()]);
        $migration->down();
        $migration->up();

        $this->assertTrue(Schema::hasTable('seeder_runs'));
        foreach (CatalogSeedRuns::ONCE as $seeder) {
            $this->assertTrue(CatalogSeedRuns::hasRun($seeder), class_basename($seeder));
        }
    }
}
