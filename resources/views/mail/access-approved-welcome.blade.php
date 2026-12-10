<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Bem-vindo ao CCB Nexus</title>
</head>
<body style="margin:0; padding:0; background-color:#eef2f7; -webkit-text-size-adjust:100%;">
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">
        Seu acesso ao CCB Nexus foi aprovado. {{ $needsPassword ? 'Crie sua senha e comece a usar.' : 'Entre e comece a usar.' }}
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#eef2f7;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:580px;">

                    <tr>
                        <td style="padding:0 4px 18px 4px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="40" height="40" align="center" valign="middle" style="width:40px; height:40px; border-radius:10px; background-color:#2563eb; font-family:Arial, Helvetica, sans-serif; font-size:12px; font-weight:700; color:#ffffff;">CCB</td>
                                    <td style="padding-left:12px; font-family:Arial, Helvetica, sans-serif; font-size:17px; font-weight:700; color:#0f172a;">CCB Nexus</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="border-radius:18px; overflow:hidden; background-color:#ffffff; box-shadow:0 10px 30px rgba(15,23,42,0.08);">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" style="padding:40px 32px 34px 32px; background-color:#1d4ed8; background-image:linear-gradient(135deg, #1e3a8a 0%, #2563eb 55%, #3b82f6 100%); border-radius:18px 18px 0 0;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td width="64" height="64" align="center" valign="middle" style="width:64px; height:64px; border-radius:32px; background-color:#ffffff; font-family:Arial, Helvetica, sans-serif; font-size:32px; font-weight:700; color:#16a34a;">&#10003;</td>
                                            </tr>
                                        </table>
                                        <div style="margin-top:20px; font-family:Arial, Helvetica, sans-serif; font-size:13px; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:#bfdbfe;">Acesso aprovado</div>
                                        <div style="margin-top:10px; font-family:Georgia, 'Times New Roman', serif; font-size:30px; line-height:38px; color:#ffffff;">A Paz de Deus, {{ $firstName }}!</div>
                                        <div style="margin-top:10px; font-family:Arial, Helvetica, sans-serif; font-size:16px; line-height:24px; color:#dbeafe;">Seja muito bem-vindo ao CCB Nexus.</div>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:32px 32px 8px 32px; font-family:Arial, Helvetica, sans-serif; font-size:16px; line-height:26px; color:#334155;">
                                        Seu pedido de acesso foi analisado e <strong style="color:#0f172a;">aprovado</strong>.
                                        @if ($regionalName)
                                            A partir de agora você faz parte da equipe da <strong style="color:#0f172a;">{{ $regionalName }}</strong> no sistema.
                                        @else
                                            A partir de agora você já pode usar o sistema.
                                        @endif
                                        É aqui que organizamos a agenda, os batismos, as reuniões e os avisos da irmandade.
                                    </td>
                                </tr>

                                <tr>
                                    <td align="center" style="padding:24px 32px 8px 32px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td align="center" style="border-radius:12px; background-color:#2563eb;">
                                                    <a href="{{ $actionUrl }}" target="_blank" style="display:inline-block; padding:16px 36px; font-family:Arial, Helvetica, sans-serif; font-size:16px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">
                                                        {{ $needsPassword ? 'Criar minha senha' : 'Entrar no CCB Nexus' }} &rarr;
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                        @if ($needsPassword)
                                            <div style="margin-top:12px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#64748b;">O link vale por {{ $minutes }} minutos.</div>
                                        @endif
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:28px 32px 4px 32px;">
                                        <div style="font-family:Arial, Helvetica, sans-serif; font-size:13px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:#64748b;">Seus primeiros passos</div>
                                    </td>
                                </tr>
                                @php
                                    $steps = $needsPassword
                                        ? [
                                            ['Crie sua senha', 'Use o botão acima. Escolha uma senha forte, com letras, números e símbolos.'],
                                            ['Entre com seu e-mail', $email.' é o seu usuário de acesso.'],
                                            ['Confira seu contexto', 'No topo da tela aparece a regional em que você está trabalhando.'],
                                        ]
                                        : [
                                            ['Entre com seu e-mail', $email.' é o seu usuário de acesso, com a senha que você já usa.'],
                                            ['Confira seu contexto', 'No topo da tela aparece a regional em que você está trabalhando.'],
                                            ['Explore o menu', 'As áreas liberadas para você aparecem no menu lateral.'],
                                        ];
                                @endphp
                                @foreach ($steps as $i => [$title, $text])
                                    <tr>
                                        <td style="padding:14px 32px 0 32px;">
                                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                                <tr>
                                                    <td width="36" valign="top" style="width:36px;">
                                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                                            <tr>
                                                                <td width="28" height="28" align="center" valign="middle" style="width:28px; height:28px; border-radius:14px; background-color:#dbeafe; font-family:Arial, Helvetica, sans-serif; font-size:13px; font-weight:700; color:#1d4ed8;">{{ $i + 1 }}</td>
                                                            </tr>
                                                        </table>
                                                    </td>
                                                    <td valign="top" style="padding-left:6px; font-family:Arial, Helvetica, sans-serif;">
                                                        <div style="font-size:15px; font-weight:700; line-height:22px; color:#0f172a;">{{ $title }}</div>
                                                        <div style="margin-top:2px; font-size:14px; line-height:21px; color:#475569;">{{ $text }}</div>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                @endforeach

                                <tr>
                                    <td style="padding:28px 32px 0 32px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-radius:12px; background-color:#f8fafc; border:1px solid #e2e8f0;">
                                            <tr>
                                                <td style="padding:16px 18px; font-family:Arial, Helvetica, sans-serif; font-size:13px; line-height:20px; color:#475569;">
                                                    @if ($needsPassword)
                                                        <strong style="color:#0f172a;">O link expirou?</strong>
                                                        Sem problema. Na tela de entrada, clique em
                                                        <a href="{{ $forgotUrl }}" target="_blank" style="color:#2563eb; font-weight:700;">Esqueci minha senha</a>
                                                        e receba um novo link no mesmo e-mail.
                                                    @else
                                                        <strong style="color:#0f172a;">Não lembra a senha?</strong>
                                                        Use
                                                        <a href="{{ $forgotUrl }}" target="_blank" style="color:#2563eb; font-weight:700;">Esqueci minha senha</a>
                                                        na tela de entrada.
                                                    @endif
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:14px 32px 0 32px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-radius:12px; background-color:#eff6ff; border:1px solid #bfdbfe;">
                                            <tr>
                                                <td style="padding:16px 18px; font-family:Arial, Helvetica, sans-serif; font-size:13px; line-height:20px; color:#1e3a8a;">
                                                    <strong style="color:#1e3a8a;">Seu acesso é pessoal e de confiança.</strong><br>
                                                    Não compartilhe sua senha e mantenha em sigilo os dados dos irmãos que você vir no sistema.
                                                    Relembre as regras no
                                                    <a href="{{ $termsUrl }}" target="_blank" style="color:#2563eb; font-weight:700;">Termo de Acesso, Responsabilidade e Privacidade (LGPD)</a>.
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:22px 32px 32px 32px; font-family:Arial, Helvetica, sans-serif; font-size:12px; line-height:18px; color:#94a3b8;">
                                        Se o botão não abrir, copie este endereço no navegador:<br>
                                        <a href="{{ $actionUrl }}" target="_blank" style="color:#64748b; word-break:break-all;">{{ $actionUrl }}</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="padding:22px 16px 0 16px; font-family:Arial, Helvetica, sans-serif; font-size:12px; line-height:19px; color:#94a3b8;">
                            Congregação Cristã no Brasil{{ $regionalName ? ' · '.$regionalName : '' }}<br>
                            Você recebeu esta mensagem porque pediu acesso ao CCB Nexus.<br>
                            Se não foi você, ignore este e-mail.<br>
                            <a href="{{ $termsUrl }}" target="_blank" style="color:#64748b; text-decoration:underline;">Termo de acesso e privacidade</a>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
