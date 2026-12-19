<?php

namespace App\Support;

final class DeployProgress
{
    public const PUBLIC_PATH = 'deploy-progress.json';

    public const REMOTE_PATH = 'public_html/deploy-progress.json';

    /** Nome do arquivo em envio: fora do public_html, só para super-admin logado. */
    public const DETAIL_PATH = 'deploy-progress-detail.json';

    public const DETAIL_REMOTE_PATH = 'laravel/storage/app/deploy-progress-detail.json';

    /**
     * @return list<array{id: string, label: string, hint: string}>
     */
    public static function stepDefinitions(): array
    {
        return [
            [
                'id' => 'tests',
                'label' => 'Testes',
                'hint' => 'Suíte automática antes de publicar',
            ],
            [
                'id' => 'prepare',
                'label' => 'Preparando',
                'hint' => 'Manutenção e página de status',
            ],
            [
                'id' => 'upload',
                'label' => 'Enviando arquivos',
                'hint' => 'Upload FTP do pacote',
            ],
            [
                'id' => 'finish',
                'label' => 'Finalizando',
                'hint' => 'Migrate / optimize no servidor',
            ],
            [
                'id' => 'live',
                'label' => 'No ar',
                'hint' => 'Site liberado de novo',
            ],
        ];
    }

    /**
     * @param  array{
     *     message?: string|null,
     *     activity?: string|null,
     *     current_file?: string|null,
     *     eta_seconds?: int|null,
     *     started_at?: string|null,
     *     phase?: string|null,
     *     elapsed_ms?: int|null,
     *     step_started_ms?: int|null,
     *     step_durations?: array<string, int>,
     *     tests?: array{passed?: int|null, skipped?: bool}|null
     * }  $context
     * @return array<string, mixed>
     */
    public static function payload(int $current, int $total, string $status = 'uploading', array $context = []): array
    {
        $total = max(0, $total);
        $current = max(0, min($current, max($total, 0)));
        $percent = $total > 0 ? (int) round(($current / $total) * 100) : ($status === 'done' ? 100 : 0);
        $remaining = max(0, $total - $current);
        $step = self::statusToStep($status);
        $activity = isset($context['activity']) && is_string($context['activity']) && $context['activity'] !== ''
            ? $context['activity']
            : self::defaultActivity($status, $current, $total);
        $etaSeconds = array_key_exists('eta_seconds', $context) ? $context['eta_seconds'] : null;
        if ($etaSeconds !== null) {
            $etaSeconds = max(0, (int) $etaSeconds);
        }
        $message = isset($context['message']) && is_string($context['message']) && $context['message'] !== ''
            ? $context['message']
            : self::defaultMessage($status, $current, $total, $remaining, $etaSeconds);

        $elapsedMs = isset($context['elapsed_ms']) ? max(0, (int) $context['elapsed_ms']) : null;
        $stepStartedMs = isset($context['step_started_ms']) ? max(0, (int) $context['step_started_ms']) : null;
        $durations = [];
        foreach ((array) ($context['step_durations'] ?? []) as $id => $ms) {
            if (is_string($id) && is_numeric($ms)) {
                $durations[$id] = max(0, (int) $ms);
            }
        }

        $tests = is_array($context['tests'] ?? null) ? $context['tests'] : null;
        $steps = self::stepsFor($status, $current, $total, $remaining, $percent, $activity, $etaSeconds, $tests);
        foreach ($steps as $i => $s) {
            $steps[$i]['duration_ms'] = $durations[$s['id']] ?? null;
        }

        return [
            'current' => $current,
            'total' => $total,
            'remaining' => $remaining,
            'percent' => $percent,
            'status' => $status,
            'step' => $step,
            'phase' => is_string($context['phase'] ?? null) ? $context['phase'] : $step,
            'meter' => self::meter($current, $total, $percent),
            'message' => $message,
            'activity' => $activity,
            'eta_seconds' => $etaSeconds,
            'eta_label' => self::etaLabel($etaSeconds, $status),
            'started_at' => is_string($context['started_at'] ?? null) ? $context['started_at'] : null,
            'steps' => $steps,
            'elapsed_ms' => $elapsedMs,
            'step_elapsed_ms' => $elapsedMs !== null && $stepStartedMs !== null ? max(0, $elapsedMs - $stepStartedMs) : null,
            'step_durations_ms' => $durations,
            'updated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array{current_file: string|null, updated_at: string}
     */
    public static function detail(?string $currentFile): array
    {
        return [
            'current_file' => self::shortPath($currentFile),
            'updated_at' => now()->toIso8601String(),
        ];
    }

    public static function meter(int $current, int $total, ?int $percent = null, int $width = 24): string
    {
        $total = max(0, $total);
        $current = max(0, min($current, max($total, 0)));
        $percent ??= ($total > 0 ? (int) round(($current / $total) * 100) : 0);
        $percent = max(0, min(100, $percent));

        $filled = (int) round(($percent / 100) * $width);
        $bar = '';
        for ($i = 0; $i < $width; $i++) {
            if ($i < $filled - 1) {
                $bar .= '=';
            } elseif ($i === $filled - 1 && $percent < 100) {
                $bar .= '>';
            } elseif ($i < $filled) {
                $bar .= '=';
            } else {
                $bar .= '-';
            }
        }

        return sprintf('%d/%d [%s]  %d%%', $current, $total, $bar, $percent);
    }

    public static function estimateEtaSeconds(int $done, int $total, float $startedAt): ?int
    {
        if ($done < 1 || $total <= $done) {
            return $done >= $total && $total > 0 ? 0 : null;
        }

        $elapsed = max(0.001, microtime(true) - $startedAt);
        $rate = $done / $elapsed;
        if ($rate <= 0) {
            return null;
        }

        return (int) max(1, round(($total - $done) / $rate));
    }

    public static function encode(array $payload): string
    {
        return json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function write(string $absolutePath, int $current, int $total, string $status = 'uploading', array $context = []): array
    {
        $payload = self::payload($current, $total, $status, $context);
        $dir = dirname($absolutePath);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($absolutePath, self::encode($payload));

        return $payload;
    }

    public static function statusToStep(string $status): string
    {
        return match ($status) {
            'starting' => 'prepare',
            'uploading' => 'upload',
            'finishing' => 'finish',
            'done' => 'live',
            default => 'upload',
        };
    }

    /**
     * @return list<array{id: string, label: string, hint: string, state: string, detail: string|null}>
     */
    public static function stepsFor(
        string $status,
        int $current,
        int $total,
        int $remaining,
        int $percent,
        ?string $activity = null,
        ?int $etaSeconds = null,
        ?array $tests = null,
    ): array {
        $active = self::statusToStep($status);
        $order = ['tests', 'prepare', 'upload', 'finish', 'live'];
        $activeIndex = array_search($active, $order, true);
        if ($activeIndex === false) {
            $activeIndex = 2;
        }

        $out = [];
        foreach (self::stepDefinitions() as $index => $def) {
            if ($index < $activeIndex) {
                $state = 'done';
            } elseif ($index === $activeIndex) {
                $state = $status === 'done' ? 'done' : 'active';
            } else {
                $state = 'pending';
            }

            $detail = null;
            if ($def['id'] === 'tests') {
                if (! empty($tests['skipped'])) {
                    $detail = 'Não corridos neste deploy';
                } elseif (isset($tests['passed'])) {
                    $detail = ((int) $tests['passed']).' testes aprovados';
                }
            } elseif ($def['id'] === 'prepare') {
                if ($state === 'active') {
                    $detail = $activity ?: 'Estimativa: 15–40s';
                } elseif ($state === 'done') {
                    $detail = 'Manutenção ativa';
                }
            } elseif ($def['id'] === 'upload') {
                if ($state === 'active') {
                    $parts = [];
                    if ($total > 0) {
                        $parts[] = "{$current}/{$total}";
                        $parts[] = "faltam {$remaining}";
                        $parts[] = "{$percent}%";
                    }
                    if ($etaSeconds !== null) {
                        $parts[] = 'ETA '.self::formatDuration($etaSeconds);
                    }
                    $detail = $parts !== [] ? implode(' · ', $parts) : ($activity ?: 'Enviando…');
                } elseif ($state === 'done') {
                    $detail = $total > 0 ? "{$total} arquivos enviados" : 'Envio concluído';
                }
            } elseif ($def['id'] === 'finish' && $state === 'active') {
                $detail = $activity ?: 'Rodando comandos no servidor';
            } elseif ($def['id'] === 'live' && $state === 'done') {
                $detail = 'Pronto para acessar';
            }

            $out[] = [
                'id' => $def['id'],
                'label' => $def['label'],
                'hint' => $def['hint'],
                'state' => $state,
                'detail' => $detail,
            ];
        }

        return $out;
    }

    public static function shortPath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#^(laravel|public_html)/#', '', $path) ?: $path;
        if (strlen($path) <= 64) {
            return $path;
        }

        return '…'.substr($path, -61);
    }

    public static function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        if ($seconds < 60) {
            return $seconds.'s';
        }

        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;
        if ($minutes < 60) {
            return $rest > 0 ? "{$minutes}m {$rest}s" : "{$minutes}m";
        }

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return $mins > 0 ? "{$hours}h {$mins}m" : "{$hours}h";
    }

    public static function etaLabel(?int $etaSeconds, string $status): ?string
    {
        if ($status === 'done') {
            return 'Concluído';
        }
        if ($status === 'starting') {
            return 'Estimativa: 15–40s';
        }
        if ($etaSeconds === null) {
            return $status === 'uploading' ? 'Calculando estimativa…' : null;
        }
        if ($etaSeconds <= 0) {
            return 'Quase lá';
        }

        return 'Faltam cerca de '.self::formatDuration($etaSeconds);
    }

    private static function defaultActivity(string $status, int $current, int $total): string
    {
        return match ($status) {
            'starting' => 'Preparando manutenção e status…',
            'uploading' => $total > 0 ? "Enviando arquivo {$current} de {$total}" : 'Iniciando envio…',
            'finishing' => 'Finalizando no servidor…',
            'done' => 'Deploy concluído',
            default => 'Atualizando o site…',
        };
    }

    private static function defaultMessage(string $status, int $current, int $total, int $remaining, ?int $etaSeconds): string
    {
        $eta = self::etaLabel($etaSeconds, $status);

        return match ($status) {
            'starting' => 'Preparando a atualização — '.$eta,
            'uploading' => $total > 0
                ? "Enviando — faltam {$remaining} de {$total}".($eta ? " · {$eta}" : '')
                : 'Enviando arquivos…',
            'finishing' => 'Finalizando no servidor…',
            'done' => 'Atualização concluída. O site volta em instantes.',
            default => 'Estamos atualizando o site.',
        };
    }
}
