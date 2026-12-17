<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class BaptismListApprovalOutcomeMail extends Mailable
{
    /**
     * @param  array{issue_date: string, revision: string, period: string, visible_items: int, checks: int}  $summary
     */
    public function __construct(
        public string $email,
        public string $name,
        public string $actorName,
        public bool $approved,
        public ?string $reason,
        public string $regionalName,
        public array $summary,
        public string $actionUrl,
    ) {}

    public function build(): self
    {
        $date = $this->summary['issue_date'];

        return $this
            ->to($this->email, $this->name)
            ->subject($this->approved ? "Lista de Batismos de {$date} aprovada" : "Lista de Batismos de {$date} precisa de ajuste")
            ->view('mail.baptism-list-approval')
            ->text('mail.baptism-list-approval-text')
            ->with([
                'preheader' => $this->approved
                    ? "{$this->actorName} aprovou a publicação da lista."
                    : "{$this->actorName} reprovou a lista e indicou o ajuste.",
                'eyebrow' => $this->approved ? 'Lista aprovada' : 'Ajuste pedido',
                'headline' => 'A Paz de Deus, '.(strtok(trim($this->name), ' ') ?: $this->name).'!',
                'intro' => $this->approved
                    ? "{$this->actorName} aprovou a publicação da Lista de Batismos e Diversos que você enviou."
                    : "{$this->actorName} reprovou a Lista de Batismos e Diversos que você enviou. Ela continua em rascunho para o ajuste.",
                'tone' => $this->approved ? 'success' : 'danger',
                'noteLabel' => 'O que precisa ajustar',
                'noteText' => $this->approved ? null : $this->reason,
                'steps' => [],
                'ctaLabel' => $this->approved ? 'Ver a lista aprovada' : 'Abrir a lista para ajustar',
                'footerReason' => 'Você recebeu esta mensagem porque pediu a aprovação desta lista.',
            ]);
    }
}
