@php
    use App\Services\BaptismListDocumentBlocks;
    use App\Services\BaptismListPageBreaks;
    use App\Services\BaptismListReportBuilder;

    $fontDir = str_replace('\\', '/', resource_path('fonts/figtree'));
    $faces = [400 => 'Regular', 500 => 'Medium', 600 => 'SemiBold', 700 => 'Bold', 800 => 'ExtraBold', 900 => 'Black'];
    $hasFigtree = is_file($fontDir.'/Figtree-Regular.ttf');

    $sectionMap = $sections instanceof \Illuminate\Support\Collection ? $sections->all() : $sections;
    $blocks = BaptismListDocumentBlocks::build($report, $sectionMap);
    $isDraft = ($report->status ?? null) === \App\Models\BaptismListReport::STATUS_DRAFT;
    $regionalName = trim((string) ($report->regional?->name ?? ''));
    $issue = BaptismListDocumentBlocks::displayDate($report)->locale('pt_BR');
    $months = [1 => 'JAN', 'FEV', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OUT', 'NOV', 'DEZ'];

    // Cada tipo de evento tem a sua cor, para o leitor achar a secção sem ler o título.
    $tones = [
        'batismos' => 'navy',
        'jovens12' => 'teal',
        'mocidade' => 'green',
        'ensaios' => 'plum',
        'santa-ceia' => 'wine',
    ];

    $monthNames = [1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

    $event = static function (array $row) use ($months, $monthNames): array {
        [$day, $month] = array_pad(explode('/', (string) $row['date']), 2, '');
        $lines = BaptismListReportBuilder::locationLines((string) $row['location']);
        $attendant = trim((string) $row['attendant']);

        return [
            'day' => $day,
            'month' => $months[(int) $month] ?? '',
            'month_name' => $monthNames[(int) $month] ?? '',
            'weekday' => ucfirst(rtrim(trim((string) $row['weekday']), '.')),
            'time' => (string) $row['time'],
            'place' => $lines[0] ?? '',
            'area' => $lines[1] ?? '',
            'attendant' => trim($attendant, " —-\u{2014}") === '' ? '' : $attendant,
            'libras' => (bool) $row['libras'],
        ];
    };

    // Mocidade sai mês a mês no clássico; aqui o bloco de data já mostra o mês, então vira uma secção só.
    // Reuniões regionais seguidas partilham uma grelha de duas colunas.
    $baseTitle = static fn (array $b): string => preg_replace('/\s+–\s+.*$/u', '', (string) ($b['title'] ?? '')) ?? '';
    $flow = [];
    foreach ($blocks as $block) {
        $lastKey = $flow === [] ? null : array_key_last($flow);
        $last = $lastKey === null ? null : $flow[$lastKey];
        $joins = $last !== null && empty($block['break_before']);

        if ($block['type'] === 'list' && $baseTitle($block) !== $block['title']) {
            if ($joins && $last['type'] === 'list' && $baseTitle($last) === $baseTitle($block)) {
                $flow[$lastKey]['rows'] = array_merge($last['rows'], $block['rows']);

                continue;
            }
            $block['title'] = $baseTitle($block);
        }
        if ($block['type'] === 'narrative' && count($block['parts']) <= 1) {
            $item = ['title' => $block['title'], 'parts' => $block['parts']];
            if ($joins && $last['type'] === 'meetings') {
                $flow[$lastKey]['items'][] = $item;

                continue;
            }
            $flow[] = ['type' => 'meetings', 'items' => [$item], 'break_before' => $block['break_before'] ?? null];

            continue;
        }
        $flow[] = $block;
    }

    $contents = collect($flow)
        ->filter(fn ($b) => in_array($b['type'], ['list', 'intro_list', 'group', 'text'], true))
        ->pluck('title')
        ->filter()
        ->unique()
        ->values();

@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @if ($hasFigtree)
        @foreach ($faces as $weight => $file)
        @font-face {
            font-family: "Figtree";
            font-style: normal;
            font-weight: {{ $weight }};
            src: url("{{ $fontDir }}/Figtree-{{ $file }}.ttf") format("truetype");
        }
        @endforeach
        @endif

        @page { margin: 8mm 9mm 12mm 9mm; }

        body {
            font-family: {!! $hasFigtree ? '"Figtree", ' : '' !!}DejaVu Sans, sans-serif;
            font-size: 8.6pt;
            line-height: 1.25;
            color: #16233a;
            margin: 0;
        }
        p, h1, h2, h3, ul, li { margin: 0; padding: 0; }
        table { border-collapse: collapse; width: 100%; }
        td { vertical-align: top; padding: 0; }

        .nameplate { background: #17305a; color: #ffffff; }
        .nameplate td { padding: 5pt 9pt; font-size: 8pt; vertical-align: middle; }
        .nameplate .inst { font-weight: 800; letter-spacing: 0.6pt; text-transform: uppercase; }
        .nameplate .reg { text-align: right; font-weight: 500; color: #d7e1f1; }
        .rule { height: 2pt; background: #c99a2e; }

        .masthead td { padding-top: 5pt; vertical-align: bottom; }
        .masthead h1 { font-size: 20pt; font-weight: 900; line-height: 1.05; color: #17305a; letter-spacing: -0.3pt; }
        .masthead .issue { width: 30%; text-align: right; font-size: 10pt; font-weight: 700; color: #17305a; line-height: 1.2; }
        .masthead .issue span { font-size: 8pt; font-weight: 500; color: #3f5577; }
        .draft {
            display: inline-block;
            margin-left: 6pt;
            padding: 1.5pt 7pt;
            border-radius: 7pt;
            background: #fdf1d6;
            color: #7a4c00;
            font-size: 7.6pt;
            font-weight: 700;
            vertical-align: middle;
        }
        .contents {
            margin-top: 4pt;
            padding: 3.5pt 0;
            border-top: 0.6pt solid #cdd7e5;
            border-bottom: 0.6pt solid #cdd7e5;
            font-size: 7.6pt;
            color: #3f5577;
        }
        .contents b { color: #17305a; font-weight: 700; }

        .group {
            margin-top: 9pt;
            padding: 4pt 9pt;
            background: #17305a;
            color: #ffffff;
            font-size: 10.5pt;
            font-weight: 800;
            border-radius: 3pt;
        }
        .section-head { margin-top: 8pt; border-bottom: 1.2pt solid #17305a; }
        .section-head td { padding-bottom: 2pt; vertical-align: bottom; }
        .section-head h2 { font-size: 11.5pt; font-weight: 800; color: #17305a; line-height: 1.15; }
        .section-head .count { text-align: right; font-size: 7.6pt; font-weight: 600; color: #5c6f8c; white-space: nowrap; width: 22%; }
        .intro { margin-top: 3pt; font-size: 8pt; color: #33465f; }
        .note { margin-top: 3pt; font-size: 7.8pt; color: #33465f; }

        .keep { page-break-inside: avoid; }
        .month {
            margin-top: 4pt;
            padding: 1.5pt 6pt;
            border-radius: 2pt;
            font-size: 7.6pt;
            font-weight: 800;
            letter-spacing: 0.8pt;
            text-transform: uppercase;
        }
        table.events tr { page-break-inside: avoid; }
        table.events td.cell { width: 33.33%; padding: 3pt 6pt 3.5pt; border-bottom: 0.5pt solid #dde4ee; border-left: 0.5pt solid #dde4ee; }
        table.events td.cell.first { padding-left: 0; border-left: none; }
        td.tile-cell { width: 28pt; }
        .tile { padding: 2pt 0 2.5pt; border-radius: 3.5pt; text-align: center; }
        .tile-day { font-size: 13pt; font-weight: 900; line-height: 1; }
        .tile-mon { font-size: 6pt; font-weight: 700; letter-spacing: 0.5pt; }
        .info { padding-left: 5pt; }
        .when { font-size: 8.6pt; font-weight: 800; }
        .when .sep { color: #c99a2e; }
        .place { font-size: 8.3pt; font-weight: 600; color: #16233a; line-height: 1.15; }
        .area { font-size: 7.5pt; color: #4b5d78; line-height: 1.15; }
        .att { font-size: 7.1pt; color: #5c6f8c; line-height: 1.15; }
        .att b { color: #33465f; font-weight: 600; }
        .libras { font-size: 7pt; font-weight: 700; white-space: nowrap; }
        .libras img { vertical-align: middle; }

        @foreach ([
            'navy' => ['#17305a', '#e6edf7'],
            'teal' => ['#0d5a60', '#dff0f0'],
            'green' => ['#2c5a1d', '#e6f1df'],
            'plum' => ['#5a2a6d', '#f0e6f4'],
            'wine' => ['#7a1f2c', '#f6e5e7'],
            'slate' => ['#33465f', '#eaeef4'],
        ] as $tone => [$ink, $tint])
        .tone-{{ $tone }} .section-head { border-bottom-color: {{ $ink }}; }
        .tone-{{ $tone }} .section-head h2,
        .tone-{{ $tone }} .when,
        .tone-{{ $tone }} .libras { color: {{ $ink }}; }
        .tone-{{ $tone }} .tile { background: {{ $tint }}; color: {{ $ink }}; }
        .tone-{{ $tone }} .month { background: {{ $tint }}; color: {{ $ink }}; }
        @endforeach

        table.grid tr { page-break-inside: avoid; }
        table.grid td.cell { padding: 4pt 7pt; border-bottom: 0.5pt solid #dde4ee; border-left: 0.5pt solid #dde4ee; }
        table.grid td.cell.first { padding-left: 0; border-left: none; }
        table.grid.one td.cell { width: 100%; }
        table.grid.two td.cell { width: 50%; }
        table.events td.cell.empty, table.grid td.cell.empty { border-left: none; border-bottom: none; }
        table.grid.three td.cell { width: 33.33%; }
        .item-title { font-size: 8.9pt; font-weight: 800; color: #17305a; line-height: 1.2; }
        .item-meta { font-size: 7.4pt; font-weight: 600; color: #8a6414; }
        .item-body { margin-top: 2pt; font-size: 8pt; line-height: 1.28; }
        .item-body b, .item-body strong { font-weight: 700; color: #102341; }
        .item-body ul { margin: 2pt 0 0 10pt; }
        .item-body li { margin-bottom: 0.5pt; }

        .closing {
            margin-top: 8pt;
            padding-top: 5pt;
            border-top: 1.2pt solid #17305a;
            font-size: 8pt;
            font-weight: 500;
            color: #33465f;
            page-break-inside: avoid;
        }

        .footer {
            position: fixed;
            bottom: -8mm;
            left: 0;
            right: 0;
            height: 5mm;
            font-size: 6.8pt;
            color: #6a7b95;
            border-top: 0.5pt solid #cdd7e5;
            padding-top: 1.5pt;
        }
        .footer td { vertical-align: middle; }
        .footer .right { text-align: right; }
        .pagenum:before { content: counter(page); }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td>Lista de Batismos e Diversos{{ $regionalName !== '' ? ' · '.$regionalName : '' }} · {{ BaptismListDocumentBlocks::versionLabel($report) }} · gerada em {{ BaptismListDocumentBlocks::generatedLabel($report) }}</td>
                <td class="right">Pág. <span class="pagenum"></span></td>
            </tr>
        </table>
    </div>

    <table class="nameplate">
        <tr>
            <td class="inst">Congregação Cristã no Brasil</td>
            <td class="reg">{{ $regionalName }}</td>
        </tr>
    </table>
    <div class="rule"></div>

    <table class="masthead">
        <tr>
            <td>
                <h1>Lista de Batismos e Diversos @if ($isDraft)<span class="draft">Provisória · em confirmação</span>@endif</h1>
            </td>
            <td class="issue">{{ $issue->translatedFormat('d \d\e F \d\e Y') }}<br><span>{{ ucfirst($issue->translatedFormat('l')) }}</span></td>
        </tr>
    </table>

    @if ($contents->isNotEmpty())
        <div class="contents"><b>Nesta lista:</b> {{ $contents->implode(' · ') }}</div>
    @endif

    @foreach ($flow as $block)
        @if (($block['break_before'] ?? null) === BaptismListPageBreaks::PAGE)
            <div style="page-break-before: always;"></div>
        @endif

        @if ($block['type'] === 'group')
            <div class="group keep">{{ $block['title'] }}</div>

        @elseif (in_array($block['type'], ['list', 'intro_list'], true))
            @php
                $events = array_map($event, $block['rows']);
                $count = $block['count'] ?? count($events);
                $byMonth = [];
                foreach ($events as $e) {
                    $lastMonth = $byMonth === [] ? null : $byMonth[array_key_last($byMonth)]['month'];
                    if ($lastMonth !== $e['month']) {
                        $byMonth[] = ['month' => $e['month'], 'label' => $e['month_name'], 'events' => []];
                    }
                    $byMonth[array_key_last($byMonth)]['events'][] = $e;
                }
                $showMonths = count($byMonth) > 1;
            @endphp
            <div class="tone-{{ $tones[$block['section'] ?? ''] ?? 'slate' }}">
                @foreach ($byMonth as $monthIndex => $group)
                    @php $rows = array_chunk($group['events'], 3); @endphp
                    <div class="keep">
                        @if ($monthIndex === 0)
                            @if (empty($block['continued']))
                                <table class="section-head">
                                    <tr>
                                        <td><h2>{{ $block['title'] }}</h2></td>
                                        <td class="count">{{ $count === 1 ? '1 data' : $count.' datas' }}</td>
                                    </tr>
                                </table>
                            @endif
                            @if (! empty($block['intro']))
                                <div class="intro">{!! $block['intro_html'] ?? e($block['intro']) !!}</div>
                            @endif
                        @endif
                        @if ($showMonths)
                            <div class="month">{{ $group['label'] }}</div>
                        @endif
                        <table class="events">@include('reports.baptism-list.partials.destaque-event-row', ['row' => $rows[0]])</table>
                    </div>
                    @if (count($rows) > 1)
                        <table class="events">
                            @foreach (array_slice($rows, 1) as $row)
                                @include('reports.baptism-list.partials.destaque-event-row', ['row' => $row])
                            @endforeach
                        </table>
                    @endif
                @endforeach
                @if (! empty($block['note']))
                    <p class="note">{{ $block['note'] }}</p>
                @endif
            </div>

        @elseif ($block['type'] === 'meetings')
            @include('reports.baptism-list.partials.destaque-grid', [
                'heading' => null,
                'columns' => 2,
                'cells' => array_map(fn ($m) => ['title' => $m['title'], 'meta' => '', 'parts' => $m['parts']], $block['items']),
            ])

        @elseif ($block['type'] === 'narrative')
            @include('reports.baptism-list.partials.destaque-grid', [
                'heading' => $block['title'],
                'columns' => 2,
                'cells' => array_map(fn ($p) => ['title' => '', 'meta' => '', 'parts' => [$p]], $block['parts']),
            ])

        @elseif ($block['type'] === 'text')
            @include('reports.baptism-list.partials.destaque-grid', [
                'heading' => $block['title'] ?? 'Avisos',
                'columns' => 3,
                'cells' => array_map(fn ($n) => [
                    'title' => $n['title'],
                    'meta' => collect([$n['mode'], $n['collection_on']])->filter()->implode(' · '),
                    'parts' => $n['body'] === '' ? [] : [$n['body_html']
                        ? ['kind' => 'html', 'html' => \App\Support\SimpleRichText::toHtml($n['body'])]
                        : ['kind' => 'html', 'html' => nl2br(e($n['body']))]],
                ], $block['items']),
            ])
        @endif
    @endforeach

    <p class="closing">{{ \App\Services\BaptismListClosingNote::text($report) }}</p>
</body>
</html>
