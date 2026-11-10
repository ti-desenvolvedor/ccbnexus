<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class SecurityAlertMail extends Mailable
{
    /**
     * @param  array<string, scalar|null>  $context
     */
    public function __construct(
        public string $type,
        public string $summary,
        public array $context,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('[CCB Nexus] Alerta de segurança: '.$this->summary)
            ->text('mail.security-alert-text');
    }
}
