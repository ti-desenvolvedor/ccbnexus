{{ $headline }}

{{ $intro }}

Emissão: {{ $summary['issue_date'] }}
Revisão: R{{ $summary['revision'] }}
@if ($summary['period'] !== '')
Período: {{ $summary['period'] }}
@endif
Itens na lista: {{ $summary['visible_items'] }}
Verificações: {{ $summary['checks'] }}
@if (filled($noteText))

{{ $noteLabel }}:
{{ $noteText }}
@endif

{{ $ctaLabel }}: {{ $actionUrl }}
(Será pedido o seu login. A aprovação é feita dentro do sistema.)
@if ($steps !== [])

Como fazer:
@foreach ($steps as $i => [$title, $text])
{{ $i + 1 }}. {{ $title }}: {{ $text }}
@endforeach
@endif

--
Congregação Cristã no Brasil{{ $regionalName !== '' ? ' · '.$regionalName : '' }}
{{ $footerReason }}
