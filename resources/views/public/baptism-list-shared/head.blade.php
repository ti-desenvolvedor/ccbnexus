<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="referrer" content="no-referrer">
<meta name="theme-color" content="#0b1220">
<title>{{ __('Lista de Batismos e Diversos') }} · {{ $report->issue_date->format('d/m/Y') }} · R{{ sprintf('%02d', $report->revision) }}</title>
<style>
    :root {
        --ink: #0b1220;
        --ink-2: #131c2e;
        --ink-line: rgba(226, 232, 240, .12);
        --ivory: #ecebe6;
        --paper-shadow: 0 1px 2px rgba(11, 18, 32, .08), 0 18px 40px -18px rgba(11, 18, 32, .35);
        --champagne: #d9bf86;
        --text-soft: #b6c0d1;
        --ui: 14px/1.45 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }
    html, body {
        -webkit-user-select: none;
        user-select: none;
        -webkit-touch-callout: none;
    }
    html { background: var(--ivory) !important; }
    body { padding: 0 !important; }
    img { pointer-events: none; -webkit-user-drag: none; }

    /* Barra */
    .shared-bar {
        position: sticky;
        top: 0;
        z-index: 50;
        padding: 12px clamp(14px, 3vw, 28px);
        padding-top: max(12px, env(safe-area-inset-top));
        background: var(--ink);
        color: #f1f5f9;
        font: var(--ui);
        border-bottom: 1px solid rgba(217, 191, 134, .28);
        box-shadow: 0 10px 30px -18px rgba(11, 18, 32, .9);
    }
    .shared-bar__row {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px 20px;
        max-width: 1440px;
        margin: 0 auto;
    }
    .shared-bar__brand { display: flex; flex: 1 1 auto; align-items: center; gap: 12px; min-width: 0; }
    .shared-bar__mark {
        display: inline-flex;
        flex: none;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: var(--ink-2);
        color: var(--champagne);
        box-shadow: inset 0 0 0 1px rgba(217, 191, 134, .35);
    }
    .shared-bar__title { margin: 0; font-size: 15px; font-weight: 650; letter-spacing: -.005em; color: #fff; }
    .shared-bar__meta { margin: 2px 0 0; color: var(--text-soft); font-size: 12.5px; font-variant-numeric: tabular-nums; }
    .shared-bar__chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-left: 8px;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 650;
        letter-spacing: .02em;
        vertical-align: 1px;
    }
    .shared-bar__chip--draft { background: rgba(217, 191, 134, .16); color: var(--champagne); box-shadow: inset 0 0 0 1px rgba(217, 191, 134, .35); }
    .shared-bar__chip--ok { background: rgba(16, 185, 129, .16); color: #6ee7b7; box-shadow: inset 0 0 0 1px rgba(110, 231, 183, .35); }
    .shared-bar__chip--lg { margin-left: 0; padding: 0 14px; min-height: 44px; font-size: 13px; border-radius: 12px; }
    .shared-bar__actions { display: flex; flex: 0 0 auto; flex-wrap: nowrap; align-items: center; justify-content: flex-end; gap: 8px; }
    @media (max-width: 1240px) {
        .shared-bar__btn--compact { width: 44px; padding: 0; }
        .shared-bar__btn--compact .shared-bar__label { display: none; }
        .shared-bar__btn--compact .shared-bar__count { position: absolute; top: -5px; right: -5px; }
        .shared-bar__btn--compact { position: relative; }
    }
    @media (max-width: 820px) {
        .shared-bar__row { flex-wrap: wrap; }
        .shared-bar__actions { flex-wrap: wrap; }
    }
    .shared-bar__btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 0 16px;
        border: 0;
        border-radius: 12px;
        font: var(--ui);
        font-weight: 650;
        text-decoration: none;
        cursor: pointer;
        transition: background-color .18s ease-out, box-shadow .18s ease-out, transform .18s ease-out;
    }
    .shared-bar__btn:active { transform: translateY(1px); }
    .shared-bar__btn:focus-visible, .shared-zoom button:focus-visible, .shared-modal button:focus-visible {
        outline: 2px solid var(--champagne);
        outline-offset: 2px;
    }
    .shared-bar__btn--print { background: #f8f6f0; color: var(--ink); }
    .shared-bar__btn--print:hover { background: #fff; }
    .shared-bar__btn--ghost { background: transparent; color: #f1f5f9; box-shadow: inset 0 0 0 1px rgba(241, 245, 249, .28); }
    .shared-bar__btn--ghost:hover { background: rgba(241, 245, 249, .08); }
    .shared-bar__btn--check { background: #10b981; color: #022c22; }
    .shared-bar__btn--check:hover { background: #34d399; }
    .shared-bar__btn--approve { background: var(--champagne); color: var(--ink); }
    .shared-bar__btn--approve:hover { background: #e6cf9c; }
    .shared-bar__note { color: var(--text-soft); font-size: 13px; }
    .shared-bar__flash {
        max-width: 1440px;
        margin: 10px auto 0;
        padding: 9px 14px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
    }
    .shared-bar__flash--ok { background: rgba(16, 185, 129, .14); color: #a7f3d0; box-shadow: inset 0 0 0 1px rgba(110, 231, 183, .3); }
    .shared-bar__flash--error { background: rgba(244, 63, 94, .14); color: #fecdd3; box-shadow: inset 0 0 0 1px rgba(253, 164, 175, .3); }

    .shared-bar__count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background: #e11d48;
        color: #fff;
        font-size: 11.5px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }
    .shared-bar__count--done { background: #10b981; color: #022c22; }
    .shared-bar__btn[aria-pressed="true"] { background: var(--champagne); color: var(--ink); box-shadow: none; }
    .shared-bar__hint {
        max-width: 1440px;
        margin: 10px auto 0;
        padding: 9px 14px;
        border-radius: 10px;
        background: rgba(217, 191, 134, .14);
        color: var(--champagne);
        box-shadow: inset 0 0 0 1px rgba(217, 191, 134, .35);
        font-size: 13px;
        font-weight: 600;
    }
    .shared-bar__hint[hidden] { display: none; }

    /* Apontamentos */
    .shared-annotating .sheet-page { cursor: crosshair; outline: 2px dashed rgba(184, 148, 76, .75); outline-offset: 4px; }
    .shared-pin {
        position: absolute;
        z-index: 6;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        padding: 0;
        transform: translate(-50%, -50%);
        border: 2px solid #fff;
        border-radius: 999px;
        background: #e11d48;
        color: #fff;
        font: 700 12px/1 system-ui, -apple-system, "Segoe UI", sans-serif;
        font-variant-numeric: tabular-nums;
        box-shadow: 0 2px 4px rgba(11, 18, 32, .25), 0 6px 16px -6px rgba(225, 29, 72, .6);
        cursor: pointer;
        transition: transform .18s cubic-bezier(.16, 1, .3, 1);
    }
    .shared-pin:hover { transform: translate(-50%, -50%) scale(1.12); }
    .shared-pin:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
    .shared-pin--resolved { background: #059669; opacity: .7; box-shadow: 0 2px 4px rgba(11, 18, 32, .2); }
    .shared-pin--draft { background: var(--ink); animation: shared-pin-in .3s cubic-bezier(.16, 1, .3, 1); }
    .shared-pin--focus { animation: shared-pin-pulse 1.4s ease-out 1; }
    @keyframes shared-pin-in { from { transform: translate(-50%, -50%) scale(.4); opacity: 0; } }
    @keyframes shared-pin-pulse {
        0% { box-shadow: 0 0 0 0 rgba(225, 29, 72, .55); }
        100% { box-shadow: 0 0 0 18px rgba(225, 29, 72, 0); }
    }
    .shared-notes {
        position: fixed;
        top: 96px;
        right: 16px;
        bottom: 88px;
        z-index: 56;
        display: flex;
        flex-direction: column;
        width: min(380px, calc(100vw - 32px));
        border-radius: 18px;
        background: #fff;
        color: var(--ink);
        font: var(--ui);
        box-shadow: 0 0 0 1px rgba(11, 18, 32, .06), 0 24px 60px -24px rgba(11, 18, 32, .55);
        animation: shared-modal-in .24s cubic-bezier(.16, 1, .3, 1);
    }
    .shared-notes[hidden] { display: none; }
    .shared-notes__head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 16px 12px 20px;
        border-bottom: 1px solid #f1f5f9;
    }
    .shared-notes__title { margin: 0; font-size: 15px; font-weight: 700; }
    .shared-notes__sub { margin: 2px 0 0; color: #64748b; font-size: 12.5px; }
    .shared-notes__close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        margin: -8px -6px 0 0;
        border: 0;
        border-radius: 12px;
        background: transparent;
        color: #64748b;
        cursor: pointer;
    }
    .shared-notes__close:hover { background: #f1f5f9; }
    .shared-notes__list { flex: 1; margin: 0; padding: 8px; overflow-y: auto; list-style: none; }
    .shared-note { display: flex; gap: 12px; padding: 12px; border-radius: 14px; transition: background-color .2s ease-out; }
    .shared-note + .shared-note { margin-top: 2px; }
    .shared-note--active { background: #fbf6ea; }
    .shared-note__locate { flex: none; padding: 0; border: 0; background: none; cursor: pointer; border-radius: 999px; }
    .shared-note__num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 999px;
        background: #e11d48;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }
    .shared-note--resolved .shared-note__num { background: #059669; }
    .shared-note__main { min-width: 0; flex: 1; }
    .shared-note__meta { margin: 3px 0 2px; color: #8a6a2b; font-size: 11.5px; font-weight: 650; letter-spacing: .01em; }
    .shared-note__body { margin: 0; font-size: 14px; line-height: 1.5; white-space: pre-line; overflow-wrap: anywhere; }
    .shared-note--resolved .shared-note__body { color: #64748b; text-decoration: line-through; text-decoration-color: rgba(100, 116, 139, .5); }
    .shared-note__by { margin: 4px 0 0; color: #64748b; font-size: 12px; }
    .shared-note__ok { color: #047857; font-weight: 600; }
    .shared-note__actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .shared-note__actions form { margin: 0; }
    .shared-note__btn {
        min-height: 36px;
        padding: 0 12px;
        border: 0;
        border-radius: 10px;
        background: #f1f5f9;
        color: #334155;
        font: var(--ui);
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
    }
    .shared-note__btn:hover { background: #e2e8f0; }
    .shared-note__btn--ok { background: #ecfdf5; color: #047857; }
    .shared-note__btn--ok:hover { background: #d1fae5; }
    .shared-note__btn--danger { background: transparent; color: #be123c; }
    .shared-note__btn--danger:hover { background: #fff1f2; }
    .shared-note__btn:focus-visible, .shared-note__locate:focus-visible, .shared-notes__close:focus-visible { outline: 2px solid var(--champagne); outline-offset: 2px; }

    /* Palco e zoom */
    .shared-stage { overflow-x: auto; padding: 28px 16px 8px; }
    .shared-footer {
        padding: 20px 16px calc(96px + env(safe-area-inset-bottom));
        border-top: 1px solid rgba(11, 18, 32, .08);
        color: #5b6474;
        font: 12.5px/1.6 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        text-align: center;
    }
    .shared-footer p { margin: 0; }
    .shared-footer span { margin: 0 6px; color: #b7a172; }
    .shared-footer a {
        color: var(--ink);
        font-weight: 650;
        text-decoration: underline;
        text-decoration-color: rgba(183, 161, 114, .7);
        text-underline-offset: 3px;
        border-radius: 4px;
        transition: text-decoration-color .15s ease-out;
    }
    .shared-footer a:hover { text-decoration-color: var(--ink); }
    .shared-footer a:focus-visible { outline: 2px solid #b7a172; outline-offset: 2px; }
    .shared-canvas { width: max-content; margin: 0 auto; zoom: 1; }
    .shared-canvas > .verso { display: none; }
    .sheet-page { overflow: hidden; box-shadow: var(--paper-shadow) !important; margin-bottom: 28px !important; }
    .shared-zoom {
        position: fixed;
        left: 50%;
        bottom: max(18px, env(safe-area-inset-bottom));
        z-index: 55;
        display: flex;
        align-items: center;
        gap: 2px;
        padding: 4px;
        transform: translateX(-50%);
        border-radius: 16px;
        background: var(--ink);
        color: #f1f5f9;
        font: var(--ui);
        box-shadow: 0 1px 0 rgba(217, 191, 134, .25) inset, 0 16px 36px -14px rgba(11, 18, 32, .75);
    }
    .shared-zoom button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 44px;
        height: 44px;
        padding: 0 10px;
        border: 0;
        border-radius: 12px;
        background: transparent;
        color: inherit;
        font: inherit;
        font-weight: 650;
        font-variant-numeric: tabular-nums;
        cursor: pointer;
        transition: background-color .15s ease-out;
    }
    .shared-zoom button:hover { background: rgba(241, 245, 249, .1); }
    .shared-zoom button:disabled { opacity: .35; cursor: default; background: transparent; }
    .shared-zoom__level { min-width: 64px !important; }
    .shared-zoom__sep { width: 1px; height: 24px; margin: 0 4px; background: var(--ink-line); }

    /* Marca d'água */
    .sheet-page::after {
        content: {!! $watermarkCss !!};
        position: absolute;
        top: 50%;
        left: 50%;
        z-index: 5;
        transform: translate(-50%, -50%) rotate(-35deg);
        white-space: pre;
        text-align: center;
        font: 700 20pt/1.35 system-ui, -apple-system, "Segoe UI", sans-serif;
        letter-spacing: .03em;
        color: {{ $approved ? 'rgba(4, 120, 87, .12)' : 'rgba(185, 28, 28, .14)' }};
        pointer-events: none;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* Modal */
    .shared-modal {
        width: min(440px, calc(100vw - 32px));
        padding: 0;
        border: 0;
        border-radius: 20px;
        background: #fff;
        color: var(--ink);
        font: var(--ui);
        box-shadow: 0 0 0 1px rgba(11, 18, 32, .06), 0 30px 70px -20px rgba(11, 18, 32, .55);
    }
    .shared-modal[open] { animation: shared-modal-in .26s cubic-bezier(.16, 1, .3, 1); }
    .shared-modal::backdrop { background: rgba(11, 18, 32, .55); backdrop-filter: blur(3px); }
    .shared-modal[open]::backdrop { animation: shared-fade .2s ease-out; }
    @keyframes shared-modal-in {
        from { opacity: 0; transform: translateY(10px) scale(.97); }
        to { opacity: 1; transform: none; }
    }
    @keyframes shared-fade { from { opacity: 0; } to { opacity: 1; } }
    .shared-modal form { margin: 0; }
    .shared-modal__body { display: flex; gap: 16px; padding: 26px 26px 20px; }
    .shared-modal__icon {
        display: inline-flex;
        flex: none;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 16px;
    }
    .shared-modal__icon--check { background: #ecfdf5; color: #047857; box-shadow: inset 0 0 0 1px #a7f3d0; }
    .shared-modal__icon--approve { background: #fbf6ea; color: #8a6a2b; box-shadow: inset 0 0 0 1px #ead9b0; }
    .shared-modal__title { margin: 2px 0 6px; font-size: 17px; font-weight: 700; letter-spacing: -.01em; }
    .shared-modal__text { margin: 0; color: #475569; font-size: 14px; line-height: 1.55; }
    .shared-modal__text strong { color: var(--ink); }
    .shared-modal__footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 8px;
        padding: 14px 20px 20px;
        border-top: 1px solid #f1f5f9;
        background: #fafaf8;
        border-radius: 0 0 20px 20px;
    }
    .shared-modal__btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 0 18px;
        border: 0;
        border-radius: 12px;
        font: var(--ui);
        font-weight: 650;
        cursor: pointer;
        transition: background-color .15s ease-out;
    }
    .shared-modal__btn--cancel { background: #fff; color: #334155; box-shadow: inset 0 0 0 1px #e2e8f0; }
    .shared-modal__btn--cancel:hover { background: #f8fafc; }
    .shared-modal__btn--check { background: #059669; color: #fff; }
    .shared-modal__btn--check:hover { background: #047857; }
    .shared-modal__btn--approve { background: var(--ink); color: #f8f6f0; }
    .shared-modal__btn--approve:hover { background: #1c2740; }
    .shared-modal__btn:disabled { opacity: .6; cursor: progress; }
    .shared-modal__icon--note { background: #fff1f2; color: #be123c; box-shadow: inset 0 0 0 1px #fecdd3; }
    .shared-modal__grow { flex: 1; min-width: 0; }
    .shared-modal__label { display: block; margin: 14px 0 6px; font-size: 13px; font-weight: 650; color: var(--ink); }
    .shared-modal__textarea {
        box-sizing: border-box;
        width: 100%;
        min-height: 104px;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #fafaf8;
        color: var(--ink);
        font: var(--ui);
        resize: vertical;
        -webkit-user-select: text;
        user-select: text;
    }
    .shared-modal__textarea:focus { outline: none; border-color: #b7a172; box-shadow: 0 0 0 3px rgba(217, 191, 134, .35); background: #fff; }
    .shared-modal__input { min-height: 44px; resize: none; }
    .shared-modal__counter { margin: 4px 0 0; color: #94a3b8; font-size: 12px; text-align: right; font-variant-numeric: tabular-nums; }
    .shared-modal__warn { margin: 12px 0 0; padding: 8px 12px; border-radius: 10px; background: #fff7ed; color: #9a3412; font-size: 13px; font-weight: 600; }

    /* Escudo de captura */
    .shared-shielded .sheet-page { visibility: hidden; }
    .shared-shielded body::after {
        content: "Captura de tela não é permitida nesta página.";
        position: fixed;
        top: 50%;
        left: 50%;
        z-index: 60;
        transform: translate(-50%, -50%);
        padding: 16px 24px;
        border-radius: 14px;
        background: var(--ink);
        color: #f1f5f9;
        font: 600 16px/1.4 system-ui, -apple-system, "Segoe UI", sans-serif;
        box-shadow: 0 12px 32px -8px rgba(11, 18, 32, .5);
    }

    @media (max-width: 640px) {
        .shared-bar__mark { display: none; }
        .shared-bar__title { font-size: 14px; }
        .shared-bar__actions { width: 100%; }
        .shared-bar__actions > * { flex: 1 1 auto; }
        .shared-bar__actions form, .shared-bar__actions .shared-bar__btn { width: 100%; }
        .shared-bar__actions .shared-bar__btn--compact { width: auto; flex: 0 0 44px; }
        .shared-stage { padding: 16px 8px 4px; }
        .shared-modal__body { padding: 22px 20px 16px; }
        .shared-modal__footer > * { flex: 1 1 auto; }
        .shared-notes { top: auto; left: 8px; right: 8px; bottom: 80px; width: auto; max-height: 62vh; }
    }
    @media (prefers-reduced-motion: reduce) {
        .shared-modal[open], .shared-modal[open]::backdrop { animation: none; }
    }
    @media print {
        @page { size: A4; margin: 0; }
        html { background: #fff !important; }
        .shared-bar, .shared-zoom, .shared-modal, .shared-footer, .shared-notes, .shared-pin { display: none !important; }
        .shared-annotating .sheet-page { outline: 0; }
        .shared-stage { padding: 0; overflow: visible; }
        .shared-canvas { zoom: 1 !important; width: auto; }
        .sheet-page {
            margin: 0 !important;
            box-shadow: none !important;
            height: 297mm;
            min-height: 0 !important;
        }
        @if ($approved)
            .sheet-page::after { content: none !important; display: none !important; }
        @endif
    }
</style>
<script nonce="{{ $nonce }}">
    (function () {
        var isField = function (target) {
            return !!(target && target.closest && target.closest('textarea, input'));
        };
        var block = function (event) {
            if (!isField(event.target)) { event.preventDefault(); }
        };
        ['contextmenu', 'copy', 'cut', 'dragstart', 'selectstart'].forEach(function (type) {
            document.addEventListener(type, block);
        });

        var shieldTimer = null;
        var shield = function () {
            document.documentElement.classList.add('shared-shielded');
            try {
                if (navigator.clipboard) { navigator.clipboard.writeText('').catch(function () {}); }
            } catch (e) {}
            clearTimeout(shieldTimer);
            shieldTimer = setTimeout(function () {
                document.documentElement.classList.remove('shared-shielded');
            }, 4000);
        };
        var isCapture = function (event) {
            var key = (event.key || '').toLowerCase();
            return key === 'printscreen' || event.keyCode === 44
                || (event.metaKey && event.shiftKey && ['3', '4', '5', 's'].indexOf(key) !== -1);
        };

        // 210 mm em px CSS: largura da folha sem zoom.
        var SHEET_PX = 793.7;
        var MIN = 0.4;
        var MAX = 2.5;
        var STORE = 'nexus-shared-zoom';
        var canvas = null;
        var level = null;
        var zoom = 1;
        var clamp = function (z) { return Math.min(MAX, Math.max(MIN, Math.round(z * 100) / 100)); };
        var setZoom = function (z, remember) {
            zoom = clamp(z);
            canvas.style.zoom = zoom;
            level.textContent = Math.round(zoom * 100) + '%';
            document.getElementById('shared-zoom-out').disabled = zoom <= MIN;
            document.getElementById('shared-zoom-in').disabled = zoom >= MAX;
            if (remember) {
                try { localStorage.setItem(STORE, String(zoom)); } catch (e) {}
            }
        };
        var fitWidth = function () {
            var stage = document.getElementById('shared-stage');
            var styles = getComputedStyle(stage);
            var room = stage.clientWidth - parseFloat(styles.paddingLeft) - parseFloat(styles.paddingRight);
            return Math.min(1.5, room / SHEET_PX);
        };

        document.addEventListener('keydown', function (event) {
            var key = (event.key || '').toLowerCase();
            if (isCapture(event)) {
                shield();
                return;
            }
            if (canvas && (event.ctrlKey || event.metaKey) && ['+', '=', '-', '0'].indexOf(key) !== -1) {
                event.preventDefault();
                setZoom(key === '0' ? 1 : zoom + (key === '-' ? -0.1 : 0.1), true);
                return;
            }
            if (key === 'escape' && annotating && !document.querySelector('dialog[open]')) {
                setAnnotating(false);
                return;
            }
            if ((event.ctrlKey || event.metaKey) && ['a', 'c', 's', 'u', 'x'].indexOf(key) !== -1) {
                if (isField(event.target) && key !== 's' && key !== 'u') { return; }
                event.preventDefault();
            }
        });

        var annotating = false;
        var draftPin = null;
        var setAnnotating = function (on) {
            annotating = on;
            document.documentElement.classList.toggle('shared-annotating', on);
            var toggle = document.getElementById('shared-annotate-toggle');
            var hint = document.getElementById('shared-annotate-hint');
            if (toggle) {
                var label = toggle.querySelector('[data-annotate-label]');
                if (!toggle.hasAttribute('data-label')) { toggle.setAttribute('data-label', label.textContent); }
                var text = on ? 'Sair do modo apontar' : toggle.getAttribute('data-label');
                toggle.setAttribute('aria-pressed', on ? 'true' : 'false');
                toggle.setAttribute('aria-label', text);
                toggle.setAttribute('title', text);
                label.textContent = text;
            }
            if (hint) { hint.hidden = !on; }
        };
        var sheets = function () {
            return Array.prototype.slice.call(document.querySelectorAll('.shared-canvas .sheet-page'));
        };
        var sectionAt = function (sheet, clientX, clientY) {
            var hit = document.elementFromPoint(clientX, clientY);
            var scope = (hit && hit.closest && hit.closest('td.col')) || sheet;
            var best = null;
            scope.querySelectorAll('[data-preview-section]').forEach(function (heading) {
                if (heading.getBoundingClientRect().top <= clientY) { best = heading; }
            });
            return best;
        };
        var makePin = function (sheet, x, y, label, extraClass) {
            var pin = document.createElement('button');
            pin.type = 'button';
            pin.className = 'shared-pin' + (extraClass ? ' ' + extraClass : '');
            pin.style.left = x + '%';
            pin.style.top = y + '%';
            pin.textContent = label;
            sheet.appendChild(pin);
            return pin;
        };
        var clearDraftPin = function () {
            if (draftPin) { draftPin.remove(); draftPin = null; }
        };
        var openNotes = function (open) {
            var panel = document.getElementById('shared-notes');
            var toggle = document.getElementById('shared-notes-toggle');
            if (!panel) { return; }
            panel.hidden = !open;
            if (toggle) { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
        };
        var focusNote = function (item) {
            document.querySelectorAll('.shared-note--active').forEach(function (el) { el.classList.remove('shared-note--active'); });
            item.classList.add('shared-note--active');
            openNotes(true);
            item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        };
        var focusPin = function (pin) {
            pin.scrollIntoView({ block: 'center', inline: 'center', behavior: 'smooth' });
            pin.classList.remove('shared-pin--focus');
            void pin.offsetWidth;
            pin.classList.add('shared-pin--focus');
        };
        document.addEventListener('keyup', function (event) {
            if (isCapture(event)) { shield(); }
        });

        document.addEventListener('DOMContentLoaded', function () {
            canvas = document.querySelector('.shared-canvas');
            level = document.getElementById('shared-zoom-level');
            if (canvas && level) {
                var stored = null;
                try { stored = parseFloat(localStorage.getItem(STORE)); } catch (e) {}
                var fit = fitWidth();
                setZoom(stored && !isNaN(stored) ? Math.min(stored, Math.max(fit, MIN)) : Math.min(1, fit), false);

                document.getElementById('shared-zoom-out').addEventListener('click', function () { setZoom(zoom - 0.1, true); });
                document.getElementById('shared-zoom-in').addEventListener('click', function () { setZoom(zoom + 0.1, true); });
                level.addEventListener('click', function () { setZoom(1, true); });
                document.getElementById('shared-zoom-fit').addEventListener('click', function () { setZoom(fitWidth(), true); });
                window.addEventListener('wheel', function (event) {
                    if (!event.ctrlKey) { return; }
                    event.preventDefault();
                    setZoom(zoom * (event.deltaY < 0 ? 1.08 : 1 / 1.08), true);
                }, { passive: false });
            }

            var print = document.getElementById('shared-print');
            if (print) {
                print.addEventListener('click', function () { window.print(); });
            }

            var pages = sheets();
            document.querySelectorAll('[data-note]').forEach(function (item) {
                var sheet = pages[parseInt(item.getAttribute('data-page'), 10)];
                if (!sheet) { return; }
                var resolved = item.getAttribute('data-resolved') === '1';
                var pin = makePin(sheet, item.getAttribute('data-x'), item.getAttribute('data-y'), item.getAttribute('data-number'), resolved ? 'shared-pin--resolved' : '');
                pin.setAttribute('aria-label', 'Ajuste ' + item.getAttribute('data-number'));
                pin.addEventListener('click', function (event) {
                    event.stopPropagation();
                    focusNote(item);
                });
                item.querySelector('[data-locate]').addEventListener('click', function () {
                    focusNote(item);
                    focusPin(pin);
                });
            });

            var notesToggle = document.getElementById('shared-notes-toggle');
            if (notesToggle) {
                notesToggle.addEventListener('click', function () {
                    openNotes(document.getElementById('shared-notes').hidden);
                });
                document.querySelectorAll('[data-close-notes]').forEach(function (button) {
                    button.addEventListener('click', function () { openNotes(false); });
                });
            }

            var annotateToggle = document.getElementById('shared-annotate-toggle');
            var annotateDialog = document.getElementById('shared-dialog-annotate');
            if (annotateToggle && annotateDialog && typeof annotateDialog.showModal === 'function') {
                var form = annotateDialog.querySelector('form');
                var body = annotateDialog.querySelector('textarea');
                var counter = annotateDialog.querySelector('[data-counter]');
                var where = annotateDialog.querySelector('[data-annotate-where]');
                var syncCounter = function () { counter.textContent = body.value.length; };
                body.addEventListener('input', syncCounter);
                syncCounter();

                annotateToggle.addEventListener('click', function () { setAnnotating(!annotating); });
                pages.forEach(function (sheet, index) {
                    sheet.addEventListener('click', function (event) {
                        if (!annotating) { return; }
                        var rect = sheet.getBoundingClientRect();
                        var x = Math.min(100, Math.max(0, (event.clientX - rect.left) / rect.width * 100));
                        var y = Math.min(100, Math.max(0, (event.clientY - rect.top) / rect.height * 100));
                        var heading = sectionAt(sheet, event.clientX, event.clientY);
                        var key = heading ? heading.getAttribute('data-preview-section') : '';
                        form.elements.page.value = index;
                        form.elements.x.value = x.toFixed(2);
                        form.elements.y.value = y.toFixed(2);
                        form.elements.section.value = /^[a-z0-9_\-]{1,60}$/.test(key) ? key : '';
                        where.textContent = 'Página ' + (index + 1) + (heading ? ' · ' + heading.textContent.trim().slice(0, 70) : '') + '.';
                        clearDraftPin();
                        draftPin = makePin(sheet, x, y, '+', 'shared-pin--draft');
                        annotateDialog.showModal();
                        var guestName = form.elements.guest_name;
                        (guestName && guestName.value.trim() === '' ? guestName : body).focus();
                    });
                });
                annotateDialog.addEventListener('close', function () {
                    if (!annotateDialog.hasAttribute('data-submitting')) { clearDraftPin(); }
                });
                form.addEventListener('submit', function () { annotateDialog.setAttribute('data-submitting', ''); });
                if (annotateDialog.hasAttribute('data-reopen') && form.elements.page.value !== '') {
                    var sheet = pages[parseInt(form.elements.page.value, 10)];
                    if (sheet) { draftPin = makePin(sheet, form.elements.x.value, form.elements.y.value, '+', 'shared-pin--draft'); }
                    annotateDialog.showModal();
                }
                annotateDialog.addEventListener('click', function (event) {
                    if (event.target === annotateDialog) { annotateDialog.close(); }
                });
                annotateDialog.querySelectorAll('[data-close-dialog]').forEach(function (button) {
                    button.addEventListener('click', function () { annotateDialog.close(); });
                });
            }

            document.querySelectorAll('[data-open-dialog]').forEach(function (trigger) {
                var dialog = document.getElementById(trigger.getAttribute('data-open-dialog'));
                if (!dialog || typeof dialog.showModal !== 'function') { return; }
                trigger.addEventListener('click', function () { dialog.showModal(); });
                dialog.addEventListener('click', function (event) {
                    if (event.target === dialog) { dialog.close(); }
                });
                dialog.querySelectorAll('[data-close-dialog]').forEach(function (button) {
                    button.addEventListener('click', function () { dialog.close(); });
                });
                var form = dialog.querySelector('form');
                if (form) {
                    form.addEventListener('submit', function () {
                        var submit = form.querySelector('button[type="submit"]');
                        if (submit) { submit.disabled = true; submit.setAttribute('aria-busy', 'true'); }
                    });
                }
            });
        });
    })();
</script>
