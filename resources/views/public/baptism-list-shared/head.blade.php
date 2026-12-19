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
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px 20px;
        max-width: 1180px;
        margin: 0 auto;
    }
    .shared-bar__brand { display: flex; align-items: center; gap: 12px; min-width: 0; }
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
    .shared-bar__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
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
        max-width: 1180px;
        margin: 10px auto 0;
        padding: 9px 14px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
    }
    .shared-bar__flash--ok { background: rgba(16, 185, 129, .14); color: #a7f3d0; box-shadow: inset 0 0 0 1px rgba(110, 231, 183, .3); }
    .shared-bar__flash--error { background: rgba(244, 63, 94, .14); color: #fecdd3; box-shadow: inset 0 0 0 1px rgba(253, 164, 175, .3); }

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
        .shared-stage { padding: 16px 8px 4px; }
        .shared-modal__body { padding: 22px 20px 16px; }
        .shared-modal__footer > * { flex: 1 1 auto; }
    }
    @media (prefers-reduced-motion: reduce) {
        .shared-modal[open], .shared-modal[open]::backdrop { animation: none; }
    }
    @media print {
        @page { size: A4; margin: 0; }
        html { background: #fff !important; }
        .shared-bar, .shared-zoom, .shared-modal, .shared-footer { display: none !important; }
        .shared-stage { padding: 0; overflow: visible; }
        .shared-canvas { zoom: 1 !important; width: auto; }
        .sheet-page {
            margin: 0 !important;
            box-shadow: none !important;
            height: 297mm;
            min-height: 0 !important;
        }
    }
</style>
<script nonce="{{ $nonce }}">
    (function () {
        var block = function (event) { event.preventDefault(); };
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
            if ((event.ctrlKey || event.metaKey) && ['a', 'c', 's', 'u', 'x'].indexOf(key) !== -1) {
                event.preventDefault();
            }
        });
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
