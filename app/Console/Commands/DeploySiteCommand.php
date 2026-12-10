<?php

namespace App\Console\Commands;

use App\Support\FtpDeployLayout;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;

#[Signature('deploy
    {--full : Envia o pacote completo de código (sem vendor no pacote). NUNCA apaga a BD nem envia o .env}
    {--no-build : Nao roda npm run build (nada mudou em CSS/JS)}
    {--no-maintenance : Nao coloca o site em manutencao durante o envio}
    {--migrate : Forca migrate --force (só cria/altera schema; nunca fresh/wipe)}
    {--dry-run : Mostra o que seria enviado, sem enviar}
    {--yes : Nao pergunta (uso com --full)}
')]
#[Description('Publica o site (FTP+SSH). Nunca zera a base: só migrate --force (aditivo), seed de catálogo e optimize. O .env do servidor nunca é enviado.')]
class DeploySiteCommand extends Command
{
    private const DELTA_PATH = 'ftp-deploy-delta';

    private const FULL_PATH = 'ftp-deploy';

    public function handle(Filesystem $files): int
    {
        $full = (bool) $this->option('full') || ! is_file(FtpDeployLayout::manifestPath());

        if ($full && ! $this->option('full')) {
            $this->warn('Sem registro de envio anterior: vai o pacote completo de código.');
        }

        $this->line('Protecção de dados: o deploy NÃO corre migrate:fresh / wipe / refresh.');
        $this->line('Migrate (se houver) só adiciona tabelas/colunas. O .env de produção não é enviado.');

        if ($full && ! $this->option('dry-run') && ! $this->option('yes')
            && ! $this->confirm('Enviar pacote completo de código (sem apagar a BD, sem tocar no .env do servidor)?', false)) {
            return self::FAILURE;
        }

        if (! $this->option('no-build') && ! $this->build()) {
            return self::FAILURE;
        }

        $backup = $this->backupMarkers($files);

        $this->info($full ? '2/3 Pacote completo (sem vendor)' : '2/3 Pacote so com o que mudou');

        if ($full) {
            $path = self::FULL_PATH;
            $code = $this->call('ftp:prepare', ['--path' => $path, '--skip-composer' => true, '--force' => true]);
        } else {
            $path = self::DELTA_PATH;
            $files->deleteDirectory(base_path($path)); // evita reenviar sobra de um pacote anterior
            $code = $this->call('ftp:delta', ['--path' => $path, '--force' => true, '--from-manifest' => true]);
        }

        if ($code !== self::SUCCESS) {
            $this->restoreMarkers($files, $backup);

            return $code;
        }

        if (! $full && ! $files->isDirectory(base_path($path))) {
            $this->info('Nada mudou desde o ultimo envio. Nada a publicar.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->call('ftp:push', ['--path' => $path, '--dry-run' => true, '--no-maintenance' => (bool) $this->option('no-maintenance')]);
            $this->restoreMarkers($files, $backup);
            $this->comment('Simulacao: nada foi enviado e o registro de envio foi mantido.');

            return self::SUCCESS;
        }

        $options = ['--path' => $path, '--remote-composer' => true];

        if ($this->option('no-maintenance')) {
            $options['--no-maintenance'] = true;
        }

        if ($this->option('migrate') || $full || $this->hasNewMigrations($files, $path)) {
            $options['--remote-migrate'] = true;
        }

        $this->info('3/3 Envio e servidor'.(isset($options['--remote-migrate']) ? ' (com migrate)' : ''));
        $code = $this->call('ftp:push', $options);

        if ($code !== self::SUCCESS) {
            // O registro so vale se o envio deu certo: assim o proximo deploy reenvia o que falhou.
            $this->restoreMarkers($files, $backup);
            $this->error('Deploy nao concluido. O proximo "php artisan deploy" reenvia o que faltou.');

            return $code;
        }

        $this->info('Deploy concluido.');

        return self::SUCCESS;
    }

    private function build(): bool
    {
        $this->info('1/3 npm run build');
        $build = Process::forever()->path(base_path())->run('npm run build');

        if ($build->failed()) {
            $this->error('npm run build falhou.');
            $this->line($build->errorOutput() ?: $build->output());

            return false;
        }

        return true;
    }

    private function hasNewMigrations(Filesystem $files, string $path): bool
    {
        $directory = base_path($path.'/laravel/database/migrations');

        return $files->isDirectory($directory) && $files->glob($directory.'/*.php') !== [];
    }

    /**
     * @return array{marker: ?string, manifest: ?string}
     */
    private function backupMarkers(Filesystem $files): array
    {
        return [
            'marker' => $files->exists(FtpDeployLayout::markerPath()) ? $files->get(FtpDeployLayout::markerPath()) : null,
            'manifest' => $files->exists(FtpDeployLayout::manifestPath()) ? $files->get(FtpDeployLayout::manifestPath()) : null,
        ];
    }

    /**
     * @param  array{marker: ?string, manifest: ?string}  $backup
     */
    private function restoreMarkers(Filesystem $files, array $backup): void
    {
        foreach (['marker' => FtpDeployLayout::markerPath(), 'manifest' => FtpDeployLayout::manifestPath()] as $key => $path) {
            if ($backup[$key] !== null) {
                $files->put($path, $backup[$key]);
            }
        }
    }
}
