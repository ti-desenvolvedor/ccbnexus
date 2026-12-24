<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class BaptismListAnnotationAlertMail extends Mailable
{
    /**
     * @param  array{issue_date: string, revision: string, period: string, visible_items: int, checks: int}  $summary
     */
    public function __construct(
        public string $email,
        public string $name,
        public string $authorLabel,
        public string $where,
        public string $annotationBody,
        public string $regionalName,
        public array $summary,
        public string $actionUrl,
    ) {}

    public function build(): self
    {
        return $this
            ->to($this->email, $this->name)
            ->subject('Ajuste apontado na Lista de Batismos de '.$this->summary['issue_date'])
            ->view('mail.baptism-list-approval')
            ->text('mail.baptism-list-approval-text')
            ->with([
                'preheader' => $this->authorLabel.' apontou um ajuste na lista de '.$this->summary['issue_date'].'.',
                'eyebrow' => 'Ajuste apontado',
                'headline' => 'A Paz de Deus, '.(strtok(trim($this->name), ' ') ?: $this->name).'!',
                'intro' => $this->authorLabel.' apontou um ajuste na Lista de Batismos e Diversos'.($this->regionalName !== '' ? ' da '.$this->regionalName : '').' pelo link de revisão ('.$this->where.').',
                'tone' => 'primary',
                'noteLabel' => 'Apontamento',
                'noteText' => $this->annotationBody,
                'steps' => [
                    ['Veja o ponto marcado', 'Na Secretaria, os ajustes aparecem numerados na pré-visualização da folha.'],
                    ['Corrija e marque resolvido', 'Depois de ajustar a lista, marque o apontamento como resolvido.'],
                ],
                'ctaLabel' => 'Abrir a lista na Secretaria',
                'footerReason' => 'Você recebeu esta mensagem porque escreve na secretaria desta regional. Outros ajustes da mesma lista nos próximos 30 minutos ficam só na caixa de entrada do sistema.',
            ]);
    }
}
