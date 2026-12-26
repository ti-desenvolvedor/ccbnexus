@php
    $shared = $shared ?? null;
    $nonceAttr = $shared ? ' nonce="'.e($shared['nonce']).'"' : '';
    $art = $art ?? \App\Services\Agenda\AgendaReportScreen::artwork(false);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    @if ($shared)
        <meta name="referrer" content="no-referrer">
    @endif
    <title>{{ $title ?? 'Agenda' }} {{ $year }}{{ $regionalName !== '' ? ' · '.$regionalName : '' }}</title>
    <style>
        @foreach (\App\Services\Agenda\AgendaReportScreen::FONT_FACES as $face)
            @font-face { font-family: "{{ $face['family'] }}"; src: url("{{ $fontUrl($face['file']) }}") format("truetype"); font-weight: {{ $face['weight'] }}; font-style: normal; }
        @endforeach
        @include('reports.agenda.partials.year-book-styles')
        body { line-height: 1.12; }
        .mark { display: flex; align-items: center; justify-content: center; height: 6.8mm; padding-top: 0; }
        table.legend .mark { height: 3.6mm; }

        @media screen {
            html { background: #e7e5e4; }
            .stage { padding: 20px 12px 28px; overflow-x: auto; }
            .canvas { width: 210mm; margin: 0 auto; }
            .sheet {
                position: relative;
                width: 210mm;
                height: 297mm;
                margin: 0 0 18px;
                overflow: hidden;
                background: #fff;
                box-shadow: 0 1px 2px rgba(28, 25, 23, .08), 0 16px 36px -18px rgba(28, 25, 23, .35);
            }
            .sheet--cover { background: #1c3328; }
            .sheet--cover .cover { height: 297mm; }
            .sheet--inner table.page { height: 273mm; }
        }
        @media print {
            @page { size: A4 portrait; margin: 0; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .stage, .canvas { padding: 0; width: auto; zoom: 1 !important; }
            .sheet { position: relative; margin: 0; box-shadow: none; }
            .break { break-before: page; }
            .shared-bar { display: none !important; }
        }

        @if ($shared)
            html, body { -webkit-user-select: none; user-select: none; -webkit-touch-callout: none; }
            .shared-bar {
                position: sticky; top: 0; z-index: 50;
                display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 16px;
                padding: 10px clamp(12px, 3vw, 28px);
                background: #1c3328; color: #f4f1ea;
                font: 14px/1.45 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
                box-shadow: 0 10px 30px -18px rgba(28, 25, 23, .9);
            }
            .shared-bar__title { margin: 0; font-size: 15px; font-weight: 650; }
            .shared-bar__meta { margin: 2px 0 0; color: #d6cfbf; font-size: 12.5px; }
            .shared-bar__badge { display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 999px; font-size: 12px; font-weight: 650; vertical-align: 1px; }
            .shared-bar__badge--preview { background: #fde68a; color: #78350f; }
            .shared-bar__badge--approved { background: #bbf7d0; color: #14532d; }
            .shared-bar__print {
                min-height: 44px; padding: 0 16px; border: 1px solid rgba(244, 241, 234, .4); border-radius: 12px;
                background: transparent; color: inherit; font: inherit; font-weight: 650; cursor: pointer;
            }
            .shared-bar__print:hover { background: rgba(244, 241, 234, .1); }
            .shared-bar__print:focus-visible { outline: 2px solid #d6c7a1; outline-offset: 2px; }
            .sheet::after {
                content: {!! $shared['watermarkCss'] !!};
                position: absolute; top: 50%; left: 50%; z-index: 5;
                transform: translate(-50%, -50%) rotate(-35deg);
                white-space: pre; text-align: center;
                font: 700 18pt/1.35 system-ui, -apple-system, "Segoe UI", sans-serif;
                color: {{ $shared['approved'] ? 'rgba(4, 120, 87, .12)' : 'rgba(185, 28, 28, .14)' }};
                pointer-events: none;
                -webkit-print-color-adjust: exact; print-color-adjust: exact;
            }
        @endif
    </style>
</head>
<body>
@if ($shared)
    <header class="shared-bar">
        <div>
            <p class="shared-bar__title">
                {{ $title ?? 'Agenda' }} {{ $year }} · {{ $regionalName }}
                <span class="shared-bar__badge {{ $shared['approved'] ? 'shared-bar__badge--approved' : 'shared-bar__badge--preview' }}">
                    {{ $shared['approved'] ? __('Versão aprovada') : __('Prévia para revisão') }}
                </span>
            </p>
            <p class="shared-bar__meta">
                {{ $shared['revision'] }}
                @if ($shared['approvedAtLabel'])
                    · {{ __('aprovada em :at', ['at' => $shared['approvedAtLabel']]) }}
                @endif
                · {{ __('link válido até :at', ['at' => $shared['expiresLabel']]) }}
            </p>
        </div>
        <button type="button" id="shared-print" class="shared-bar__print">{{ __('Imprimir') }}</button>
    </header>
@endif
<main class="stage" id="stage">
    <div class="canvas" id="canvas">
        @include('reports.agenda.partials.year-book-pages')
    </div>
</main>
<script{!! $nonceAttr !!}>
    (function () {
        var SHEET_PX = 793.7;
        var fit = function () {
            var stage = document.getElementById('stage');
            var canvas = document.getElementById('canvas');
            var room = stage.clientWidth - 24;
            canvas.style.zoom = Math.min(1, Math.max(0.3, room / SHEET_PX));
        };
        window.addEventListener('resize', fit);
        document.addEventListener('DOMContentLoaded', fit);
        @if ($shared)
            var block = function (event) { event.preventDefault(); };
            ['contextmenu', 'copy', 'cut', 'dragstart', 'selectstart'].forEach(function (type) {
                document.addEventListener(type, block);
            });
            document.addEventListener('keydown', function (event) {
                var key = (event.key || '').toLowerCase();
                if ((event.ctrlKey || event.metaKey) && ['a', 'c', 's', 'u', 'x'].indexOf(key) !== -1) {
                    event.preventDefault();
                }
            });
            document.addEventListener('DOMContentLoaded', function () {
                document.getElementById('shared-print').addEventListener('click', function () { window.print(); });
            });
        @endif
    })();
</script>
</body>
</html>
