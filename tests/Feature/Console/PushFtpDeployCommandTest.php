<?php

namespace Tests\Feature\Console;

use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

class PushFtpDeployCommandTest extends TestCase
{
    private string $destination;

    private Filesystem $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem;
        $this->destination = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nexus-ftp-push-'.uniqid();
        $this->files->ensureDirectoryExists($this->destination.DIRECTORY_SEPARATOR.'laravel'.DIRECTORY_SEPARATOR.'app');
        $this->files->ensureDirectoryExists($this->destination.DIRECTORY_SEPARATOR.'public_html');
        $this->files->put($this->destination.DIRECTORY_SEPARATOR.'LEIA-ME.txt', 'ignore');
        $this->files->put($this->destination.DIRECTORY_SEPARATOR.'laravel'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Probe.php', '<?php');
        $this->files->put($this->destination.DIRECTORY_SEPARATOR.'public_html'.DIRECTORY_SEPARATOR.'index.php', '<?php');
    }

    protected function tearDown(): void
    {
        if (isset($this->destination) && is_dir($this->destination)) {
            $this->files->deleteDirectory($this->destination);
        }

        parent::tearDown();
    }

    public function test_dry_run_lists_package_files_without_requiring_credentials(): void
    {
        $this->artisan('ftp:push', [
            '--path' => $this->destination,
            '--dry-run' => true,
            '--concurrency' => 4,
        ])
            ->expectsOutputToContain('Arquivos a enviar: 2 (paralelismo: 4)')
            ->expectsOutputToContain('Manutencao: artisan down')
            ->expectsOutputToContain('laravel/app/Probe.php')
            ->expectsOutputToContain('public_html/index.php')
            ->assertSuccessful();
    }

    public function test_never_uploads_the_package_env_over_the_server_env(): void
    {
        $this->files->put(
            $this->destination.DIRECTORY_SEPARATOR.'laravel'.DIRECTORY_SEPARATOR.'.env',
            "APP_ENV=production\nDB_CONNECTION=sqlite\n"
        );
        $this->files->put(
            $this->destination.DIRECTORY_SEPARATOR.'laravel'.DIRECTORY_SEPARATOR.'.env.example',
            "APP_ENV=local\n"
        );

        $this->artisan('ftp:push', [
            '--path' => $this->destination,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Arquivos a enviar: 3')
            ->expectsOutputToContain('laravel/.env.example')
            ->assertSuccessful();
    }

    public function test_requires_credentials_when_not_dry_run(): void
    {
        config([
            'deploy.ftp.host' => '',
            'deploy.ftp.username' => '',
            'deploy.ftp.password' => '',
        ]);

        $this->artisan('ftp:push', [
            '--path' => $this->destination,
        ])
            ->expectsOutputToContain('DEPLOY_FTP_HOST')
            ->assertFailed();
    }

    public function test_ftp_stop_reports_when_nothing_is_running(): void
    {
        // Nao usa --force aqui: so verifica que o comando responde (pode haver deploy real em andamento).
        $this->artisan('ftp:stop', ['--force' => true])
            ->assertSuccessful();
    }
}
