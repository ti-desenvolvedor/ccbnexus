@php
    $name = (string) config('app.name', 'CCB Nexus');
    $refreshSeconds = 15;
    // Não depender de DeployProgress aqui: o artisan down renderiza esta view
    // antes do restante do deploy (classe nova pode ainda não estar no servidor).
    $steps = [
        ['id' => 'tests', 'label' => 'Testes', 'hint' => 'Suíte automática antes de publicar'],
        ['id' => 'prepare', 'label' => 'Preparando', 'hint' => 'Manutenção e página de status'],
        ['id' => 'upload', 'label' => 'Enviando arquivos', 'hint' => 'Upload FTP do pacote'],
        ['id' => 'finish', 'label' => 'Finalizando', 'hint' => 'Migrate / optimize no servidor'],
        ['id' => 'live', 'label' => 'No ar', 'hint' => 'Site liberado de novo'],
    ];
    $ticks = [];
    for ($i = 0; $i < 60; $i++) {
        $a = deg2rad($i * 6);
        $inner = $i % 5 === 0 ? 43 : 47.5;
        $ticks[] = [
            'x1' => round(60 + 51 * sin($a), 2), 'y1' => round(60 - 51 * cos($a), 2),
            'x2' => round(60 + $inner * sin($a), 2), 'y2' => round(60 - $inner * cos($a), 2),
            'major' => $i % 5 === 0,
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    {{-- Fallback se o JS falhar; o poller abaixo é quem evita cache preso. --}}
    <meta http-equiv="refresh" content="{{ max(15, (int) ($retryAfter ?: 15)) }}">
    <meta name="robots" content="noindex">
    <title>Em atualização — {{ $name }}</title>
    <x-favicon />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&family=ibm-plex-mono:500,600" rel="stylesheet">
    <style>
        :root {
            --ink: #0b1220;
            --text: #0f172a;
            --muted: #64748b;
            --paper: #ffffff;
            --surface: #eef2f7;
            --accent: #1d4ed8;
            --accent-soft: #3b82f6;
            --ok: #0f766e;
            --line: rgba(15, 23, 42, 0.12);
            --mono: "IBM Plex Mono", ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            min-height: 100%;
        }

        body {
            color: var(--text);
            font-family: Figtree, ui-sans-serif, system-ui, sans-serif;
            background:
                radial-gradient(900px 480px at 100% -10%, rgba(29, 78, 216, 0.12), transparent 55%),
                radial-gradient(700px 420px at -10% 110%, rgba(59, 130, 246, 0.10), transparent 50%),
                linear-gradient(180deg, #ffffff 0%, var(--surface) 48%, #e8eef6 100%);
            display: grid;
            place-items: center;
            padding: 2rem 1.25rem;
        }

        .nx-maint {
            width: min(100%, 34rem);
            position: relative;
            display: grid;
            gap: 0.9rem;
        }

        .nx-maint__orb {
            position: absolute;
            inset: auto;
            width: 14rem;
            height: 14rem;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.22), transparent 68%);
            filter: blur(8px);
            pointer-events: none;
            z-index: 0;
            animation: nx-float 7s ease-in-out infinite;
        }

        .nx-maint__orb--a { top: -4rem; left: -3rem; }
        .nx-maint__orb--b {
            right: -4rem;
            bottom: -5rem;
            width: 11rem;
            height: 11rem;
            animation-delay: -2.5s;
            background: radial-gradient(circle, rgba(29, 78, 216, 0.18), transparent 70%);
        }

        .nx-maint__card,
        .nx-maint__progress {
            position: relative;
            z-index: 1;
            background: color-mix(in oklab, var(--paper) 88%, transparent);
            backdrop-filter: blur(14px);
            border: 1px solid var(--line);
            border-radius: 1.25rem;
            box-shadow: 0 24px 60px rgba(11, 18, 32, 0.08);
        }

        .nx-maint__card {
            text-align: center;
            padding: clamp(1.75rem, 4vw, 2.5rem);
        }

        .nx-maint__brand {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.75rem;
            text-decoration: none;
            color: inherit;
        }

        .nx-maint__mark {
            display: grid;
            place-items: center;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.65rem;
            background: var(--ink);
            color: white;
            font-weight: 800;
            letter-spacing: -0.04em;
            font-size: 0.95rem;
        }

        .nx-maint__name {
            font-weight: 700;
            font-size: 1rem;
            letter-spacing: -0.02em;
        }

        .nx-maint__pulse {
            width: 3.25rem;
            height: 3.25rem;
            margin: 0 auto 1.25rem;
            border-radius: 999px;
            border: 2px solid color-mix(in oklab, var(--accent) 35%, white);
            display: grid;
            place-items: center;
            position: relative;
        }

        .nx-maint__pulse::before {
            content: '';
            width: 0.7rem;
            height: 0.7rem;
            border-radius: 999px;
            background: var(--accent);
            box-shadow: 0 0 0 0 rgba(29, 78, 216, 0.45);
            animation: nx-beat 1.8s ease-out infinite;
        }

        .nx-maint__kicker {
            margin: 0 0 0.65rem;
            color: var(--accent);
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .nx-maint__title {
            margin: 0 0 0.85rem;
            font-size: clamp(1.65rem, 4vw, 2.15rem);
            line-height: 1.15;
            letter-spacing: -0.035em;
            font-weight: 800;
            color: var(--ink);
        }

        .nx-maint__lead {
            margin: 0 auto 1.5rem;
            max-width: 28rem;
            color: var(--muted);
            font-size: 1.02rem;
            line-height: 1.55;
        }

        .nx-maint__meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .nx-maint__chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.75rem;
            border-radius: 999px;
            background: color-mix(in oklab, var(--accent) 8%, white);
            border: 1px solid color-mix(in oklab, var(--accent) 18%, transparent);
            color: var(--ink);
            font-size: 0.82rem;
            font-weight: 600;
        }

        .nx-maint__chip span {
            width: 0.45rem;
            height: 0.45rem;
            border-radius: 999px;
            background: var(--accent-soft);
        }

        .nx-maint__actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            justify-content: center;
        }

        .nx-maint__btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.75rem;
            padding: 0.7rem 1.15rem;
            border-radius: 0.65rem;
            font-weight: 700;
            font-size: 0.95rem;
            text-decoration: none;
            border: 1px solid transparent;
            transition: transform 160ms ease, background 160ms ease, border-color 160ms ease;
        }

        .nx-maint__btn:hover { transform: translateY(-1px); }

        .nx-maint__btn--primary {
            background: var(--accent);
            color: white;
        }

        .nx-maint__btn--primary:hover {
            background: color-mix(in oklab, var(--accent) 88%, black);
        }

        .nx-maint__btn--ghost {
            background: transparent;
            color: var(--ink);
            border-color: var(--line);
        }

        .nx-maint__btn--ghost:hover {
            border-color: color-mix(in oklab, var(--accent) 35%, var(--line));
            background: color-mix(in oklab, var(--accent) 6%, white);
        }

        .nx-maint__foot {
            margin: 1.35rem 0 0;
            color: var(--muted);
            font-size: 0.85rem;
        }

        .nx-maint__progress {
            padding: 1.25rem 1.15rem 1.15rem;
            text-align: left;
        }

        .progress__head {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            align-items: baseline;
            margin-bottom: 0.9rem;
        }

        .progress__title {
            margin: 0;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .progress__eta {
            margin: 0;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--accent);
            text-align: right;
        }

        .chrono {
            display: grid;
            grid-template-columns: 116px 1fr;
            gap: 1.15rem;
            align-items: center;
            margin-bottom: 1rem;
            padding: 1.05rem 1.15rem;
            border-radius: 1.15rem;
            color: #e8eef6;
            background:
                radial-gradient(220px 140px at 18% 0%, rgba(59, 130, 246, 0.28), transparent 70%),
                linear-gradient(160deg, #152238, #0b1220);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.06), 0 14px 30px rgba(11, 18, 32, 0.18);
        }

        .chrono__dial { width: 100%; height: auto; display: block; overflow: visible; }
        .chrono__face { fill: rgba(255, 255, 255, 0.03); stroke: rgba(232, 238, 246, 0.14); stroke-width: 1; }
        .chrono__tick { stroke: rgba(232, 238, 246, 0.28); stroke-width: 1; stroke-linecap: round; }
        .chrono__tick.is-major { stroke: rgba(232, 238, 246, 0.75); stroke-width: 1.8; }
        .chrono__trail {
            fill: none;
            stroke: rgba(96, 165, 250, 0.65);
            stroke-width: 2.2;
            stroke-linecap: round;
            transform: rotate(-90deg);
            transform-origin: 60px 60px;
        }
        .chrono__hand { stroke: #93c5fd; stroke-width: 1.8; stroke-linecap: round; }
        .chrono__tail { stroke: #93c5fd; stroke-width: 3; stroke-linecap: round; }
        .chrono__pin { fill: #0b1220; stroke: #93c5fd; stroke-width: 1.6; }
        .chrono__label {
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: rgba(232, 238, 246, 0.6);
        }
        .chrono__time {
            display: flex;
            align-items: baseline;
            margin: 0.25rem 0 0.4rem;
            font-weight: 300;
            font-size: clamp(2.4rem, 10vw, 3.2rem);
            line-height: 1;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums lining-nums;
        }
        .chrono__tenth {
            font-size: .46em;
            font-weight: 400;
            color: rgba(232, 238, 246, 0.55);
            margin-left: 2px;
        }
        .chrono__meta {
            margin: 0;
            font-size: 0.82rem;
            line-height: 1.45;
            color: rgba(232, 238, 246, 0.72);
        }
        .chrono__meta strong { color: #e8eef6; font-weight: 600; }
        .chrono[data-state="idle"] .chrono__time { color: rgba(232, 238, 246, 0.45); }
        .chrono[data-state="done"] .chrono__hand,
        .chrono[data-state="done"] .chrono__tail,
        .chrono[data-state="done"] .chrono__pin { stroke: #5eead4; }
        .chrono[data-state="done"] .chrono__trail { stroke: rgba(94, 234, 212, 0.6); }
        .chrono[data-state="done"] .chrono__label { color: #5eead4; }

        @media (max-width: 420px) {
            .chrono { grid-template-columns: 84px 1fr; gap: 0.85rem; padding: 0.95rem; }
        }

        .now {
            display: grid;
            gap: 0.25rem;
            margin-bottom: 1rem;
            padding: 0.75rem 0.85rem;
            border-radius: 0.9rem;
            background: color-mix(in oklab, var(--accent) 5%, white);
            border: 1px solid color-mix(in oklab, var(--accent) 12%, transparent);
        }

        .now__label {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .now__value {
            margin: 0;
            font-size: 0.92rem;
            font-weight: 600;
            line-height: 1.4;
            color: var(--ink);
            word-break: break-word;
        }

        .now__file {
            margin: 0;
            font: 600 0.75rem/1.35 var(--mono);
            color: color-mix(in oklab, var(--ink) 55%, transparent);
            word-break: break-all;
        }

        .timeline {
            margin: 0;
            padding: 0;
            list-style: none;
            display: grid;
        }

        .step {
            position: relative;
            display: grid;
            grid-template-columns: 1.75rem 1fr;
            gap: 0.75rem;
            padding: 0 0 1rem;
        }

        .step:last-child { padding-bottom: 0; }

        .step__rail {
            position: relative;
            display: flex;
            justify-content: center;
        }

        .step__rail::before {
            content: "";
            position: absolute;
            top: 1.35rem;
            bottom: -0.15rem;
            width: 2px;
            background: rgba(15, 23, 42, 0.12);
        }

        .step:last-child .step__rail::before { display: none; }
        .step.is-done .step__rail::before { background: color-mix(in oklab, var(--ok) 45%, transparent); }
        .step.is-active .step__rail::before {
            background: linear-gradient(180deg, var(--accent), rgba(15, 23, 42, 0.12));
        }

        .step__mark {
            position: relative;
            z-index: 1;
            width: 1.35rem;
            height: 1.35rem;
            margin-top: 1px;
            border-radius: 999px;
            border: 2px solid rgba(15, 23, 42, 0.16);
            background: #fff;
            display: grid;
            place-items: center;
            font-size: 0.68rem;
            font-weight: 700;
            color: var(--muted);
        }

        .step.is-done .step__mark {
            border-color: color-mix(in oklab, var(--ok) 45%, transparent);
            background: var(--ok);
            color: #fff;
            font-size: 0.75rem;
        }

        .step.is-active .step__mark {
            border-color: var(--accent);
            background: var(--accent);
            color: #fff;
            box-shadow: 0 0 0 5px rgba(29, 78, 216, 0.14);
        }

        .step.is-active .step__mark::after {
            content: "";
            width: 0.35rem;
            height: 0.35rem;
            border-radius: 999px;
            background: #fff;
            animation: nx-blink 1s ease-in-out infinite;
        }

        .step.is-done .step__mark::after { content: none; }

        .step__label {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 700;
        }

        .step.is-pending .step__label { color: color-mix(in oklab, var(--ink) 42%, transparent); }

        .step__hint {
            margin: 0.15rem 0 0;
            font-size: 0.82rem;
            color: var(--muted);
            line-height: 1.35;
        }

        .step.is-pending .step__hint { color: color-mix(in oklab, var(--ink) 32%, transparent); }

        .step__detail {
            margin-top: 0.35rem;
            display: none;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--accent);
        }

        .step.is-active .step__detail,
        .step.is-done .step__detail.has-text { display: block; }
        .step.is-done .step__detail { color: var(--ok); }

        .step__time {
            margin-left: 0.35rem;
            padding: 0.05rem 0.4rem;
            border-radius: 999px;
            font: 600 0.7rem/1.6 Figtree, sans-serif;
            font-variant-numeric: tabular-nums;
            background: color-mix(in oklab, var(--ok) 10%, white);
            color: var(--ok);
            vertical-align: 1px;
        }

        .step__time:empty { display: none; }

        .meter-wrap {
            margin-top: 1rem;
            display: grid;
            gap: 0.5rem;
        }

        .deploy__meter {
            margin: 0;
            padding: 0.75rem 0.85rem;
            border-radius: 0.85rem;
            background: var(--ink);
            color: #e8eef6;
            font: 700 0.75rem/1.35 var(--mono);
            letter-spacing: 0.02em;
            overflow-x: auto;
            white-space: nowrap;
        }

        .load {
            width: 100%;
            height: 6px;
            border-radius: 999px;
            background: color-mix(in oklab, var(--accent) 14%, white);
            overflow: hidden;
        }

        .load__bar {
            display: block;
            height: 100%;
            width: 0%;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--accent-soft), var(--accent));
            transition: width .35s ease;
        }

        .load.is-indeterminate .load__bar {
            width: 36%;
            animation: nx-slide {{ $refreshSeconds }}s linear infinite;
            transition: none;
        }

        .stats {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem 0.9rem;
            margin-top: 0.25rem;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--muted);
        }

        .stats strong { color: var(--ink); font-weight: 700; }

        .progress__note {
            margin: 0.9rem 0 0;
            font-size: 0.8rem;
            color: var(--muted);
            text-align: center;
        }

        @keyframes nx-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(10px); }
        }

        @keyframes nx-beat {
            0% { box-shadow: 0 0 0 0 rgba(29, 78, 216, 0.45); }
            70% { box-shadow: 0 0 0 14px rgba(29, 78, 216, 0); }
            100% { box-shadow: 0 0 0 0 rgba(29, 78, 216, 0); }
        }

        @keyframes nx-blink {
            0%, 100% { opacity: 1; }
            50% { opacity: .35; }
        }

        @keyframes nx-slide {
            0% { transform: translateX(-120%); }
            100% { transform: translateX(320%); }
        }

        @media (prefers-reduced-motion: reduce) {
            .nx-maint__orb,
            .nx-maint__pulse::before,
            .nx-maint__btn,
            .step.is-active .step__mark::after,
            .load.is-indeterminate .load__bar {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="nx-maint">
        <div class="nx-maint__orb nx-maint__orb--a" aria-hidden="true"></div>
        <div class="nx-maint__orb nx-maint__orb--b" aria-hidden="true"></div>

        <main class="nx-maint__card" role="status" aria-live="polite">
            <div class="nx-maint__brand">
                <span class="nx-maint__mark" aria-hidden="true">CCB</span>
                <span class="nx-maint__name">{{ $name }}</span>
            </div>

            <div class="nx-maint__pulse" aria-hidden="true"></div>

            <p class="nx-maint__kicker">Em atualização</p>
            <h1 class="nx-maint__title">Melhorias a caminho.</h1>
            <p class="nx-maint__lead" id="deploy-fallback">
                Estamos publicando uma nova versão do sistema. Em poucos minutos volta tudo ao normal.
                Pode deixar esta página aberta: ela volta sozinha.
            </p>

            <div class="nx-maint__meta">
                <div class="nx-maint__chip"><span aria-hidden="true"></span> Deploy em curso</div>
                <div class="nx-maint__chip"><span aria-hidden="true"></span> Volta automática</div>
            </div>

            <div class="nx-maint__actions">
                <a class="nx-maint__btn nx-maint__btn--primary" id="nx-maint-retry" href="{{ url('/') }}">Tentar novamente</a>
            </div>

            <p class="nx-maint__foot" id="nx-maint-status" aria-live="polite">
                Verificando automaticamente quando o site voltar…
            </p>
            <p class="nx-maint__foot" style="margin-top: 0.5rem">
                {{ __('Obrigado pela paciência.') }}
            </p>
        </main>

        <section class="nx-maint__progress" id="deploy-card" aria-label="Andamento do deploy">
            <div class="progress__head">
                <p class="progress__title">Deploy ao vivo</p>
                <p class="progress__eta" id="deploy-eta">Estimativa: 15–40s</p>
            </div>

            <div class="chrono" id="deploy-chrono" data-state="idle" role="timer" aria-label="Tempo de deploy">
                <svg class="chrono__dial" viewBox="0 0 120 120" aria-hidden="true">
                    <circle class="chrono__face" cx="60" cy="60" r="56" />
                    @foreach ($ticks as $tick)
                        <line class="chrono__tick {{ $tick['major'] ? 'is-major' : '' }}" x1="{{ $tick['x1'] }}" y1="{{ $tick['y1'] }}" x2="{{ $tick['x2'] }}" y2="{{ $tick['y2'] }}" />
                    @endforeach
                    <circle class="chrono__trail" id="chrono-trail" cx="60" cy="60" r="56" pathLength="1000" stroke-dasharray="0 1000" />
                    <g id="chrono-hand" transform="rotate(0 60 60)">
                        <line class="chrono__tail" x1="60" y1="60" x2="60" y2="70" />
                        <line class="chrono__hand" x1="60" y1="60" x2="60" y2="11" />
                    </g>
                    <circle class="chrono__pin" cx="60" cy="60" r="3.6" />
                </svg>
                <div>
                    <span class="chrono__label" id="chrono-label">Tempo de deploy</span>
                    <div class="chrono__time"><span id="chrono-main">--:--</span><span class="chrono__tenth" id="chrono-tenth">.-</span></div>
                    <p class="chrono__meta" id="chrono-meta">Aguardando o início do deploy…</p>
                </div>
            </div>

            <div class="now" aria-live="polite">
                <span class="now__label">Executando agora</span>
                <p class="now__value" id="deploy-activity">Aguardando primeiro sinal do deploy…</p>
                <p class="now__file" id="deploy-file" hidden></p>
            </div>

            <ol class="timeline" id="deploy-timeline">
                @foreach ($steps as $index => $step)
                    @php $state = $index === 0 ? 'done' : ($index === 1 ? 'active' : 'pending'); @endphp
                    <li class="step is-{{ $state }}" data-step="{{ $step['id'] }}">
                        <div class="step__rail">
                            <span class="step__mark" aria-hidden="true">{{ $state === 'done' ? '✓' : ($state === 'active' ? '' : $index + 1) }}</span>
                        </div>
                        <div class="step__body">
                            <p class="step__label">{{ $step['label'] }}<span class="step__time" data-time></span></p>
                            <p class="step__hint">{{ $step['hint'] }}</p>
                            <p class="step__detail {{ $state === 'active' ? 'has-text' : '' }}" data-detail>{{ $state === 'active' ? 'Estimativa: 15–40s' : '' }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="meter-wrap">
                <pre class="deploy__meter" id="deploy-meter">0/0 [------------------------]  0%</pre>
                <div class="load is-indeterminate" id="deploy-load" role="progressbar" aria-label="Andamento do envio" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                    <span class="load__bar" id="deploy-bar"></span>
                </div>
                <div class="stats">
                    <span>Enviados <strong id="deploy-current">0</strong>/<strong id="deploy-total">0</strong></span>
                    <span>Faltam <strong id="deploy-remaining">—</strong></span>
                    <span><strong id="deploy-percent">0%</strong></span>
                </div>
            </div>
            <p class="progress__note">Atualiza sozinha · acompanhe o passo e o arquivo em execução</p>
        </section>
    </div>
    <script>
        (function () {
            var home = @json(url('/'));
            var statusEl = document.getElementById('nx-maint-status');
            var retryEl = document.getElementById('nx-maint-retry');
            var checking = false;

            function withBust(url) {
                return url + (url.indexOf('?') === -1 ? '?' : '&') + '__alive=' + Date.now();
            }

            function goHome() {
                window.location.replace(withBust(home));
            }

            if (retryEl) {
                retryEl.addEventListener('click', function (event) {
                    event.preventDefault();
                    goHome();
                });
            }

            function checkAlive() {
                if (checking || document.hidden) {
                    return;
                }

                checking = true;

                fetch(withBust(home), {
                    method: 'GET',
                    cache: 'no-store',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'text/html' },
                }).then(function (response) {
                    if (response.status !== 503) {
                        if (statusEl) {
                            statusEl.textContent = 'Site no ar — redirecionando…';
                        }
                        goHome();
                        return;
                    }

                    if (statusEl) {
                        statusEl.textContent = 'Ainda em atualização — nova verificação em breve…';
                    }
                }).catch(function () {
                    if (statusEl) {
                        statusEl.textContent = 'Sem resposta ainda — continuando a verificar…';
                    }
                }).finally(function () {
                    checking = false;
                });
            }

            setTimeout(checkAlive, 2500);
            setInterval(checkAlive, 8000);
            document.addEventListener('visibilitychange', function () {
                if (! document.hidden) {
                    checkAlive();
                }
            });

            var meter = document.getElementById('deploy-meter');
            var activity = document.getElementById('deploy-activity');
            var fileEl = document.getElementById('deploy-file');
            var etaEl = document.getElementById('deploy-eta');
            var bar = document.getElementById('deploy-bar');
            var load = document.getElementById('deploy-load');
            var fallback = document.getElementById('deploy-fallback');
            var timeline = document.getElementById('deploy-timeline');
            var currentEl = document.getElementById('deploy-current');
            var totalEl = document.getElementById('deploy-total');
            var remainingEl = document.getElementById('deploy-remaining');
            var percentEl = document.getElementById('deploy-percent');
            var progressTimer = null;

            // Cronômetro: tempo do deploy (relógio monotônico) + idade do JSON
            // medida pelo servidor (Date − Last-Modified). Entre polls usa performance.now().
            var chrono = document.getElementById('deploy-chrono');
            var chronoMain = document.getElementById('chrono-main');
            var chronoTenth = document.getElementById('chrono-tenth');
            var chronoMeta = document.getElementById('chrono-meta');
            var chronoLabel = document.getElementById('chrono-label');
            var chronoHand = document.getElementById('chrono-hand');
            var chronoTrail = document.getElementById('chrono-trail');
            var stepNames = @json(collect($steps)->pluck('label', 'id'));
            var clock = { base: null, perf: 0, stepBase: null, stepPerf: 0, step: '', frozen: null, startedAt: null, shown: 0, updatedAt: null };

            function pad(n) { return (n < 10 ? '0' : '') + n; }
            function formatClock(ms) {
                var total = Math.floor(ms / 1000);
                var h = Math.floor(total / 3600), m = Math.floor((total % 3600) / 60), s = total % 60;
                return (h > 0 ? h + ':' + pad(m) : pad(m)) + ':' + pad(s);
            }
            function formatShort(ms) {
                if (ms < 60000) {
                    return (ms / 1000).toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + 's';
                }
                var s = Math.round(ms / 1000);
                return Math.floor(s / 60) + 'm ' + pad(s % 60) + 's';
            }

            function syncClock(data, res) {
                if (typeof data.elapsed_ms !== 'number') return;
                if (data.started_at) clock.startedAt = data.started_at;

                if (data.status === 'done') {
                    clock.frozen = data.elapsed_ms;
                    return;
                }
                clock.frozen = null;

                var age = 0;
                var serverNow = Date.parse(res.headers.get('Date') || '');
                var modified = Date.parse(res.headers.get('Last-Modified') || '');
                var fresh = data.updated_at !== clock.updatedAt;
                clock.updatedAt = data.updated_at;
                if (!isNaN(serverNow) && !isNaN(modified)) {
                    age = Math.max(0, Math.min(serverNow - modified, 600000));
                } else if (!fresh && clock.base !== null) {
                    return;
                }

                var now = performance.now();
                var server = data.elapsed_ms + age;
                var predicted = clock.base === null ? null : clock.base + (now - clock.perf);
                if (predicted === null || Math.abs(server - predicted) > 1500) {
                    clock.base = server;
                    clock.perf = now;
                }

                if (typeof data.step_elapsed_ms === 'number') {
                    var stepServer = data.step_elapsed_ms + age;
                    var stepPredicted = clock.stepBase === null ? null : clock.stepBase + (now - clock.stepPerf);
                    if (data.step !== clock.step || stepPredicted === null || Math.abs(stepServer - stepPredicted) > 1500) {
                        clock.stepBase = stepServer;
                        clock.stepPerf = now;
                        clock.step = data.step;
                    }
                }
            }

            function renderClock() {
                if (!chrono) return;
                var now = performance.now();
                var done = clock.frozen !== null;
                var ms = done ? clock.frozen : (clock.base === null ? null : clock.base + (now - clock.perf));

                if (ms === null) {
                    requestAnimationFrame(renderClock);
                    return;
                }
                if (!done && ms < clock.shown && clock.shown - ms < 5000) ms = clock.shown;
                clock.shown = ms;

                chrono.dataset.state = done ? 'done' : 'running';
                chronoMain.textContent = formatClock(ms);
                chronoTenth.textContent = '.' + Math.floor((ms % 1000) / 100);

                var sweep = (ms % 60000) / 60000;
                chronoHand.setAttribute('transform', 'rotate(' + (sweep * 360).toFixed(2) + ' 60 60)');
                var trail = done ? 1000 : Math.round(sweep * 1000);
                chronoTrail.setAttribute('stroke-dasharray', trail + ' 1000');

                var start = clock.startedAt ? new Date(clock.startedAt) : null;
                var startLabel = start && !isNaN(start) ? 'início às <strong>' + start.toLocaleTimeString('pt-BR') + '</strong>' : '';
                if (done) {
                    chronoLabel.textContent = 'Deploy concluído';
                    chronoMeta.innerHTML = 'Levou <strong>' + formatShort(ms) + '</strong>' + (startLabel ? ' · ' + startLabel : '');
                } else {
                    var stepMs = clock.stepBase === null ? null : clock.stepBase + (now - clock.stepPerf);
                    var stepName = stepNames[clock.step] || 'Etapa atual';
                    chronoMeta.innerHTML = '<strong>' + stepName + '</strong>' + (stepMs !== null ? ' há ' + formatClock(stepMs) : '')
                        + (startLabel ? '<br>' + startLabel : '');
                }

                if (!done) requestAnimationFrame(renderClock);
            }
            requestAnimationFrame(renderClock);

            function setStepState(el, state, index) {
                el.classList.remove('is-pending', 'is-active', 'is-done');
                el.classList.add('is-' + state);
                var mark = el.querySelector('.step__mark');
                if (!mark) return;
                if (state === 'done') mark.textContent = '✓';
                else if (state === 'active') mark.textContent = '';
                else mark.textContent = String(index + 1);
            }

            function applySteps(steps) {
                if (!timeline || !Array.isArray(steps)) return;
                var nodes = timeline.querySelectorAll('.step');
                steps.forEach(function (step, index) {
                    var el = timeline.querySelector('[data-step="' + step.id + '"]') || nodes[index];
                    if (!el) return;
                    setStepState(el, step.state || 'pending', index);
                    var detail = el.querySelector('[data-detail]');
                    if (!detail) return;
                    var text = step.detail || '';
                    detail.textContent = text;
                    detail.classList.toggle('has-text', !!text);
                    var time = el.querySelector('[data-time]');
                    if (time) time.textContent = typeof step.duration_ms === 'number' ? formatShort(step.duration_ms) : '';
                });
            }

            function apply(data) {
                if (!data || typeof data !== 'object') return false;

                if (Array.isArray(data.steps)) applySteps(data.steps);

                var percent = typeof data.percent === 'number' ? data.percent : 0;
                var current = typeof data.current === 'number' ? data.current : 0;
                var total = typeof data.total === 'number' ? data.total : 0;
                var remaining = typeof data.remaining === 'number' ? data.remaining : Math.max(0, total - current);

                if (typeof data.meter === 'string' && data.meter && meter) meter.textContent = data.meter;
                if (activity) activity.textContent = data.activity || data.message || 'Atualizando…';
                if (etaEl) etaEl.textContent = data.eta_label || (data.status === 'starting' ? 'Estimativa: 15–40s' : '—');
                if (fallback && data.message) fallback.textContent = data.message;
                if (currentEl) currentEl.textContent = String(current);
                if (totalEl) totalEl.textContent = String(total);
                if (remainingEl) remainingEl.textContent = total > 0 ? String(remaining) : '—';
                if (percentEl) percentEl.textContent = percent + '%';

                if (load && bar) {
                    var determinate = data.status === 'uploading' || data.status === 'finishing' || data.status === 'done';
                    load.classList.toggle('is-indeterminate', !determinate && percent <= 0);
                    if (determinate || percent > 0) {
                        bar.style.width = Math.max(0, Math.min(100, percent)) + '%';
                        bar.style.transform = '';
                    }
                    load.setAttribute('aria-valuenow', String(percent));
                }

                return true;
            }

            function pollProgress() {
                fetch('/deploy-progress.json?t=' + Date.now(), { cache: 'no-store', credentials: 'same-origin' })
                    .then(function (res) {
                        if (!res.ok) return null;
                        return res.json().then(function (data) {
                            if (data && typeof data === 'object') syncClock(data, res);
                            return data;
                        });
                    })
                    .then(function (data) {
                        if (!apply(data)) return;
                        if (data.status === 'done') requestAnimationFrame(renderClock);
                        if (data.status === 'done' && progressTimer) {
                            clearInterval(progressTimer);
                            progressTimer = null;
                        }
                    })
                    .catch(function () {});
            }

            pollProgress();
            progressTimer = setInterval(pollProgress, 1200);

            // Nome do arquivo em envio: só para super-admin logado. Qualquer recusa encerra a consulta.
            var detailUrl = @json(url('/deploy/progresso-detalhado'));
            var detailTimer = null;
            function stopDetail() {
                if (detailTimer) clearInterval(detailTimer);
                detailTimer = null;
                if (fileEl) { fileEl.hidden = true; fileEl.textContent = ''; }
            }
            function pollDetail() {
                fetch(detailUrl + '?t=' + Date.now(), {
                    cache: 'no-store',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                }).then(function (res) {
                    if (!res.ok) { stopDetail(); return null; }
                    return res.json();
                }).then(function (data) {
                    if (!data || !fileEl) return;
                    fileEl.hidden = !data.current_file;
                    fileEl.textContent = data.current_file || '';
                }).catch(stopDetail);
            }
            pollDetail();
            detailTimer = setInterval(pollDetail, 2500);
        })();
    </script>
</body>
</html>
