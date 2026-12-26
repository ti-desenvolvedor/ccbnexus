<?php

namespace App\Console\Commands;

use App\Support\DeployProgress;
use App\Support\FtpCurlUploader;
use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;

class PushFtpDeployCommand extends Command
{
    protected $signature = 'ftp:push
                            {--path=ftp-deploy : Pasta local do pacote (ftp-deploy ou ftp-deploy-delta)}
                            {--prepare : Roda ftp:prepare --force antes do envio}
                            {--delta : Roda ftp:delta --force antes do envio}
                            {--dry-run : Lista arquivos sem enviar}
                            {--skip-vendor : Nao envia laravel/vendor (use se vendor ja estiver no servidor)}
                            {--only= : Prefixo relativo a enviar (ex: laravel/app ou public_html/build)}
                            {--concurrency= : Uploads paralelos (1-16; padrao DEPLOY_FTP_CONCURRENCY)}
                            {--remote-composer : Nao envia vendor; no servidor roda composer install --no-dev --optimize-autoloader so se o composer.lock mudou, e depois o optimize}
                            {--remote : Apos o upload, roda migrate --force (aditivo), nexus:seed-catalog e optimize via SSH. Nunca fresh/wipe}
                            {--remote-migrate : Alias de --remote (migrate aditivo + seed de catálogo + optimize)}
                            {--no-maintenance : Nao coloca o site em manutencao durante o envio}
                            {--skip-tests : Publica sem rodar a suite de testes antes (so emergencia)}
                            {--force-tests : Roda a suite mesmo se o codigo nao mudou desde a ultima aprovada}';

    protected $description = 'Envia o pacote FTP (laravel/ + public_html/) para a Hostinger via FTPS/cURL.';

    /** Cronômetro do deploy (microtime monotônico local), publicado na página de manutenção. */
    private float $clockStart = 0.0;

    private ?string $clockStep = null;

    private float $clockStepStart = 0.0;

    /** @var array<string, int> */
    private array $stepDurations = [];

    /** @var array{passed?: int|null, skipped?: bool}|null */
    private ?array $tests = null;

    private ?int $testsDurationMs = null;

    public function handle(Filesystem $files): int
    {
        if ($this->option('prepare') && $this->option('delta')) {
            $this->error('Use apenas uma opcao: --prepare ou --delta.');

            return self::FAILURE;
        }

        if ($this->option('prepare')) {
            $code = $this->call('ftp:prepare', ['--force' => true]);
            if ($code !== self::SUCCESS) {
                return $code;
            }
        }

        if ($this->option('delta')) {
            $code = $this->call('ftp:delta', ['--force' => true]);
            if ($code !== self::SUCCESS) {
                return $code;
            }
            if (! $this->option('path') || $this->option('path') === 'ftp-deploy') {
                $this->input->setOption('path', 'ftp-deploy-delta');
            }
        }

        $destination = $this->resolveDestination();
        if (! $files->isDirectory($destination)) {
            $this->error("Pasta nao encontrada: {$destination}. Rode ftp:prepare --force (ou use --prepare).");

            return self::FAILURE;
        }

        $laravel = $destination.DIRECTORY_SEPARATOR.'laravel';
        $publicHtml = $destination.DIRECTORY_SEPARATOR.'public_html';

        if (! $files->isDirectory($laravel) && ! $files->isDirectory($publicHtml)) {
            $this->error('O pacote precisa ter laravel/ e/ou public_html/.');

            return self::FAILURE;
        }

        $concurrency = $this->resolveConcurrency();

        if (! $this->option('dry-run') && ! $this->runTests()) {
            return self::FAILURE;
        }

        try {
            $uploader = new FtpCurlUploader((array) config('deploy.ftp'));
            $uploader = $uploader->withConcurrency($concurrency);
            if (! $this->option('dry-run')) {
                $uploader->assertConfigured();
                $this->info('Testando conexao FTP...');
                $uploader->ping();
                $this->info('Conexao OK. remote_root='.$uploader->remoteRoot().' concurrency='.$uploader->concurrency());
                if (in_array($uploader->remoteRoot(), ['..', '/..'], true)) {
                    $this->line('Destino: um nivel acima do diretorio inicial do FTP (laravel/ ao lado de public_html/).');
                }
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $plan = $this->collectUploadPlan($files, $destination);
        if ($plan === []) {
            $this->warn('Nenhum arquivo para enviar.');

            return self::SUCCESS;
        }

        $this->info('Arquivos a enviar: '.count($plan).' (paralelismo: '.$concurrency.')');
        if ($this->option('dry-run')) {
            if (! $this->option('no-maintenance')) {
                $this->line('Manutencao: artisan down antes do envio e artisan up no fim.');
            }
            foreach (array_slice($plan, 0, 40) as $item) {
                $this->line('  '.$item['remote']);
            }
            if (count($plan) > 40) {
                $this->line('  ... +'.(count($plan) - 40).' arquivos');
            }

            return self::SUCCESS;
        }

        $maintenanceOn = false;
        $completed = false;
        $exitCode = self::SUCCESS;
        $progressPath = storage_path('app/'.DeployProgress::PUBLIC_PATH);
        $originalPlan = $plan;
        $lastProgressPublish = 0.0;
        $deployStartedAt = now()->toIso8601String();
        $uploadStartedAt = microtime(true);
        $this->clockStart = microtime(true);
        $this->clockStep = null;
        $this->stepDurations = [];

        try {
            // Sobe a view 503 antes do `artisan down` para a página já mostrar o andamento.
            [$plan, $bootstrapFailed] = $this->uploadMaintenanceBootstrap($uploader, $plan);
            $totalFiles = count($plan);

            $this->publishDeployProgress($uploader, $progressPath, 0, $totalFiles, 'starting', [
                'started_at' => $deployStartedAt,
                'activity' => 'Página de manutenção pronta · ativando modo offline…',
                'phase' => 'prepare',
                'eta_seconds' => 30,
            ]);

            if (! $this->option('no-maintenance')) {
                $this->publishDeployProgress($uploader, $progressPath, 0, $totalFiles, 'starting', [
                    'started_at' => $deployStartedAt,
                    'activity' => 'SSH: artisan down — entrando em manutenção…',
                    'phase' => 'prepare',
                    'eta_seconds' => 25,
                ]);
                $maintenanceOn = $this->enterMaintenance();
            }

            $this->publishDeployProgress($uploader, $progressPath, 0, $totalFiles, 'uploading', [
                'started_at' => $deployStartedAt,
                'activity' => $totalFiles > 0
                    ? "Iniciando envio de {$totalFiles} arquivos…"
                    : 'Nenhum arquivo restante para enviar',
                'phase' => 'upload',
            ]);

            $bar = $this->output->createProgressBar($totalFiles);
            $bar->start();
            $uploadStartedAt = microtime(true);

            $failed = $bootstrapFailed;
            if ($plan !== []) {
                $uploadFailed = $uploader->uploadMany(
                    $plan,
                    $concurrency,
                    function (int $done, int $total, ?string $remote = null) use (
                        $bar,
                        $uploader,
                        $progressPath,
                        &$lastProgressPublish,
                        $deployStartedAt,
                        &$uploadStartedAt,
                    ): void {
                        $bar->advance();

                        $now = microtime(true);
                        $shouldPublish = $done <= 5
                            || $done === $total
                            || ($now - $lastProgressPublish) >= 0.9;

                        if (! $shouldPublish) {
                            return;
                        }

                        $lastProgressPublish = $now;
                        $eta = DeployProgress::estimateEtaSeconds($done, $total, $uploadStartedAt);
                        $this->publishDeployProgress($uploader, $progressPath, $done, $total, 'uploading', [
                            'started_at' => $deployStartedAt,
                            'current_file' => $remote,
                            'activity' => "Enviando arquivo {$done} de {$total}",
                            'eta_seconds' => $eta,
                            'phase' => 'upload',
                        ]);
                    },
                );
                $failed = array_values(array_merge($failed, $uploadFailed));
            }

            $bar->finish();
            $this->newLine(2);

            if ($failed !== []) {
                $this->error('Falhas: '.count($failed).' / '.count($originalPlan));
                foreach (array_slice($failed, 0, 20) as $line) {
                    $this->line('  '.$line);
                }

                $exitCode = self::FAILURE;
                $this->publishDeployProgress(
                    $uploader,
                    $progressPath,
                    max(0, count($originalPlan) - count($failed)),
                    max($totalFiles, 1),
                    'uploading',
                    [
                        'started_at' => $deployStartedAt,
                        'message' => 'Envio parcial — tentaremos de novo no próximo deploy.',
                        'activity' => 'Falhas no FTP — veja o terminal do deploy',
                    ],
                );
            } else {
                $this->info('Upload concluido: '.count($originalPlan).' arquivos.');
                $this->publishDeployProgress($uploader, $progressPath, $totalFiles, $totalFiles, 'finishing', [
                    'started_at' => $deployStartedAt,
                    'activity' => 'Upload OK · preparando comandos no servidor…',
                    'eta_seconds' => 20,
                    'phase' => 'finish',
                ]);

                if ($this->option('remote') || $this->option('remote-migrate') || $this->option('remote-composer')) {
                    $exitCode = $this->runRemoteSteps($uploader, $progressPath, $totalFiles, $deployStartedAt);
                }

                if ($exitCode === self::SUCCESS && ! $this->option('remote') && ! $this->option('remote-migrate') && ! $this->option('remote-composer')) {
                    $sshPath = rtrim((string) config('deploy.ssh_path', 'domains/ccb.tinexus.com.br'), '/');
                    $phpCli = (string) config('deploy.php_cli', '/opt/alt/php85/usr/bin/php');
                    $this->line('No SSH (ou daqui: php artisan ssh:run optimize):');
                    $this->line('  cd ~/'.$sshPath.'/laravel');
                    $this->line('  '.$phpCli.' artisan migrate --force');
                    $this->line('  '.$phpCli.' artisan nexus:seed-catalog');
                    $this->line('  '.$phpCli.' artisan optimize:clear');
                    $this->line('  '.$phpCli.' artisan optimize');
                    $this->line('Atalho: php artisan deploy (so o que mudou, composer so se precisar, manutencao e optimize)');
                }

                if ($exitCode === self::SUCCESS) {
                    $this->publishDeployProgress($uploader, $progressPath, $totalFiles, $totalFiles, 'done', [
                        'started_at' => $deployStartedAt,
                        'activity' => 'Pronto · saindo da manutenção…',
                        'eta_seconds' => 0,
                        'phase' => 'live',
                    ]);
                }
            }
            $completed = $exitCode === self::SUCCESS;
        } finally {
            if ($maintenanceOn && $completed) {
                $this->leaveMaintenance();
            } elseif ($maintenanceOn) {
                // Envio ou passo remoto falhou: o site fica em manutencao em vez de mostrar uma versao quebrada.
                $this->error('O envio nao terminou. O site CONTINUA EM MANUTENCAO. Corrija e rode o deploy de novo (ou, se quiser reabrir mesmo assim: php artisan ssh:run up).');
            }
        }

        return $exitCode;
    }

    /**
     * Composer (só se o composer.lock mudou), migrate e optimize no servidor.
     */
    private function runRemoteSteps(FtpCurlUploader $uploader, string $progressPath, int $totalFiles, string $startedAt): int
    {
        $steps = [];

        if ($this->option('remote-composer')) {
            $steps[] = ['composer', 'SSH: composer install (só se o composer.lock mudou)'];
        }

        if ($this->option('remote') || $this->option('remote-migrate')) {
            $steps[] = ['migrate', 'SSH: php artisan migrate --force'];
            $steps[] = ['seed', 'SSH: nexus:seed-catalog (permissões; seeders de dados só se nunca rodaram)'];
        }

        $steps[] = ['optimize', 'SSH: artisan optimize'];

        $this->publishDeployProgress($uploader, $progressPath, $totalFiles, $totalFiles, 'finishing', [
            'started_at' => $startedAt,
            'activity' => 'Upload OK · preparando comandos no servidor…',
            'eta_seconds' => 20,
            'phase' => 'finish',
        ]);

        foreach ($steps as [$preset, $activity]) {
            $this->publishDeployProgress($uploader, $progressPath, $totalFiles, $totalFiles, 'finishing', [
                'started_at' => $startedAt,
                'activity' => $activity,
                'phase' => 'finish',
            ]);

            $code = $this->call('ssh:run', ['preset' => $preset]);
            if ($code !== self::SUCCESS) {
                return $code;
            }
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function publishDeployProgress(
        FtpCurlUploader $uploader,
        string $localPath,
        int $current,
        int $total,
        string $status,
        array $context = [],
    ): void {
        $now = microtime(true);
        if ($this->clockStart <= 0) {
            $this->clockStart = $now;
        }

        $step = DeployProgress::statusToStep($status);
        if ($step !== $this->clockStep) {
            if ($this->clockStep !== null) {
                $this->stepDurations[$this->clockStep] = (int) round(($now - $this->clockStepStart) * 1000);
            }
            $this->clockStep = $step;
            $this->clockStepStart = $now;
        }

        $currentFile = is_string($context['current_file'] ?? null) ? $context['current_file'] : null;
        unset($context['current_file']);

        $context += [
            'elapsed_ms' => (int) round(($now - $this->clockStart) * 1000),
            'step_started_ms' => (int) round(($this->clockStepStart - $this->clockStart) * 1000),
            'step_durations' => ($this->testsDurationMs !== null ? ['tests' => $this->testsDurationMs] : []) + $this->stepDurations,
            'tests' => $this->tests,
        ];

        try {
            DeployProgress::write($localPath, $current, $total, $status, $context);
            $uploader->uploadFile($localPath, DeployProgress::REMOTE_PATH);

            $detailPath = storage_path('app/'.DeployProgress::DETAIL_PATH);
            file_put_contents($detailPath, DeployProgress::encode(DeployProgress::detail($currentFile)));
            $uploader->uploadFile($detailPath, DeployProgress::DETAIL_REMOTE_PATH);
        } catch (Throwable $e) {
            $this->warn('Nao foi possivel publicar o progresso na pagina de manutencao: '.$e->getMessage());
        }
    }

    /**
     * Envia a view 503 + dependências antes do `artisan down`.
     *
     * @param  list<array{local: string, remote: string}>  $plan
     * @return array{0: list<array{local: string, remote: string}>, 1: list<string>}
     */
    private function uploadMaintenanceBootstrap(FtpCurlUploader $uploader, array $plan): array
    {
        $priority = [
            'laravel/app/Support/DeployProgress.php',
            'laravel/resources/views/errors/503.blade.php',
        ];

        $bootstrap = [];
        $rest = [];
        $seen = [];

        foreach ($plan as $item) {
            $remote = $item['remote'];
            if (in_array($remote, $priority, true)) {
                $bootstrap[$remote] = $item;
                $seen[$remote] = true;
            } else {
                $rest[] = $item;
            }
        }

        $deployProgressLocal = base_path('app/Support/DeployProgress.php');
        if (! isset($seen['laravel/app/Support/DeployProgress.php']) && is_file($deployProgressLocal)) {
            $bootstrap['laravel/app/Support/DeployProgress.php'] = [
                'local' => $deployProgressLocal,
                'remote' => 'laravel/app/Support/DeployProgress.php',
            ];
        }

        $maintenanceViewLocal = base_path('resources/views/errors/503.blade.php');
        if (! isset($seen['laravel/resources/views/errors/503.blade.php']) && is_file($maintenanceViewLocal)) {
            $bootstrap['laravel/resources/views/errors/503.blade.php'] = [
                'local' => $maintenanceViewLocal,
                'remote' => 'laravel/resources/views/errors/503.blade.php',
            ];
        }

        $ordered = [];
        foreach ($priority as $remote) {
            if (isset($bootstrap[$remote])) {
                $ordered[] = $bootstrap[$remote];
            }
        }

        if ($ordered === []) {
            return [$plan, []];
        }

        $this->info('Enviando pagina de manutencao + DeployProgress antes do artisan down...');
        $failed = $uploader->uploadMany($ordered, 1);

        return [$rest, $failed];
    }

    /**
     * Roda a suite antes de tocar no servidor: se falhar, nada e enviado e o site nao entra em manutencao.
     */
    /**
     * O processo filho herda o ambiente deste comando (APP_ENV, DB_* do .env local). Sem limpar,
     * o phpunit.xml não sobrepõe e o RefreshDatabase apaga o banco local de verdade.
     *
     * @return array<string, string|false>
     */
    public static function testEnvironment(): array
    {
        $env = [];
        $dotenv = base_path('.env');
        if (is_file($dotenv)) {
            foreach (array_keys(Dotenv::parse((string) file_get_contents($dotenv))) as $key) {
                $env[$key] = false;
            }
        }

        return array_merge($env, [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'CACHE_DRIVER' => 'array',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
        ]);
    }

    private function runTests(): bool
    {
        if ($this->option('skip-tests')) {
            $this->warn('Testes NAO rodados (--skip-tests).');
            $this->tests = ['skipped' => true];

            return true;
        }

        $fingerprint = self::testFingerprint();
        $passedFile = self::testsPassedPath();
        $previous = is_file($passedFile) ? json_decode((string) file_get_contents($passedFile), true) : null;

        if (! $this->option('force-tests') && is_array($previous) && ($previous['fingerprint'] ?? null) === $fingerprint) {
            $this->tests = ['passed' => $previous['passed'] ?? null, 'cached' => true];
            $this->info('Testes OK (código igual ao da última suíte aprovada em '.($previous['at'] ?? '?').'; use --force-tests para rodar de novo).');

            return true;
        }

        $this->info('Rodando os testes antes de publicar (php artisan test)...');
        $started = microtime(true);
        $result = Process::forever()->path(base_path())->env(self::testEnvironment())->run([PHP_BINARY, 'artisan', 'test']);
        $this->testsDurationMs = (int) round((microtime(true) - $started) * 1000);
        $output = (string) preg_replace('/\e\[[\d;]*m/', '', $result->output()."\n".$result->errorOutput());

        if ($result->failed()) {
            $log = storage_path('logs/deploy-tests.log');
            File::ensureDirectoryExists(dirname($log));
            File::put($log, $output);
            $this->error('Testes falharam: nada foi enviado e o site nao entrou em manutencao.');
            $this->line('  Saida completa dos testes: '.$log);
            $failures = array_values(array_filter(
                preg_split('/\R/', $output) ?: [],
                fn (string $line) => preg_match('/⨯|FAIL|Tests:|Failed asserting|Error/u', $line) === 1,
            ));
            foreach (array_slice($failures, 0, 30) as $line) {
                $this->line('  '.trim($line));
            }

            return false;
        }

        $passed = preg_match('/Tests:\s+(\d+)\s+passed/', $output, $m) ? (int) $m[1] : null;
        $this->tests = ['passed' => $passed];
        $this->info('Testes OK'.($passed !== null ? ": {$passed} aprovados" : '').' em '.DeployProgress::formatDuration((int) round($this->testsDurationMs / 1000)).'.');

        File::ensureDirectoryExists(dirname($passedFile));
        File::put($passedFile, (string) json_encode(['fingerprint' => $fingerprint, 'passed' => $passed, 'at' => now()->format('Y-m-d H:i')]));

        return true;
    }

    /**
     * Hash de tudo que muda o resultado da suíte: código, testes e dependências.
     */
    public static function testFingerprint(): string
    {
        $hashes = [];

        foreach (['app', 'bootstrap/app.php', 'config', 'database', 'lang', 'resources', 'routes', 'tests', 'composer.lock', 'phpunit.xml'] as $entry) {
            $path = base_path($entry);
            if (is_file($path)) {
                $hashes[$entry] = hash_file('sha256', $path);

                continue;
            }
            if (! is_dir($path)) {
                continue;
            }
            foreach (File::allFiles($path) as $file) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(base_path()) + 1));
                $hashes[$relative] = hash_file('sha256', $file->getPathname());
            }
        }

        ksort($hashes);

        return hash('sha256', (string) json_encode($hashes));
    }

    public static function testsPassedPath(): string
    {
        $dir = (string) config('deploy.state_path', '');

        return $dir === '' ? storage_path('framework/deploy-tests-passed.json') : rtrim($dir, '\\/').DIRECTORY_SEPARATOR.'deploy-tests-passed.json';
    }

    private function enterMaintenance(): bool
    {
        $this->info('Colocando o site em manutencao (artisan down)...');
        $code = $this->call('ssh:run', ['preset' => 'down']);

        if ($code !== self::SUCCESS) {
            $this->warn('Nao foi possivel ativar manutencao via SSH. O upload continua — confira o site depois.');

            return false;
        }

        $this->info('Site em manutencao.');

        return true;
    }

    private function leaveMaintenance(): void
    {
        $this->info('Tirando o site de manutencao (artisan up)...');
        $code = $this->call('ssh:run', ['preset' => 'up']);

        if ($code !== self::SUCCESS) {
            $this->error('Falha ao sair de manutencao. Rode: php artisan ssh:run up');

            return;
        }

        $this->info('Site no ar novamente.');
    }

    private function resolveConcurrency(): int
    {
        $option = $this->option('concurrency');
        if ($option !== null && $option !== '') {
            return max(1, min(16, (int) $option));
        }

        return max(1, min(16, (int) config('deploy.ftp.concurrency', 8)));
    }

    /**
     * @return list<array{local: string, remote: string}>
     */
    private function collectUploadPlan(Filesystem $files, string $destination): array
    {
        $only = trim((string) $this->option('only'));
        $only = $only !== '' ? str_replace('\\', '/', ltrim($only, '/')) : null;
        $skipVendor = (bool) $this->option('skip-vendor') || (bool) $this->option('remote-composer');
        $plan = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($destination, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY,
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }

            $absolute = $file->getPathname();
            $relative = str_replace('\\', '/', substr($absolute, strlen($destination) + 1));

            if ($relative === 'LEIA-ME.txt' || $relative === DeployProgress::REMOTE_PATH) {
                continue;
            }

            // O .env do servidor e dono do servidor: o do pacote e so um template (SQLite/local)
            // e sobrescreve-lo derrubaria producao (BD, APP_KEY, prefixos de sessao/cache).
            if ($relative === 'laravel/.env') {
                continue;
            }

            if (! str_starts_with($relative, 'laravel/') && ! str_starts_with($relative, 'public_html/')) {
                continue;
            }

            if ($skipVendor && str_starts_with($relative, 'laravel/vendor/')) {
                continue;
            }

            if ($only !== null && $relative !== $only && ! str_starts_with($relative, rtrim($only, '/').'/')) {
                continue;
            }

            $plan[] = [
                'local' => $absolute,
                'remote' => $relative,
            ];
        }

        // public_html primeiro (site fica no ar), depois laravel/ (app), vendor por ultimo.
        usort($plan, function (array $a, array $b): int {
            $rank = function (string $remote): int {
                if (str_starts_with($remote, 'public_html/')) {
                    return 0;
                }
                if (str_starts_with($remote, 'laravel/vendor/')) {
                    return 2;
                }
                if (str_starts_with($remote, 'laravel/')) {
                    return 1;
                }

                return 3;
            };

            $ra = $rank($a['remote']);
            $rb = $rank($b['remote']);
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }

            return strcmp($a['remote'], $b['remote']);
        });

        return $plan;
    }

    private function resolveDestination(): string
    {
        $path = (string) $this->option('path');

        if ($this->isAbsolutePath($path)) {
            return rtrim($path, '\\/');
        }

        return base_path($path);
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || (bool) preg_match('/^[A-Za-z]:[\\\\\\/]/', $path);
    }
}
