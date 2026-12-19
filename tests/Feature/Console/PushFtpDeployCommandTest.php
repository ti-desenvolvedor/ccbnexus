<?php

namespace Tests\Feature\Console;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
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

        Process::fake(['*' => Process::result("Tests:    401 passed (2524 assertions)\n")]);

        $this->artisan('ftp:push', [
            '--path' => $this->destination,
        ])
            ->expectsOutputToContain('Testes OK: 401 aprovados')
            ->expectsOutputToContain('DEPLOY_FTP_HOST')
            ->assertFailed();

        Process::assertRan(fn ($process) => in_array('test', (array) $process->command, true)
            && ($process->environment['APP_ENV'] ?? null) === 'testing'
            && ($process->environment['DB_CONNECTION'] ?? null) === 'sqlite'
            && ($process->environment['DB_DATABASE'] ?? null) === ':memory:');
    }

    public function test_suite_environment_never_inherits_the_local_database(): void
    {
        $env = \App\Console\Commands\PushFtpDeployCommand::testEnvironment();

        $this->assertSame('testing', $env['APP_ENV']);
        $this->assertSame(':memory:', $env['DB_DATABASE']);
        foreach (['DB_HOST', 'DB_USERNAME', 'DB_PASSWORD', 'APP_KEY'] as $key) {
            if (array_key_exists($key, $env)) {
                $this->assertFalse($env[$key], "{$key} deveria ser removido do ambiente dos testes");
            }
        }
    }

    public function test_failing_tests_stop_the_deploy_before_touching_the_server(): void
    {
        config(['deploy.ftp.host' => '', 'deploy.ftp.username' => '', 'deploy.ftp.password' => '']);
        Process::fake(['*' => Process::result("  ⨯ it breaks\nTests:    1 failed, 400 passed\n", '', 1)]);
        $log = storage_path('logs/deploy-tests.log');
        @unlink($log);

        $this->artisan('ftp:push', ['--path' => $this->destination])
            ->expectsOutputToContain('Testes falharam: nada foi enviado')
            ->expectsOutputToContain('deploy-tests.log')
            ->doesntExpectOutputToContain('DEPLOY_FTP_HOST')
            ->doesntExpectOutputToContain('Testando conexao FTP')
            ->assertFailed();

        $this->assertStringContainsString('1 failed, 400 passed', (string) file_get_contents($log));
        @unlink($log);
    }

    public function test_skip_tests_and_dry_run_do_not_run_the_suite(): void
    {
        config(['deploy.ftp.host' => '', 'deploy.ftp.username' => '', 'deploy.ftp.password' => '']);
        Process::fake();

        $this->artisan('ftp:push', ['--path' => $this->destination, '--dry-run' => true])->assertSuccessful();
        $this->artisan('ftp:push', ['--path' => $this->destination, '--skip-tests' => true])
            ->expectsOutputToContain('Testes NAO rodados')
            ->assertFailed();

        Process::assertNothingRan();
    }

    public function test_ftp_stop_reports_when_nothing_is_running(): void
    {
        Process::fake();

        $this->artisan('ftp:stop', ['--force' => true])
            ->assertSuccessful();

        Process::assertDidntRun(fn ($process) => str_contains(is_array($process->command) ? implode(' ', $process->command) : $process->command, 'taskkill'));
    }
}
