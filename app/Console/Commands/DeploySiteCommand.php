<?php

namespace App\Console\Commands;

use App\Support\FtpDeployLayout;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

#[Signature('deploy
    {--full : Envia o pacote completo de código (sem vendor no pacote). NUNCA apaga a BD nem envia o .env}
    {--no-build : Nao roda npm run build (nada mudou em CSS/JS)}
    {--no-maintenance : Nao coloca o site em manutencao durante o envio}
    {--migrate : Forca migrate --force (só cria/altera schema; nunca fresh/wipe)}
    {--dry-run : Mostra o que seria enviado, sem enviar}
    {--yes : Mantido por compatibilidade (o deploy nao pergunta mais)}
    {--skip-tests : Publica sem rodar a suite de testes antes (so emergencia)}
    {--force-tests : Roda a suite mesmo se o codigo nao mudou desde a ultima aprovada}
    {--build : Forca npm run build mesmo com o build atualizado}
    {--with-uploads : Envia tambem os uploads locais (storage/app/public), sobrescrevendo os do servidor}
')]
#[Description('Publica o site (FTP+SSH). Nunca zera a base: só migrate --force (aditivo), permissões (seeders de dados só na primeira vez) e optimize. O .env do servidor nunca é enviado.')]
class DeploySiteCommand extends Command
{
    private const DELTA_PATH = 'ftp-deploy-delta';

    private const FULL_PATH = 'ftp-deploy';

    public function handle(Filesystem $files): int
    {
        if ($this->option('with-uploads')) {
            config(['deploy.include_uploads' => true]);
        }

        $full = (bool) $this->option('full') || ! is_file(FtpDeployLayout::manifestPath());

        if ($full && ! $this->option('full')) {
            $this->warn('Sem registro de envio anterior: vai o pacote completo de código (só desta vez).');
        }

        $this->line('Dados protegidos: sem migrate:fresh/wipe, sem enviar o .env'.(FtpDeployLayout::includesUploads() ? '.' : ' e sem sobrescrever uploads do servidor.'));

        if (! $this->option('no-build') && ! $this->build()) {
            return self::FAILURE;
        }

        $backup = $this->backupMarkers($files);

        $this->info($full ? '2/3 Pacote completo (sem vendor)' : '2/3 Pacote so com o que mudou');

        if ($full) {
            $path = self::packagePath(self::FULL_PATH);
            $code = $this->callSilently('ftp:prepare', ['--path' => $path, '--skip-composer' => true, '--force' => true]);
        } else {
            $path = self::packagePath(self::DELTA_PATH);
            $files->deleteDirectory($path); // evita reenviar sobra de um pacote anterior
            $code = $this->callSilently('ftp:delta', ['--path' => $path, '--force' => true, '--from-manifest' => true]);
        }

        if ($code !== self::SUCCESS) {
            $this->restoreMarkers($files, $backup);
            $this->error('Falha ao montar o pacote. Rode "php artisan '.($full ? 'ftp:prepare --force' : 'ftp:delta --force --from-manifest').'" para ver o detalhe.');

            return $code;
        }

        if (! $full && ! $files->isDirectory($path)) {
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

        foreach (['skip-tests', 'force-tests'] as $flag) {
            if ($this->option($flag)) {
                $options['--'.$flag] = true;
            }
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
        if (! $this->option('build') && self::buildIsFresh()) {
            $this->info('1/3 Build já atualizado (CSS/JS/views sem mudança); use --build para forçar.');

            return true;
        }

        $this->info('1/3 npm run build');
        $build = Process::forever()->path(base_path())->run('npm run build');

        if ($build->failed()) {
            $this->error('npm run build falhou.');
            $this->line($build->errorOutput() ?: $build->output());

            return false;
        }

        return true;
    }

    private static function packagePath(string $name): string
    {
        $dir = (string) config('deploy.state_path', '');

        return $dir === '' ? base_path($name) : rtrim($dir, '\\/').DIRECTORY_SEPARATOR.$name;
    }

    /**
     * O build vale se o manifest do Vite é mais novo que tudo que o Tailwind/Vite lê.
     */
    public static function buildIsFresh(): bool
    {
        $manifest = public_path('build/manifest.json');
        if (! is_file($manifest)) {
            return false;
        }

        $builtAt = (int) filemtime($manifest);

        foreach (['resources', 'app/Livewire', 'package.json', 'package-lock.json', 'vite.config.js', 'tailwind.config.js', 'postcss.config.js'] as $entry) {
            $path = base_path($entry);
            if (is_file($path)) {
                if (filemtime($path) > $builtAt) {
                    return false;
                }

                continue;
            }
            if (! is_dir($path)) {
                continue;
            }
            foreach (File::allFiles($path) as $file) {
                if ($file->getMTime() > $builtAt) {
                    return false;
                }
            }
        }

        return true;
    }

    private function hasNewMigrations(Filesystem $files, string $path): bool
    {
        $directory = $path.'/laravel/database/migrations';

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
        // Sem registro anterior, o pacote recém-montado não pode passar por "já enviado".
        foreach (['marker' => FtpDeployLayout::markerPath(), 'manifest' => FtpDeployLayout::manifestPath()] as $key => $path) {
            if ($backup[$key] !== null) {
                $files->put($path, $backup[$key]);
            } else {
                $files->delete($path);
            }
        }
    }
}
