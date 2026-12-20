/**
 * 3D clothing rack with a spotlight view.
 *
 * State
 *   activeIndex                - garment currently in focus on the rail
 *   selectedVariantByItemId    - colour chosen per garment (item id -> colour id)
 *   pos / velocity             - spring-driven rail position (float index)
 *
 * The rail position is animated with a damped spring (rAF, direct DOM
 * writes). Each garment's transform is derived from its offset to `pos`,
 * so the centre piece sits forward and neighbours fall back and turn in.
 * Transform origin is the top centre so sway pivots from the hanger hook.
 */
const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

const SPRING_STIFFNESS = 190;
const SPRING_DAMPING = 24;
const SPRING_STEP = 0.008;

export default function rackRack(items = [], labels = {}) {
    return {
        items,
        labels,
        activeIndex: 0,
        selectedVariantByItemId: {},
        spotlight: false,
        uid: '',

        // Non-reactive physics and DOM state.
        pos: 0,
        velocity: 0,
        rafId: null,
        lastTime: 0,
        dirSign: 1,
        spacing: 240,
        reducedMotion: false,
        els: [],
        drag: null,
        suppressClick: false,
        wheelAccum: 0,
        wheelTimer: null,
        resizeObserver: null,

        init() {
            this.uid = 'rack-' + Math.random().toString(36).slice(2, 8);
            this.dirSign = document.documentElement.dir === 'rtl' || document.body.dir === 'rtl' ? -1 : 1;
            this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            const stage = this.$refs.stage;
            this.els = Array.from(stage.querySelectorAll('[data-rack-index]'));
            stage.classList.add('is-ready');

            for (const item of this.items) {
                if (item.colors && item.colors.length) {
                    this.selectedVariantByItemId[item.id] = item.colors[0].id;
                }
            }

            this.measure();
            this.pos = this.activeIndex;
            this.render();

            this.resizeObserver = new ResizeObserver(() => {
                this.measure();
                this.render();
            });
            this.resizeObserver.observe(stage);
        },

        destroy() {
            if (this.rafId) cancelAnimationFrame(this.rafId);
            this.resizeObserver?.disconnect();
            clearTimeout(this.wheelTimer);
            document.body.classList.remove('rack-lock');
        },

        // ---- Derived data -------------------------------------------------

        get activeItem() {
            return this.items[this.activeIndex] ?? this.items[0] ?? null;
        },

        get canPrev() {
            return this.activeIndex > 0;
        },

        get canNext() {
            return this.activeIndex < this.items.length - 1;
        },

        get counterText() {
            const template = this.labels.counter || ':current / :total';

            return template
                .replace(':current', String(this.activeIndex + 1).padStart(2, '0'))
                .replace(':total', String(this.items.length).padStart(2, '0'));
        },

        itemById(id) {
            return this.items.find((item) => String(item.id) === String(id)) || null;
        },

        colorFor(item) {
            if (!item) return null;
            const selected = this.selectedVariantByItemId[item.id];

            return (item.colors || []).find((color) => String(color.id) === String(selected)) || null;
        },

        imageFor(item) {
            if (!item) return null;
            const color = this.colorFor(item);

            return (color && color.image) || item.image || (item.images[0] && item.images[0].url) || null;
        },

        visibleImage(itemId, url) {
            return this.imageFor(this.itemById(itemId)) === url;
        },

        priceFor(item) {
            if (!item || typeof item !== 'object') return '';
            const color = this.colorFor(item);

            return (color && color.price) || item.price || '';
        },

        priceForId(itemId) {
            return this.priceFor(this.itemById(itemId));
        },

        selectColor(itemId, colorId) {
            this.selectedVariantByItemId[itemId] = colorId;
        },

        // ---- Layout -------------------------------------------------------

        measure() {
            const stage = this.$refs.stage;
            const width = stage.clientWidth || 1;
            const reference = this.els[0]?.querySelector('.rack-card');
            const cardWidth = reference ? reference.offsetWidth : Math.min(width * 0.68, 300);

            this.spacing = cardWidth * 0.8;
        },

        render() {
            const dir = this.dirSign;
            const swing = clamp(-this.velocity * 0.85, -7, 7);

            for (let i = 0; i < this.els.length; i++) {
                const el = this.els[i];
                const card = el.querySelector('.rack-card');
                if (!card) continue;

                const offset = i - this.pos;
                const abs = Math.abs(offset);
                const hidden = abs > 2.7;
                const depth = Math.min(abs, 3);

                const x = offset * this.spacing * dir;
                const z = -depth * 120;
                const rotateY = offset * 15 * dir;
                const scale = 1 - depth * 0.055;
                const opacity = hidden ? 0 : clamp(1 - Math.max(0, abs - 0.2) * 0.22, 0.22, 1);
                const itemSwing = swing * (0.35 + 0.65 / (1 + abs));

                // Explicit paint order: the focused garment always sits in front
                // of its neighbours, in both LTR and RTL layouts.
                el.style.zIndex = String(100 - Math.round(abs * 10));
                card.style.transform =
                    `translate3d(${x.toFixed(2)}px, 0, ${z.toFixed(1)}px) ` +
                    `rotateY(${rotateY.toFixed(2)}deg) scale(${scale.toFixed(3)}) rotateZ(${itemSwing.toFixed(2)}deg)`;
                card.style.opacity = opacity.toFixed(3);
                card.style.pointerEvents = hidden ? 'none' : 'auto';
                card.tabIndex = i === this.activeIndex ? 0 : -1;
                card.setAttribute('aria-hidden', i === this.activeIndex ? 'false' : 'true');
            }
        },

        // ---- Navigation ---------------------------------------------------

        step(delta) {
            this.goTo(this.activeIndex + delta);
        },

        goTo(index, { animate = true } = {}) {
            const target = clamp(index, 0, this.items.length - 1);
            this.activeIndex = target;

            if (this.spotlight) {
                // A new spotlight item starts from the top of the frame.
                this.$nextTick(() => {
                    const dialog = document.getElementById(this.uid + '-spot');
                    if (dialog) dialog.scrollTop = 0;
                });
            }

            if (this.reducedMotion || !animate) {
                if (this.rafId) {
                    cancelAnimationFrame(this.rafId);
                    this.rafId = null;
                }
                this.pos = target;
                this.velocity = 0;
                this.render();

                return;
            }

            this.lastTime = performance.now();
            if (!this.rafId) {
                this.rafId = requestAnimationFrame((now) => this.tick(now));
            }
        },

        tick(now) {
            const dt = Math.min(0.032, Math.max(0.001, (now - this.lastTime) / 1000));
            this.lastTime = now;
            const target = this.activeIndex;
            const steps = Math.max(1, Math.ceil(dt / SPRING_STEP));
            const h = dt / steps;

            for (let i = 0; i < steps; i++) {
                const accel = -SPRING_STIFFNESS * (this.pos - target) - SPRING_DAMPING * this.velocity;
                this.velocity += accel * h;
                this.pos += this.velocity * h;
            }

            this.render();

            if (Math.abs(this.pos - target) < 0.002 && Math.abs(this.velocity) < 0.02) {
                this.pos = target;
                this.velocity = 0;
                this.render();
                this.rafId = null;

                return;
            }

            this.rafId = requestAnimationFrame((next) => this.tick(next));
        },

        onArrow(side, event) {
            if (event.defaultPrevented) return;
            event.preventDefault();
            this.step(side * this.dirSign);
        },

        onKeydown(event) {
            if (event.key === 'ArrowLeft') {
                this.onArrow(-1, event);
            } else if (event.key === 'ArrowRight') {
                this.onArrow(1, event);
            }
        },

        onWheel(event) {
            if (this.spotlight || this.items.length < 2) return;
            if (Math.abs(event.deltaX) < Math.abs(event.deltaY) * 1.2) return;

            event.preventDefault();
            this.wheelAccum += event.deltaX * this.dirSign;

            if (this.wheelTimer) clearTimeout(this.wheelTimer);
            this.wheelTimer = setTimeout(() => {
                this.wheelAccum = 0;
            }, 140);

            if (Math.abs(this.wheelAccum) > 30) {
                const direction = this.wheelAccum > 0 ? 1 : -1;
                this.wheelAccum = 0;
                this.step(direction);
            }
        },

        // ---- Pointer drag with momentum -----------------------------------

        onPointerDown(event) {
            if (this.spotlight || this.items.length < 2) return;
            if (event.pointerType === 'mouse' && event.button !== 0) return;

            this.drag = {
                id: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                startPos: this.pos,
                lastPos: this.pos,
                lastTime: performance.now(),
                locked: false,
            };
        },

        onPointerMove(event) {
            const drag = this.drag;
            if (!drag || event.pointerId !== drag.id) return;

            const dx = event.clientX - drag.startX;
            const dy = event.clientY - drag.startY;

            if (!drag.locked) {
                if (Math.abs(dx) < 7 && Math.abs(dy) < 7) return;

                // A mostly vertical gesture is a page scroll, not a rack drag.
                if (Math.abs(dy) > Math.abs(dx)) {
                    this.drag = null;

                    return;
                }

                drag.locked = true;
                if (this.rafId) {
                    cancelAnimationFrame(this.rafId);
                    this.rafId = null;
                }
                this.velocity = 0;

                try {
                    this.$refs.stage.setPointerCapture(event.pointerId);
                } catch (error) {
                    // Pointer capture is optional; the drag still works inside the stage.
                }
                this.$refs.stage.classList.add('is-dragging');
            }

            const now = performance.now();
            const dt = Math.max(8, now - drag.lastTime) / 1000;
            const nextPos = clamp(
                drag.startPos - (dx * this.dirSign) / this.spacing,
                -0.35,
                this.items.length - 1 + 0.35,
            );
            const instant = (nextPos - drag.lastPos) / dt;

            this.velocity = clamp(this.velocity * 0.6 + instant * 0.4, -14, 14);
            drag.lastPos = nextPos;
            drag.lastTime = now;
            this.pos = nextPos;
            this.render();
        },

        onPointerUp(event) {
            const drag = this.drag;
            if (!drag || event.pointerId !== drag.id) return;

            this.drag = null;
            const stage = this.$refs.stage;
            stage.classList.remove('is-dragging');
            try {
                stage.releasePointerCapture?.(event.pointerId);
            } catch (error) {
                // Capture may already be released by the browser.
            }

            if (!drag.locked) return;

            // The browser fires a click right after the drag; swallow it once.
            this.suppressClick = true;
            setTimeout(() => {
                this.suppressClick = false;
            }, 60);

            const momentum = this.reducedMotion ? 0 : clamp(this.velocity * 0.22, -1.1, 1.1);
            this.goTo(Math.round(this.pos + momentum));
        },

        onItemClick(index) {
            if (this.suppressClick) return;

            if (index === this.activeIndex) {
                this.openSpotlight();
            } else {
                this.goTo(index);
            }
        },

        // ---- Spotlight ----------------------------------------------------

        openSpotlight() {
            if (!this.activeItem || this.spotlight) return;

            this.spotlight = true;
            document.body.classList.add('rack-lock');
            this.$nextTick(() => document.getElementById(this.uid + '-spot')?.focus());
        },

        closeSpotlight() {
            if (!this.spotlight) return;

            this.spotlight = false;
            document.body.classList.remove('rack-lock');
            this.$nextTick(() => {
                const target = this.els[this.activeIndex]?.querySelector('.rack-card');
                if (target instanceof HTMLElement) target.focus({ preventScroll: true });
            });
        },

        onDialogKeydown(event) {
            if (event.key !== 'Tab') return;

            const dialog = document.getElementById(this.uid + '-spot');
            if (!dialog) return;

            const focusable = Array.from(
                dialog.querySelectorAll('button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])'),
            ).filter((el) => el.offsetParent !== null);
            if (!focusable.length) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    };
}
