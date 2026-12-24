<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Listas em revisão (rascunho, última revisão da data) acompanham a agenda: quando um evento do
 * boletim muda, é cancelado ou removido, a lista é gerada de novo. Listas aprovadas não mudam.
 * Corre uma vez por pedido, depois da resposta (ou do commit, na consola).
 */
class BaptismListAutoSync
{
    /** @var array<int, array{event_id: int, title: string, user_id: int|null}> */
    private array $pending = [];

    public function __construct(private BaptismListReportBuilder $builder) {}

    public function eventChanged(Event $event): void
    {
        $included = (bool) $event->include_on_baptism_list || (bool) $event->getOriginal('include_on_baptism_list');
        if (! $included) {
            return;
        }

        $first = $this->pending === [];
        foreach (array_unique(array_filter([(int) $event->regional_id, (int) $event->getOriginal('regional_id')])) as $regionalId) {
            $this->pending[$regionalId] ??= [
                'event_id' => (int) $event->id,
                'title' => (string) $event->title,
                'user_id' => auth()->id(),
            ];
        }

        if ($first && $this->pending !== []) {
            if (app()->runningInConsole()) {
                DB::afterCommit(fn () => $this->flush());
            } else {
                app()->terminating(fn () => $this->flush());
            }
        }
    }

    public function flush(): void
    {
        $pending = $this->pending;
        $this->pending = [];

        foreach ($pending as $regionalId => $cause) {
            foreach ($this->openReports($regionalId) as $report) {
                try {
                    $this->sync($report, $cause);
                } catch (\Throwable $e) {
                    Log::warning('baptism_list.auto_sync_failed', ['report_id' => $report->id, 'error' => $e->getMessage()]);
                }
            }
        }
    }

    /**
     * @param  array{event_id: int, title: string, user_id: int|null}  $cause
     */
    public function sync(BaptismListReport $report, array $cause): bool
    {
        app(BaptismListPastDates::class)->prune($report);
        if (! $this->builder->isOutdated($report)) {
            return false;
        }

        $editor = User::query()->find($cause['user_id'] ?? null);
        $generator = User::query()->find($report->generated_by) ?? $editor;
        if (! $generator) {
            return false;
        }
        $user = $editor ?? $generator;

        $checks = $report->checks()->count();
        $fresh = $this->builder->generateOrSync((int) $report->regional_id, $report->issue_date->copy(), $generator);
        if ((int) $fresh->id !== (int) $report->id) {
            return false;
        }

        $auto = [
            'at' => now()->toIso8601String(),
            'event_id' => $cause['event_id'],
            'event_title' => $cause['title'],
            'checks_cleared' => $checks,
        ];
        $fresh->update(['meta' => array_merge($fresh->meta ?? [], ['auto_sync' => $auto])]);

        activity()
            ->performedOn($fresh)
            ->causedBy($user)
            ->event('baptism_list_auto_synced')
            ->withProperties(['revision' => $fresh->revision] + $auto)
            ->log('Lista de batismos em revisão atualizada pela agenda');

        return true;
    }

    /**
     * Rascunhos que ainda cobrem datas futuras e são a revisão mais recente da sua data.
     *
     * @return iterable<BaptismListReport>
     */
    private function openReports(int $regionalId): iterable
    {
        $today = Carbon::today()->toDateString();

        return BaptismListReport::query()
            ->where('regional_id', $regionalId)
            ->where('status', BaptismListReport::STATUS_DRAFT)
            ->whereDate('period_end', '>=', $today)
            ->get()
            ->filter(fn (BaptismListReport $report) => ! BaptismListReport::query()
                ->where('regional_id', $regionalId)
                ->whereDate('issue_date', $report->issue_date)
                ->where('revision', '>', $report->revision)
                ->exists());
    }
}
