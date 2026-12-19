<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class StoragePruneCommandTest extends TestCase
{
    private string $root;

    private string $originalStorage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalStorage = $this->app->storagePath();
        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nexus-prune-'.uniqid();
        $this->app->useStoragePath($this->root);
        config([
            'cache.stores.file.path' => $this->root.'/framework/cache/data',
            'session.driver' => 'file',
            'session.files' => $this->root.'/framework/sessions',
            'session.lifetime' => 120,
            'nexus.storage_prune.temp_hours' => 24,
            'nexus.storage_prune.pdf_cache_days' => 30,
            'nexus.storage_prune.log_days' => 14,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        $this->app->useStoragePath($this->originalStorage);

        parent::tearDown();
    }

    public function test_apaga_so_o_que_passou_do_prazo(): void
    {
        $oldUpload = $this->file('app/livewire-tmp/old.xlsx', 'x', now()->subDays(2));
        $freshUpload = $this->file('app/livewire-tmp/fresh.xlsx', 'x', now()->subHour());
        $oldWork = $this->file('app/tmp/baptism-pdf-abc/lista.docx', 'x', now()->subDays(2));
        touch(dirname($oldWork), now()->subDays(2)->getTimestamp());
        $oldPdf = $this->file('app/baptism-list-pdf/7-hash.pdf', 'x', now()->subDays(40));
        $freshPdf = $this->file('app/baptism-list-pdf/8-hash.pdf', 'x', now()->subDays(3));
        $oldLog = $this->file('logs/laravel.log', 'x', now()->subDays(20));
        $freshLog = $this->file('logs/laravel-'.now()->format('Y-m-d').'.log', 'x', now());
        $gitignore = $this->file('logs/.gitignore', '*', now()->subYears(3));
        $expiredCache = $this->file('framework/cache/data/ab/cd/expired', (now()->subMinute()->getTimestamp()).'s:1:"a";', now());
        $validCache = $this->file('framework/cache/data/ef/01/valid', (now()->addHour()->getTimestamp()).'s:1:"a";', now());
        $foreverCache = $this->file('framework/cache/data/ef/02/forever', '9999999999s:1:"a";', now()->subYears(1));
        $oldSession = $this->file('framework/sessions/old', 'x', now()->subHours(3));
        $freshSession = $this->file('framework/sessions/fresh', 'x', now()->subMinutes(10));

        $this->artisan('nexus:storage-prune')->assertSuccessful();

        foreach ([$oldUpload, $oldWork, $oldPdf, $oldLog, $expiredCache, $oldSession] as $path) {
            $this->assertFileDoesNotExist($path);
        }
        $this->assertDirectoryDoesNotExist(dirname($oldWork));
        $this->assertDirectoryDoesNotExist($this->root.'/framework/cache/data/ab');
        foreach ([$freshUpload, $freshPdf, $freshLog, $gitignore, $validCache, $foreverCache, $freshSession] as $path) {
            $this->assertFileExists($path);
        }
    }

    public function test_dry_run_nao_apaga_nada(): void
    {
        $oldUpload = $this->file('app/livewire-tmp/old.xlsx', 'x', now()->subDays(2));
        $expiredCache = $this->file('framework/cache/data/ab/cd/expired', (now()->subMinute()->getTimestamp()).'s:1:"a";', now());

        $this->artisan('nexus:storage-prune', ['--dry-run' => true])
            ->expectsOutputToContain('Seriam apagados 2 arquivos')
            ->assertSuccessful();

        $this->assertFileExists($oldUpload);
        $this->assertFileExists($expiredCache);
    }

    public function test_sessoes_fora_do_driver_file_nao_sao_tocadas(): void
    {
        config(['session.driver' => 'database']);
        $oldSession = $this->file('framework/sessions/old', 'x', now()->subDays(3));

        $this->artisan('nexus:storage-prune')->assertSuccessful();

        $this->assertFileExists($oldSession);
    }

    public function test_esta_agendado_uma_vez_por_dia(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'nexus:storage-prune'));

        $this->assertCount(1, $events);
        $this->assertSame('45 3 * * *', $events->first()->expression);
    }

    private function file(string $relative, string $contents, \DateTimeInterface $mtime): string
    {
        $path = $this->root.'/'.$relative;
        File::ensureDirectoryExists(dirname($path));
        file_put_contents($path, $contents);
        touch($path, $mtime->getTimestamp());

        return $path;
    }
}
