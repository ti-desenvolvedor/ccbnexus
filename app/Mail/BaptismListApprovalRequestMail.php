<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class BaptismListApprovalRequestMail extends Mailable
{
    /**
     * @param  array{issue_date: string, revision: string, period: string, visible_items: int, checks: int}  $summary
     */
    public function __construct(
        public string $email,
        public string $name,
        public string $senderName,
        public bool $canApprove,
        public string $regionalName,
        public array $summary,
        public ?string $note,
        public string $actionUrl,
    ) {}

    public function build(): self
    {
        $steps = [
            ['Confira os itens', 'Veja batismos, ensaios, reuniões e avisos da revisão R'.$this->summary['revision'].'.'],
            ['Marque como verificado', 'Seu nome e a hora ficam registrados na lista.'],
            $this->canApprove
                ? ['Aprove ou reprove', 'Aprove a publicação ou reprove escrevendo o que precisa ajustar.']
                : ['Aprovação final', 'Depois da verificação, quem escreve na secretaria aprova a publicação.'],
        ];

        return $this
            ->to($this->email, $this->name)
            ->subject('Lista de Batismos de '.$this->summary['issue_date'].' aguardando '.($this->canApprove ? 'sua aprovação' : 'sua verificação'))
            ->view('mail.baptism-list-approval')
            ->text('mail.baptism-list-approval-text')
            ->with([
                'preheader' => $this->senderName.' pediu sua '.($this->canApprove ? 'aprovação' : 'verificação').' da lista de '.$this->summary['issue_date'].'.',
                'eyebrow' => $this->canApprove ? 'Aprovação pendente' : 'Verificação pendente',
                'headline' => 'A Paz de Deus, '.(strtok(trim($this->name), ' ') ?: $this->name).'!',
                'intro' => $this->senderName.' pediu que você '.($this->canApprove ? 'verifique e aprove' : 'verifique').' a Lista de Batismos e Diversos'.($this->regionalName !== '' ? ' da '.$this->regionalName : '').'.',
                'tone' => 'primary',
                'noteLabel' => 'Mensagem de '.$this->senderName,
                'noteText' => $this->note,
                'steps' => $steps,
                'ctaLabel' => $this->canApprove ? 'Abrir a lista para aprovar' : 'Abrir a lista para verificar',
                'footerReason' => 'Você recebeu esta mensagem porque tem perfil de '.($this->canApprove ? 'aprovação' : 'verificação').' da secretaria nesta regional.',
            ]);
    }
}
