// Kit de animações x-motion.* (resources/views/components/motion).
// Cada comportamento chama o método Livewire indicado em `action` via $wire.$call,
// e também emite um evento DOM, para funcionar fora de componentes Livewire.

export function prefersReducedMotion() {
    return typeof window !== 'undefined'
        && typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function nexusBuzz(pattern) {
    try {
        if (typeof navigator !== 'undefined' && typeof navigator.vibrate === 'function') {
            navigator.vibrate(pattern);
        }
    } catch {
        // sem vibração neste dispositivo
    }
}

export function nexusReplay(el, className) {
    if (!el) {
        return;
    }
    el.classList.remove(className);
    void el.offsetWidth;
    el.classList.add(className);
    el.addEventListener('animationend', () => el.classList.remove(className), { once: true });
}

export function nexusShake(el) {
    nexusReplay(el, 'nx-shake');
}

async function callAction(ctx, action, ...params) {
    if (!action || typeof ctx.$wire?.$call !== 'function') {
        return undefined;
    }

    return ctx.$wire.$call(action, ...params);
}

function nxSubmitCheck({ action = null, resetMs = 1600 } = {}) {
    return {
        state: 'idle', // idle|busy|done|error
        _timer: null,

        async run() {
            if (this.state === 'busy') {
                return;
            }
            clearTimeout(this._timer);
            this.state = 'busy';
            try {
                const result = await callAction(this, action);
                if (result === false) {
                    throw new Error('rejected');
                }
                this.state = 'done';
                nexusBuzz(12);
                this.$dispatch('nx-done', { result });
            } catch {
                this.state = 'error';
                nexusShake(this.$el);
                nexusBuzz([40, 30, 40]);
            }
            this._timer = setTimeout(() => {
                this.state = 'idle';
            }, resetMs);
        },
    };
}

function nxHoldConfirm({ action = null, duration = 1200, resetMs = 2000 } = {}) {
    return {
        holding: false,
        done: false,
        duration,
        _timer: null,

        start(event) {
            if (this.done || this.holding) {
                return;
            }
            if (event?.type === 'keydown' && event.repeat) {
                return;
            }
            if (event?.pointerId !== undefined) {
                event.currentTarget?.setPointerCapture?.(event.pointerId);
            }
            this.holding = true;
            nexusBuzz(8);
            clearTimeout(this._timer);
            this._timer = setTimeout(() => this.complete(), this.duration);
        },

        cancel() {
            if (!this.holding) {
                return;
            }
            this.holding = false;
            clearTimeout(this._timer);
        },

        async complete() {
            this.holding = false;
            this.done = true;
            nexusBuzz([18, 40, 18]);
            await callAction(this, action);
            this.$dispatch('nx-confirmed');
            this._timer = setTimeout(() => {
                this.done = false;
            }, resetMs);
        },
    };
}

function nxSlideConfirm({ action = null, resetMs = 2400 } = {}) {
    return {
        x: 0,
        max: 0,
        dragging: false,
        done: false,
        _startX: 0,
        _originX: 0,

        get progress() {
            return this.max > 0 ? this.x / this.max : 0;
        },

        measure() {
            const track = this.$refs.track;
            const knob = this.$refs.knob;
            if (!track || !knob) {
                return;
            }
            const style = getComputedStyle(track);
            const padding = parseFloat(style.paddingLeft) + parseFloat(style.paddingRight);
            this.max = Math.max(0, track.clientWidth - padding - knob.offsetWidth);
        },

        down(event) {
            if (this.done) {
                return;
            }
            this.measure();
            this.dragging = true;
            this._startX = event.clientX;
            this._originX = this.x;
            event.currentTarget?.setPointerCapture?.(event.pointerId);
        },

        move(event) {
            if (!this.dragging) {
                return;
            }
            const next = this._originX + event.clientX - this._startX;
            this.x = Math.min(this.max, Math.max(0, next));
        },

        up() {
            if (!this.dragging) {
                return;
            }
            this.dragging = false;
            if (this.progress >= 0.9) {
                this.complete();
            } else {
                this.x = 0;
            }
        },

        key(event) {
            if (this.done) {
                return;
            }
            this.measure();
            const step = this.max / 4;
            if (event.key === 'Enter' || event.key === ' ' || event.key === 'End') {
                event.preventDefault();
                this.complete();
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.x = Math.min(this.max, this.x + step);
                if (this.progress >= 0.9) {
                    this.complete();
                }
            } else if (event.key === 'ArrowLeft' || event.key === 'Home') {
                event.preventDefault();
                this.x = event.key === 'Home' ? 0 : Math.max(0, this.x - step);
            }
        },

        async complete() {
            this.measure();
            this.x = this.max;
            this.done = true;
            nexusBuzz([15, 30, 15]);
            await callAction(this, action);
            this.$dispatch('nx-confirmed');
            setTimeout(() => {
                this.done = false;
                this.x = 0;
            }, resetMs);
        },
    };
}

function nxCodeInput({ action = null, length = 4, wrongMessage = '', rightMessage = '' } = {}) {
    return {
        digits: Array.from({ length }, () => ''),
        state: 'idle', // idle|checking|wrong|right
        message: '',

        boxes() {
            return [...this.$refs.boxes.querySelectorAll('input')];
        },

        focusAt(index) {
            const box = this.boxes()[index];
            box?.focus();
            box?.select();
        },

        onInput(index, event) {
            const value = String(event.target.value || '').replace(/\D/g, '');
            if (value.length > 1) {
                this.fillFrom(index, value);
                return;
            }
            this.digits[index] = value;
            event.target.value = value;
            if (this.state === 'wrong' || this.state === 'right') {
                this.state = 'idle';
                this.message = '';
            }
            if (value && index < length - 1) {
                this.focusAt(index + 1);
            }
            this.submitWhenFull();
        },

        onKeydown(index, event) {
            if (event.key === 'Backspace' && !this.digits[index] && index > 0) {
                event.preventDefault();
                this.digits[index - 1] = '';
                this.focusAt(index - 1);
            } else if (event.key === 'ArrowLeft' && index > 0) {
                event.preventDefault();
                this.focusAt(index - 1);
            } else if (event.key === 'ArrowRight' && index < length - 1) {
                event.preventDefault();
                this.focusAt(index + 1);
            }
        },

        onPaste(event) {
            const text = event.clipboardData?.getData('text') ?? '';
            const value = text.replace(/\D/g, '');
            if (!value) {
                return;
            }
            event.preventDefault();
            this.fillFrom(0, value);
        },

        fillFrom(index, value) {
            [...value].slice(0, length - index).forEach((char, offset) => {
                this.digits[index + offset] = char;
            });
            this.focusAt(Math.min(length - 1, index + value.length));
            this.submitWhenFull();
        },

        async submitWhenFull() {
            if (this.state === 'checking' || this.digits.some((d) => d === '')) {
                return;
            }
            this.state = 'checking';
            let ok;
            try {
                ok = await callAction(this, action, this.digits.join(''));
            } catch {
                ok = false;
            }
            if (ok === false) {
                this.state = 'wrong';
                this.message = wrongMessage;
                nexusShake(this.$refs.boxes);
                nexusBuzz([50, 40, 50]);
                setTimeout(() => {
                    this.digits = this.digits.map(() => '');
                    this.focusAt(0);
                }, 450);
                return;
            }
            this.state = 'right';
            this.message = rightMessage;
            nexusBuzz(12);
            this.$dispatch('nx-code-accepted', { code: this.digits.join('') });
        },
    };
}

function nxHeart({ active = false, action = null } = {}) {
    return {
        on: Boolean(active),

        async toggle() {
            const next = !this.on;
            this.on = next;
            if (next) {
                nexusReplay(this.$el, 'is-pop');
                nexusBuzz(12);
            }
            try {
                const result = await callAction(this, action, next);
                if (result === false) {
                    this.on = !next;
                }
            } catch {
                this.on = !next;
            }
            this.$dispatch('nx-toggled', { on: this.on });
        },
    };
}

function nxGrowNext({ href = '' } = {}) {
    return {
        go(event) {
            if (!href || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button === 1) {
                return;
            }
            event.preventDefault();

            const navigate = () => {
                if (window.Livewire?.navigate) {
                    window.Livewire.navigate(href);
                } else {
                    window.location.href = href;
                }
            };

            if (prefersReducedMotion() || typeof document.body.animate !== 'function') {
                navigate();
                return;
            }

            const rect = this.$el.getBoundingClientRect();
            const radius = getComputedStyle(this.$el).borderTopLeftRadius || '0px';
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const veil = document.createElement('div');
            veil.className = 'nx-grow-veil';
            veil.setAttribute('aria-hidden', 'true');
            document.body.appendChild(veil);

            const from = getComputedStyle(this.$el).backgroundColor;
            const to = getComputedStyle(veil).getPropertyValue('--nx-veil-end').trim() || 'rgb(248 250 252)';
            const start = `inset(${rect.top}px ${vw - rect.right}px ${vh - rect.bottom}px ${rect.left}px round ${radius})`;

            const animation = veil.animate(
                [
                    { clipPath: start, backgroundColor: from },
                    { clipPath: 'inset(0px 0px 0px 0px round 0px)', backgroundColor: from, offset: 0.6 },
                    { clipPath: 'inset(0px 0px 0px 0px round 0px)', backgroundColor: to },
                ],
                { duration: 560, easing: 'cubic-bezier(0.7, 0, 0.2, 1)', fill: 'forwards' },
            );

            animation.onfinish = navigate;
            setTimeout(() => veil.remove(), 5000);
        },
    };
}

function nxCopy({ text = null, from = null, duration = 1000 } = {}) {
    return {
        copied: false,
        _timer: null,

        value() {
            if (text !== null && text !== undefined) {
                return String(text);
            }
            const source = from ? document.querySelector(from) : null;
            if (!source) {
                return '';
            }

            return 'value' in source ? String(source.value) : String(source.textContent || '').trim();
        },

        async copy() {
            const value = this.value();
            if (!value) {
                return;
            }
            try {
                await navigator.clipboard.writeText(value);
            } catch {
                const area = document.createElement('textarea');
                area.value = value;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                area.remove();
            }
            this.copied = true;
            nexusBuzz(8);
            clearTimeout(this._timer);
            this._timer = setTimeout(() => {
                this.copied = false;
            }, duration);
        },
    };
}

function nxDisabledReason() {
    return {
        open: false,
        _timer: null,

        explain() {
            this.open = true;
            nexusReplay(this.$refs.button, 'nx-nudge');
            clearTimeout(this._timer);
            this._timer = setTimeout(() => {
                this.open = false;
            }, 3200);
        },

        hide() {
            clearTimeout(this._timer);
            this.open = false;
        },
    };
}

function nxSpeedDial() {
    return {
        open: false,

        toggle() {
            this.open = !this.open;
            if (this.open) {
                nexusBuzz(8);
                this.$nextTick(() => this.$refs.menu?.querySelector('a, button')?.focus());
            }
        },

        close(returnFocus = true) {
            if (!this.open) {
                return;
            }
            this.open = false;
            if (returnFocus) {
                this.$refs.trigger?.focus();
            }
        },
    };
}

function nxGlass() {
    return {
        liquid: false,

        init() {
            const brands = navigator.userAgentData?.brands ?? [];
            this.liquid = brands.some((b) => /Chromium/i.test(b.brand));
        },

        track(event) {
            const rect = this.$el.getBoundingClientRect();
            this.$el.style.setProperty('--mx', `${event.clientX - rect.left}px`);
            this.$el.style.setProperty('--my', `${event.clientY - rect.top}px`);
        },
    };
}

function bindPageShowCleanup() {
    if (typeof window === 'undefined' || window.__nexusMotionPageShow) {
        return;
    }
    window.__nexusMotionPageShow = true;
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('.nx-grow-veil').forEach((veil) => veil.remove());
    });
}

export function registerNexusMotion(Alpine) {
    if (!Alpine || Alpine.__nexusMotion) {
        return;
    }
    Alpine.__nexusMotion = true;

    Alpine.data('nxSubmitCheck', nxSubmitCheck);
    Alpine.data('nxHoldConfirm', nxHoldConfirm);
    Alpine.data('nxSlideConfirm', nxSlideConfirm);
    Alpine.data('nxCodeInput', nxCodeInput);
    Alpine.data('nxHeart', nxHeart);
    Alpine.data('nxGrowNext', nxGrowNext);
    Alpine.data('nxCopy', nxCopy);
    Alpine.data('nxDisabledReason', nxDisabledReason);
    Alpine.data('nxSpeedDial', nxSpeedDial);
    Alpine.data('nxGlass', nxGlass);

    window.nexusShake = nexusShake;
    bindPageShowCleanup();
}
