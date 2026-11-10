<?php

namespace Tests\Feature\Console;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class BackupScheduleTest extends TestCase
{
    public function test_backup_jobs_are_not_scheduled_when_disabled(): void
    {
        config(['nexus.backup.enabled' => false]);

        $this->assertSame([], $this->backupCommands());
    }

    public function test_backup_jobs_are_scheduled_when_enabled(): void
    {
        config(['nexus.backup.enabled' => true]);

        $commands = $this->backupCommands();

        $this->assertContains('backup:clean', $commands);
        $this->assertContains('backup:run', $commands);
        $this->assertContains('backup:monitor', $commands);
    }

    public function test_backup_archive_never_includes_env_or_source(): void
    {
        $include = (array) config('backup.backup.source.files.include');

        $this->assertNotContains(base_path(), $include);
        foreach ($include as $path) {
            $this->assertStringNotContainsString('.env', (string) $path);
        }
        $this->assertSame(['backups'], config('backup.backup.destination.disks'));
        $this->assertSame(storage_path('app/backups'), config('filesystems.disks.backups.root'));
    }

    /**
     * @return list<string>
     */
    private function backupCommands(): array
    {
        $this->app->forgetInstance(Schedule::class);

        return collect(app(Schedule::class)->events())
            ->map(fn (Event $event) => (string) preg_replace('/^.*artisan["\']?\s+/', '', (string) $event->command))
            ->filter(fn (string $command) => str_starts_with($command, 'backup:'))
            ->values()
            ->all();
    }
}
