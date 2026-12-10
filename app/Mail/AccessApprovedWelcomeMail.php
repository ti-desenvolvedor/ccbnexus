<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class AccessApprovedWelcomeMail extends Mailable
{
    public function __construct(
        public string $email,
        public string $name,
        public string $actionUrl,
        public bool $needsPassword,
        public int $minutes,
        public string $loginUrl,
        public string $forgotUrl,
        public ?string $regionalName = null,
    ) {}

    public function firstName(): string
    {
        return strtok(trim($this->name), ' ') ?: $this->name;
    }

    public function build(): self
    {
        return $this
            ->to($this->email, $this->name)
            ->subject('Bem-vindo ao CCB Nexus! Seu acesso foi aprovado')
            ->view('mail.access-approved-welcome')
            ->text('mail.access-approved-welcome-text')
            ->with([
                'firstName' => $this->firstName(),
                'termsUrl' => route('terms'),
            ]);
    }
}
