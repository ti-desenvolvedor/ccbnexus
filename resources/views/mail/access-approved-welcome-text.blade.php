A Paz de Deus, {{ $firstName }}!

Seu pedido de acesso ao CCB Nexus foi aprovado. Seja muito bem-vindo{{ $regionalName ? ' à equipe da '.$regionalName : '' }}.

@if ($needsPassword)
Crie sua senha neste endereço (vale por {{ $minutes }} minutos):
{{ $actionUrl }}

Depois entre com o e-mail {{ $email }}.

Se o link expirar, peça um novo em "Esqueci minha senha":
{{ $forgotUrl }}
@else
Entre com o e-mail {{ $email }} e a senha que você já usa:
{{ $actionUrl }}

Não lembra a senha? Use "Esqueci minha senha":
{{ $forgotUrl }}
@endif

Seu acesso é pessoal: não compartilhe sua senha e mantenha em sigilo os dados que vir no sistema.
Termo de Acesso, Responsabilidade e Privacidade (LGPD):
{{ $termsUrl }}

Congregação Cristã no Brasil{{ $regionalName ? ' · '.$regionalName : '' }}
Se você não pediu acesso, ignore esta mensagem.
