<?php

namespace App\Services\Maintenance;

use Illuminate\Support\Facades\File;
use SplFileInfo;

/**
 * Limpeza diária do que a aplicação deixa em disco e não apaga sozinha.
 * Planilhas de importação, activity log e backups têm comandos próprios.
 */
class StoragePruner
{
    /**
     * @return array<string, array{files: int, bytes: int}>
     */
    public function prune(bool $dryRun = false): array
    {
        $tempCutoff = now()->subHours(max(1, (int) config('nexus.storage_prune.temp_hours', 24)))->getTimestamp();
        $pdfCutoff = now()->subDays(max(1, (int) config('nexus.storage_prune.pdf_cache_days', 30)))->getTimestamp();
        $logCutoff = now()->subDays(max(1, (int) config('nexus.storage_prune.log_days', 14)))->getTimestamp();

        return [
            'livewire-tmp' => $this->olderThan(storage_path('app/'.config('livewire.temporary_file_upload.directory', 'livewire-tmp')), $tempCutoff, $dryRun),
            'app/tmp' => $this->olderThan(storage_path('app/tmp'), $tempCutoff, $dryRun),
            'backup-temp' => $this->olderThan(storage_path('app/backup-temp'), $tempCutoff, $dryRun),
            'baptism-list-pdf' => $this->olderThan(storage_path('app/baptism-list-pdf'), $pdfCutoff, $dryRun),
            'logs' => $this->olderThan(storage_path('logs'), $logCutoff, $dryRun, '*.log'),
            'cache' => $this->expiredCache($dryRun),
            'sessions' => $this->expiredSessions($dryRun),
        ];
    }

    /**
     * @return array{files: int, bytes: int}
     */
    private function olderThan(string $dir, int $cutoff, bool $dryRun, string $pattern = '*'): array
    {
        $result = ['files' => 0, 'bytes' => 0];
        if (! is_dir($dir)) {
            return $result;
        }

        foreach (glob($dir.DIRECTORY_SEPARATOR.$pattern, GLOB_NOSORT) ?: [] as $path) {
            if (basename($path) === '.gitignore' || @filemtime($path) >= $cutoff) {
                continue;
            }
            if (is_dir($path)) {
                $files = File::allFiles($path, true);
                $result['files'] += count($files);
                $result['bytes'] += array_sum(array_map(fn (SplFileInfo $f) => (int) $f->getSize(), $files));
                $dryRun || File::deleteDirectory($path);

                continue;
            }
            $result['files']++;
            $result['bytes'] += (int) @filesize($path);
            $dryRun || @unlink($path);
        }

        return $result;
    }

    /**
     * O FileStore só apaga uma entrada vencida quando alguém a lê de novo.
     * Os 10 primeiros bytes de cada arquivo são o timestamp de expiração.
     *
     * @return array{files: int, bytes: int}
     */
    private function expiredCache(bool $dryRun): array
    {
        $result = ['files' => 0, 'bytes' => 0];
        $dir = (string) config('cache.stores.file.path');
        if ($dir === '' || ! is_dir($dir)) {
            return $result;
        }

        $now = time();
        foreach (File::allFiles($dir, true) as $file) {
            $head = @file_get_contents($file->getPathname(), false, null, 0, 10);
            if (! is_string($head) || ! ctype_digit($head) || (int) $head >= $now) {
                continue;
            }
            $result['files']++;
            $result['bytes'] += (int) $file->getSize();
            $dryRun || @unlink($file->getPathname());
        }

        if (! $dryRun) {
            foreach (File::directories($dir) as $sub) {
                $this->removeEmptyDirectories($sub);
            }
        }

        return $result;
    }

    /**
     * O GC de sessão depende da loteria em requisições; aqui fica garantido uma vez por dia.
     *
     * @return array{files: int, bytes: int}
     */
    private function expiredSessions(bool $dryRun): array
    {
        if (config('session.driver') !== 'file') {
            return ['files' => 0, 'bytes' => 0];
        }

        $lifetimeMinutes = max(1, (int) config('session.lifetime', 120));

        return $this->olderThan((string) config('session.files'), now()->subMinutes($lifetimeMinutes)->getTimestamp(), $dryRun);
    }

    private function removeEmptyDirectories(string $dir): void
    {
        foreach (File::directories($dir) as $sub) {
            $this->removeEmptyDirectories($sub);
        }
        if (File::isEmptyDirectory($dir)) {
            @rmdir($dir);
        }
    }
}
