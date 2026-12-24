<?php

namespace App\Services;

use App\Mail\BaptismListAnnotationAlertMail;
use App\Models\BaptismListReport;
use App\Models\BaptismListReportAnnotation;
use App\Models\SystemMessage;
use App\Models\SystemMessageRecipient;
use App\Models\User;
use App\Services\Messaging\SystemMessageService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Avisa quem resolve os ajustes (escrita da secretaria na regional da lista) a cada ajuste apontado.
 * Caixa de entrada sempre; e-mail no máximo uma vez por revisão a cada MAIL_WINDOW_SECONDS.
 */
class BaptismListAnnotationAlerts
{
    public const MAIL_WINDOW_SECONDS = 1800;

    public function __construct(
        private BaptismListApprovalRequester $requester,
        private SystemMessageService $messages,
    ) {}

    public function notify(BaptismListReport $report, BaptismListReportAnnotation $annotation, ?User $author): void
    {
        try {
            $recipients = $this->recipients($report, $author);
            if ($recipients->isEmpty()) {
                return;
            }

            $report->loadMissing('regional');
            $summary = $this->requester->summary($report);
            $authorLabel = app(BaptismListAnnotations::class)->authorLabel($annotation);
            $where = __('Pág. :page', ['page' => $annotation->page + 1])
                .($annotation->section_key ? ' · '.BaptismListSections::title($annotation->section_key) : '');
            $url = route('secretaria.baptism-list', ['lista' => $report->id]);

            $emailStatus = SystemMessageRecipient::STATUS_SKIPPED;
            if (Cache::add('baptism-annotation-mail:'.$report->id, true, self::MAIL_WINDOW_SECONDS)) {
                $emailStatus = $this->mail($recipients, $report, $summary, $authorLabel, $where, $annotation->body, $url)
                    ? SystemMessageRecipient::STATUS_SENT
                    : SystemMessageRecipient::STATUS_FAILED;
            }

            $this->messages->publish([
                'kind' => SystemMessage::KIND_ALERT,
                'subject' => __('Ajuste apontado na lista de :date (R:rev)', ['date' => $summary['issue_date'], 'rev' => $summary['revision']]),
                'body' => __(':author apontou em :where:', ['author' => $authorLabel, 'where' => $where])
                    ."\n\n".$annotation->body
                    ."\n\n".__('Veja e resolva em Secretaria › Lista de Batismos e Diversos › Ajustes apontados.'),
                'regional_id' => $report->regional_id,
                'created_by' => $author?->id,
                'source' => $report,
                'meta' => ['type' => 'baptism_list_annotation', 'annotation_id' => $annotation->id, 'url' => $url],
                'email_status' => $emailStatus,
                'whatsapp_status' => SystemMessageRecipient::STATUS_SKIPPED,
            ], $recipients);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * @return Collection<int, User>
     */
    public function recipients(BaptismListReport $report, ?User $author): Collection
    {
        return $this->requester->regionalCandidates((int) $report->regional_id, $author?->id)
            ->filter(fn (User $user) => Gate::forUser($user)->allows('resolveAnnotations', $report))
            ->values();
    }

    /**
     * @param  Collection<int, User>  $recipients
     * @param  array<string, mixed>  $summary
     */
    protected function mail(Collection $recipients, BaptismListReport $report, array $summary, string $author, string $where, string $body, string $url): bool
    {
        $allSent = true;
        foreach ($recipients as $recipient) {
            try {
                Mail::send(new BaptismListAnnotationAlertMail(
                    email: $recipient->email,
                    name: $recipient->name,
                    authorLabel: $author,
                    where: $where,
                    annotationBody: $body,
                    regionalName: (string) $report->regional?->name,
                    summary: $summary,
                    actionUrl: $url,
                ));
            } catch (Throwable $e) {
                report($e);
                $allSent = false;
            }
        }

        return $allSent;
    }
}
