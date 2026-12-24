<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListReportAnnotation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Ajustes e correções apontados em pontos da folha durante a conferência.
 */
class BaptismListAnnotations
{
    public const MAX_PER_REPORT = 200;

    public const MAX_PAGES = 50;

    public function __construct(private BaptismListAnnotationAlerts $alerts) {}

    /**
     * Quem chama já garantiu um link ativo que mostra esta revisão (ver BaptismListSharedReview).
     * Sem login, o nome informado identifica o autor e o IP fica só na auditoria.
     *
     * @param  array{page?: mixed, x?: mixed, y?: mixed, section?: mixed, body?: mixed, guest_name?: mixed}  $input
     */
    public function create(BaptismListReport $report, ?User $user, array $input, ?string $ip = null): BaptismListReportAnnotation
    {
        $data = Validator::make($input, [
            'page' => ['required', 'integer', 'min:0', 'max:'.(self::MAX_PAGES - 1)],
            'x' => ['required', 'numeric', 'min:0', 'max:100'],
            'y' => ['required', 'numeric', 'min:0', 'max:100'],
            'section' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_\-]+$/'],
            'body' => ['required', 'string', 'min:3', 'max:500'],
            'guest_name' => $user ? ['nullable'] : ['required', 'string', 'min:2', 'max:80', 'regex:/^[\p{L}\p{M} .\'\-]+$/u'],
        ], [
            'body.required' => __('Escreva o ajuste ou a correção.'),
            'body.min' => __('Escreva o ajuste ou a correção.'),
            'body.max' => __('O apontamento pode ter até 500 caracteres.'),
            'guest_name.required' => __('Informe seu nome para a secretaria saber quem apontou.'),
            'guest_name.min' => __('Informe seu nome para a secretaria saber quem apontou.'),
            'guest_name.max' => __('O nome pode ter até 80 caracteres.'),
            'guest_name.regex' => __('Use só letras no nome.'),
        ])->validate();

        if ($report->annotations()->count() >= self::MAX_PER_REPORT) {
            throw ValidationException::withMessages(['body' => [__('Esta revisão já tem apontamentos demais. Resolva alguns antes de apontar mais.')]]);
        }

        $annotation = $report->annotations()->create([
            'user_id' => $user?->id,
            'guest_name' => $user ? null : trim(preg_replace('/\s+/u', ' ', (string) $data['guest_name'])),
            'ip_address' => $user ? null : $ip,
            'section_key' => $data['section'] ?? null,
            'page' => (int) $data['page'],
            'x_pct' => round((float) $data['x'], 2),
            'y_pct' => round((float) $data['y'], 2),
            'body' => trim($data['body']),
        ]);

        $this->log($report, $user, $annotation, 'annotation_created', 'Ajuste apontado na conferência');
        $this->alerts->notify($report, $annotation, $user);

        return $annotation;
    }

    public function setResolved(BaptismListReport $report, int $annotationId, User $user, bool $resolved): BaptismListReportAnnotation
    {
        if (! Gate::forUser($user)->allows('resolveAnnotations', $report)) {
            throw new AuthorizationException;
        }
        $annotation = $this->owned($report, $annotationId);
        $annotation->update($resolved
            ? ['resolved_at' => now(), 'resolved_by' => $user->id]
            : ['resolved_at' => null, 'resolved_by' => null]);

        $this->log($report, $user, $annotation, $resolved ? 'annotation_resolved' : 'annotation_reopened', $resolved
            ? 'Ajuste apontado marcado como resolvido'
            : 'Ajuste apontado reaberto');

        return $annotation;
    }

    public function remove(BaptismListReport $report, int $annotationId, User $user): void
    {
        $annotation = $this->owned($report, $annotationId);
        if ((int) $annotation->user_id !== (int) $user->id || ! $annotation->isOpen()) {
            throw new AuthorizationException;
        }

        $this->log($report, $user, $annotation, 'annotation_removed', 'Ajuste apontado removido pelo autor');
        $annotation->delete();
    }

    /**
     * Numeração estável (ordem de criação) para ligar o marcador na folha ao item da lista.
     *
     * @return Collection<int, array{id: int, number: int, page: int, x: float, y: float, section: ?string, section_title: ?string, body: string, author: string, author_id: ?int, at: string, resolved: bool, resolver: ?string}>
     */
    public function forDisplay(BaptismListReport $report): Collection
    {
        return $report->annotations()
            ->with(['author:id,name', 'resolver:id,name'])
            ->get()
            ->values()
            ->map(fn (BaptismListReportAnnotation $a, int $i) => [
                'id' => $a->id,
                'number' => $i + 1,
                'page' => $a->page,
                'x' => $a->x_pct,
                'y' => $a->y_pct,
                'section' => $a->section_key,
                'section_title' => $a->section_key ? BaptismListSections::title($a->section_key) : null,
                'body' => $a->body,
                'author' => $this->authorLabel($a),
                'is_guest' => $a->user_id === null && $a->guest_name !== null,
                'author_id' => $a->user_id,
                'at' => $a->created_at->timezone(BaptismListDocumentBlocks::DISPLAY_TIMEZONE)->format('d/m H:i'),
                'resolved' => ! $a->isOpen(),
                'resolver' => $a->resolver?->name,
            ]);
    }

    /**
     * Todas as revisões da mesma data, da mais nova para a mais antiga: ajustes reportados no link
     * da versão aprovada ficam na revisão aprovada, mesmo depois de surgir uma revisão nova.
     *
     * @return Collection<int, array{report_id: int, revision: string, items: Collection<int, array<string, mixed>>}>
     */
    public function forIssue(BaptismListReport $report): Collection
    {
        return BaptismListReport::query()
            ->where('regional_id', $report->regional_id)
            ->whereDate('issue_date', $report->issue_date->toDateString())
            ->whereHas('annotations')
            ->orderByDesc('revision')
            ->get()
            ->map(fn (BaptismListReport $r) => [
                'report_id' => $r->id,
                'revision' => 'R'.sprintf('%02d', $r->revision),
                'items' => $this->forDisplay($r),
            ]);
    }

    /**
     * Ajuste de qualquer revisão da mesma regional e data da revisão aberta.
     */
    public function findForIssue(BaptismListReport $report, int $annotationId): BaptismListReportAnnotation
    {
        $annotation = BaptismListReportAnnotation::query()->with('report')->whereKey($annotationId)->first();
        $owner = $annotation?->report;
        if (! $owner
            || (int) $owner->regional_id !== (int) $report->regional_id
            || $owner->issue_date->toDateString() !== $report->issue_date->toDateString()) {
            throw new AuthorizationException;
        }

        return $annotation;
    }

    protected function owned(BaptismListReport $report, int $annotationId): BaptismListReportAnnotation
    {
        $annotation = BaptismListReportAnnotation::query()->whereKey($annotationId)->first();
        if (! $annotation || (int) $annotation->baptism_list_report_id !== (int) $report->id) {
            throw new AuthorizationException;
        }

        return $annotation;
    }

    public function authorLabel(BaptismListReportAnnotation $annotation): string
    {
        if ($annotation->user_id === null && $annotation->guest_name !== null) {
            return __(':name (visitante)', ['name' => $annotation->guest_name]);
        }

        return $annotation->author?->name ?? __('Pessoa removida');
    }

    protected function log(BaptismListReport $report, ?User $user, BaptismListReportAnnotation $annotation, string $event, string $description): void
    {
        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event($event)
            ->withProperties(array_filter([
                'annotation_id' => $annotation->id,
                'section_key' => $annotation->section_key,
                'revision' => $report->revision,
                'regional_id' => $report->regional_id,
                'guest_name' => $user ? null : $annotation->guest_name,
                'ip' => $user ? null : $annotation->ip_address,
            ], fn ($value) => $value !== null))
            ->log($description);
    }
}
