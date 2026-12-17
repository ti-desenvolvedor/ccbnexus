@php
    $palette = [
        'primary' => ['bg' => '#1d4ed8', 'gradient' => 'linear-gradient(135deg, #1e3a8a 0%, #2563eb 55%, #3b82f6 100%)', 'eyebrow' => '#bfdbfe', 'icon' => '#2563eb', 'glyph' => '&#9998;'],
        'success' => ['bg' => '#15803d', 'gradient' => 'linear-gradient(135deg, #14532d 0%, #16a34a 60%, #22c55e 100%)', 'eyebrow' => '#bbf7d0', 'icon' => '#16a34a', 'glyph' => '&#10003;'],
        'danger' => ['bg' => '#b91c1c', 'gradient' => 'linear-gradient(135deg, #7f1d1d 0%, #dc2626 60%, #ef4444 100%)', 'eyebrow' => '#fecaca', 'icon' => '#dc2626', 'glyph' => '!'],
    ][$tone] ?? null;
    $rows = array_filter([
        ['Emissão', $summary['issue_date']],
        ['Revisão', 'R'.$summary['revision']],
        $summary['period'] !== '' ? ['Período', $summary['period']] : null,
        ['Itens na lista', (string) $summary['visible_items']],
        ['Verificações', (string) $summary['checks']],
    ]);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Lista de Batismos e Diversos</title>
</head>
<body style="margin:0; padding:0; background-color:#eef2f7; -webkit-text-size-adjust:100%;">
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">{{ $preheader }}</div>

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
                                    <td align="center" style="padding:36px 32px 30px 32px; background-color:{{ $palette['bg'] }}; background-image:{{ $palette['gradient'] }}; border-radius:18px 18px 0 0;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td width="60" height="60" align="center" valign="middle" style="width:60px; height:60px; border-radius:30px; background-color:#ffffff; font-family:Arial, Helvetica, sans-serif; font-size:28px; font-weight:700; color:{{ $palette['icon'] }};">{!! $palette['glyph'] !!}</td>
                                            </tr>
                                        </table>
                                        <div style="margin-top:18px; font-family:Arial, Helvetica, sans-serif; font-size:13px; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:{{ $palette['eyebrow'] }};">{{ $eyebrow }}</div>
                                        <div style="margin-top:10px; font-family:Georgia, 'Times New Roman', serif; font-size:28px; line-height:36px; color:#ffffff;">{{ $headline }}</div>
                                        <div style="margin-top:8px; font-family:Arial, Helvetica, sans-serif; font-size:15px; line-height:22px; color:#ffffff; opacity:0.9;">Lista de Batismos e Diversos{{ $regionalName !== '' ? ' · '.$regionalName : '' }}</div>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:28px 32px 6px 32px; font-family:Arial, Helvetica, sans-serif; font-size:16px; line-height:26px; color:#334155;">
                                        {{ $intro }}
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:18px 32px 0 32px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-radius:12px; border:1px solid #e2e8f0;">
                                            @foreach ($rows as $i => [$label, $value])
                                                <tr>
                                                    <td style="padding:11px 16px; font-family:Arial, Helvetica, sans-serif; font-size:14px; color:#64748b; {{ $i > 0 ? 'border-top:1px solid #e2e8f0;' : '' }}">{{ $label }}</td>
                                                    <td align="right" style="padding:11px 16px; font-family:Arial, Helvetica, sans-serif; font-size:14px; font-weight:700; color:#0f172a; {{ $i > 0 ? 'border-top:1px solid #e2e8f0;' : '' }}">{{ $value }}</td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    </td>
                                </tr>

                                @if (filled($noteText))
                                    <tr>
                                        <td style="padding:16px 32px 0 32px;">
                                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-radius:12px; background-color:{{ $tone === 'danger' ? '#fef2f2' : '#eff6ff' }}; border:1px solid {{ $tone === 'danger' ? '#fecaca' : '#bfdbfe' }};">
                                                <tr>
                                                    <td style="padding:14px 18px; font-family:Arial, Helvetica, sans-serif; font-size:14px; line-height:21px; color:{{ $tone === 'danger' ? '#7f1d1d' : '#1e3a8a' }};">
                                                        <strong>{{ $noteLabel }}</strong><br>
                                                        {!! nl2br(e($noteText)) !!}
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                @endif

                                <tr>
                                    <td align="center" style="padding:26px 32px 6px 32px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td align="center" style="border-radius:12px; background-color:#2563eb;">
                                                    <a href="{{ $actionUrl }}" target="_blank" style="display:inline-block; padding:16px 34px; font-family:Arial, Helvetica, sans-serif; font-size:16px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">{{ $ctaLabel }} &rarr;</a>
                                                </td>
                                            </tr>
                                        </table>
                                        <div style="margin-top:10px; font-family:Arial, Helvetica, sans-serif; font-size:13px; color:#64748b;">Será pedido o seu login. A aprovação é feita dentro do sistema.</div>
                                    </td>
                                </tr>

                                @if ($steps !== [])
                                    <tr>
                                        <td style="padding:24px 32px 0 32px;">
                                            <div style="font-family:Arial, Helvetica, sans-serif; font-size:13px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:#64748b;">Como fazer</div>
                                        </td>
                                    </tr>
                                    @foreach ($steps as $i => [$title, $text])
                                        <tr>
                                            <td style="padding:12px 32px 0 32px;">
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
                                @endif

                                <tr>
                                    <td style="padding:24px 32px 30px 32px; font-family:Arial, Helvetica, sans-serif; font-size:12px; line-height:18px; color:#94a3b8;">
                                        Se o botão não abrir, copie este endereço no navegador:<br>
                                        <a href="{{ $actionUrl }}" target="_blank" style="color:#64748b; word-break:break-all;">{{ $actionUrl }}</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="padding:22px 16px 0 16px; font-family:Arial, Helvetica, sans-serif; font-size:12px; line-height:19px; color:#94a3b8;">
                            Congregação Cristã no Brasil{{ $regionalName !== '' ? ' · '.$regionalName : '' }}<br>
                            {{ $footerReason }}<br>
                            Mantenha em sigilo os dados dos irmãos que aparecem na lista.
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
