<?php

namespace Tests\Feature\Console;

use App\Console\Commands\DeploySiteCommand;
use App\Console\Commands\PushFtpDeployCommand;
use App\Support\FtpDeployLayout;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class DeploySiteCommandTest extends TestCase
{
    public function test_suite_never_points_at_the_real_deploy_record(): void
    {
        $this->assertNotSame(base_path('.ftp-last-deploy'), FtpDeployLayout::markerPath());
        $this->assertNotSame(base_path('.ftp-deploy-manifest.json'), FtpDeployLayout::manifestPath());
        $this->assertNotSame(storage_path('framework/deploy-tests-passed.json'), PushFtpDeployCommand::testsPassedPath());
    }

    public function test_deploy_without_record_does_not_ask_and_failure_leaves_no_fake_record(): void
    {
        Process::fake();
        config(['deploy.ftp.host' => '', 'deploy.ftp.username' => '', 'deploy.ftp.password' => '']);
        $this->assertFileDoesNotExist(FtpDeployLayout::manifestPath());

        $this->artisan('deploy', ['--no-build' => true, '--skip-tests' => true, '--no-maintenance' => true])
            ->expectsOutputToContain('Sem registro de envio anterior')
            ->expectsOutputToContain('Deploy nao concluido')
            ->assertFailed();

        $this->assertFileDoesNotExist(FtpDeployLayout::markerPath());
        $this->assertFileDoesNotExist(FtpDeployLayout::manifestPath());
    }

    public function test_uploads_stay_out_of_the_package_unless_enabled(): void
    {
        config(['deploy.include_uploads' => false]);
        $this->assertNull(FtpDeployLayout::packageRelativePath('storage/app/public/fotos/a.jpg'));
        $this->assertNotContains('storage/app/public', FtpDeployLayout::deployableRoots());

        config(['deploy.include_uploads' => true]);
        $this->assertSame('public_html/storage/fotos/a.jpg', FtpDeployLayout::packageRelativePath('storage/app/public/fotos/a.jpg'));
        $this->assertContains('storage/app/public', FtpDeployLayout::deployableRoots());
    }

    public function test_build_is_skipped_only_when_the_manifest_is_newer_than_the_sources(): void
    {
        $manifest = public_path('build/manifest.json');
        $this->assertFileExists($manifest);
        $original = filemtime($manifest);

        try {
            touch($manifest, time() + 3600);
            $this->assertTrue(DeploySiteCommand::buildIsFresh());

            touch($manifest, 1);
            $this->assertFalse(DeploySiteCommand::buildIsFresh());
        } finally {
            touch($manifest, $original);
        }
    }

    public function test_push_skips_the_suite_when_code_matches_the_last_green_run(): void
    {
        Process::fake();
        config(['deploy.ftp.host' => '', 'deploy.ftp.username' => '', 'deploy.ftp.password' => '']);
        $package = dirname(PushFtpDeployCommand::testsPassedPath()).DIRECTORY_SEPARATOR.'pacote';
        File::ensureDirectoryExists($package.DIRECTORY_SEPARATOR.'laravel');
        File::put(PushFtpDeployCommand::testsPassedPath(), json_encode([
            'fingerprint' => PushFtpDeployCommand::testFingerprint(),
            'passed' => 10,
            'at' => '2026-12-18 10:00',
        ]));

        $this->artisan('ftp:push', ['--path' => $package, '--no-maintenance' => true])
            ->expectsOutputToContain('Testes OK (código igual')
            ->assertFailed();

        Process::assertDidntRun(fn ($process) => str_contains(implode(' ', (array) $process->command), 'artisan test'));
    }
}
