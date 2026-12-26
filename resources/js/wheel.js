/**
 * Design 3 — Footwear 3D Orbital Wheel Showcase.
 *
 * Sweeping diagonal 3D orbital arc with seamless cyclic wrap, a tactile
 * metallic knurled thumbwheel scrubber at bottom-center, quick EU size matrix,
 * and a split quick-view modal with motion-blur transitions and bag feedback.
 */
const clamp = (v, min, max) => Math.min(max, Math.max(min, v));

const SPRING_K = 200;
const SPRING_D = 24;
const STEP_DT = 0.008;

function ringDelta(index, pos, n) {
    if (n <= 1) return 0;
    let d = ((index - pos) % n + n) % n;
    if (d > n / 2) d -= n;
    return d;
}

export default function footwearWheel(shoes = [], config = {}) {
    return {
        shoes,
        cartUrl: config.cartUrl || '/cart/add',
        csrf: config.csrf || '',
        labels: config.labels || {},
        activeIndex: 0,
        modalOpen: false,
        modalBlur: false,
        selectedSizeByShoeId: {},
        bagState: 'idle', // 'idle' | 'loading' | 'done'
        toast: '',
        toastTimer: null,
        blurTimer: null,

        // Spring & interaction state
        pos: 0,
        targetPos: 0,
        velocity: 0,
        rafId: null,
        lastTime: 0,
        dirSign: 1,
        stageW: 1100,
        stageH: 600,
        reducedMotion: false,
        els: [],
        drag: null,
        wheelDrag: null,
        suppressClick: false,
        wheelAccum: 0,
        wheelTimer: null,
        resizeObserver: null,

        init() {
            this.dirSign = document.documentElement.dir === 'rtl' || document.body.dir === 'rtl' ? -1 : 1;
            this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            const stage = this.$refs.stage;
            this.els = Array.from(stage.querySelectorAll('[data-wheel-index]'));
            stage.classList.add('is-ready');

            this.pos = this.activeIndex;
            this.targetPos = this.activeIndex;
            this.measure();
            this.render();

            this.resizeObserver = new ResizeObserver(() => {
                this.measure();
                this.render();
            });
            this.resizeObserver.observe(stage);

            this.lastTime = performance.now();
            this.rafId = requestAnimationFrame((now) => this.tick(now));
        },

        destroy() {
            if (this.rafId) cancelAnimationFrame(this.rafId);
            this.resizeObserver?.disconnect();
            clearTimeout(this.wheelTimer);
            clearTimeout(this.toastTimer);
            clearTimeout(this.blurTimer);
            document.body.classList.remove('wheel-lock');
        },

        get activeShoe() {
            const n = this.shoes.length;
            if (!n) return null;
            const idx = ((this.activeIndex % n) + n) % n;
            return this.shoes[idx] || null;
        },

        get selectedSize() {
            const shoe = this.activeShoe;
            if (!shoe) return null;
            const id = this.selectedSizeByShoeId[shoe.id];
            return (shoe.sizes || []).find((s) => String(s.id) === String(id)) || null;
        },

        get counterText() {
            const total = String(this.shoes.length).padStart(2, '0');
            const current = String(this.activeIndex + 1).padStart(2, '0');
            return `${current} / ${total}`;
        },

        measure() {
            const stage = this.$refs.stage;
            if (!stage) return;
            this.stageW = stage.clientWidth || 1000;
            this.stageH = stage.clientHeight || 560;
        },

        triggerModalBlur() {
            if (this.reducedMotion || !this.modalOpen) return;
            this.modalBlur = true;
            clearTimeout(this.blurTimer);
            this.blurTimer = setTimeout(() => { this.modalBlur = false; }, 220);
        },

        step(delta) {
            const n = this.shoes.length;
            if (n < 2) return;
            if (this.modalOpen) this.triggerModalBlur();
            this.bagState = 'idle';
            this.targetPos += delta;
            this.activeIndex = ((Math.round(this.targetPos) % n) + n) % n;
            if (this.reducedMotion) {
                this.pos = this.targetPos;
                this.velocity = 0;
                this.render();
            }
        },

        goToIndex(index) {
            const n = this.shoes.length;
            if (!n) return;
            const d = ringDelta(index, this.targetPos, n);
            if (Math.abs(d) < 0.01) {
                if (!this.modalOpen) this.openModal();
                return;
            }
            if (this.modalOpen) this.triggerModalBlur();
            this.bagState = 'idle';
            this.targetPos += d;
            this.activeIndex = ((index % n) + n) % n;
            if (this.reducedMotion) {
                this.pos = this.targetPos;
                this.velocity = 0;
                this.render();
            }
        },

        onShoeClick(index) {
            if (this.suppressClick) return;
            if (index === this.activeIndex) {
                this.openModal();
            } else {
                this.goToIndex(index);
            }
        },

        pickSize(size, openQuickView = false) {
            const shoe = this.activeShoe;
            if (!shoe || !size || !size.in_stock) return;
            this.selectedSizeByShoeId = {
                ...this.selectedSizeByShoeId,
                [shoe.id]: size.id,
            };
            this.bagState = 'idle';
            if (openQuickView && !this.modalOpen) {
                this.openModal();
            }
        },

        openModal() {
            if (!this.activeShoe) return;
            this.modalOpen = true;
            this.bagState = 'idle';
            document.body.classList.add('wheel-lock');
        },

        closeModal() {
            if (!this.modalOpen) return;
            this.modalOpen = false;
            document.body.classList.remove('wheel-lock');
        },

        onKeydown(event) {
            if (event.key === 'Escape' && this.modalOpen) {
                event.preventDefault();
                this.closeModal();
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.step(-1 * this.dirSign);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.step(1 * this.dirSign);
            }
        },

        onWheelScroll(event) {
            if (this.modalOpen || this.shoes.length < 2) return;
            if (Math.abs(event.deltaX) < Math.abs(event.deltaY) * 1.2) return;
            event.preventDefault();
            this.wheelAccum += event.deltaX * this.dirSign;
            clearTimeout(this.wheelTimer);
            this.wheelTimer = setTimeout(() => { this.wheelAccum = 0; }, 140);
            if (Math.abs(this.wheelAccum) > 30) {
                const dir = this.wheelAccum > 0 ? 1 : -1;
                this.wheelAccum = 0;
                this.step(dir);
            }
        },

        // ---- Stage Drag ---------------------------------------------------

        onStageDown(event) {
            if (this.modalOpen || this.shoes.length < 2) return;
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            if (event.target.closest?.('[data-no-drag]')) return;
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

        onStageMove(event) {
            const drag = this.drag;
            if (!drag || event.pointerId !== drag.id) return;
            const dx = event.clientX - drag.startX;
            const dy = event.clientY - drag.startY;
            if (!drag.locked) {
                if (Math.abs(dx) < 7 && Math.abs(dy) < 7) return;
                if (Math.abs(dy) > Math.abs(dx)) {
                    this.drag = null;
                    return;
                }
                drag.locked = true;
                this.velocity = 0;
                try { this.$refs.stage.setPointerCapture(event.pointerId); } catch {}
                this.$refs.stage.classList.add('is-dragging');
            }
            const unit = clamp(this.stageW * 0.22, 130, 260);
            this.applyDragDelta(drag, dx, unit);
        },

        onStageUp(event) {
            const drag = this.drag;
            if (!drag || event.pointerId !== drag.id) return;
            this.drag = null;
            this.$refs.stage.classList.remove('is-dragging');
            try { this.$refs.stage.releasePointerCapture?.(event.pointerId); } catch {}
            if (!drag.locked) return;
            this.suppressClick = true;
            setTimeout(() => { this.suppressClick = false; }, 60);
            this.settleFromVelocity();
        },

        // ---- Tactile Knurled Thumbwheel Drag ------------------------------

        onScrubDown(event) {
            if (this.shoes.length < 2) return;
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            event.stopPropagation();
            this.wheelDrag = {
                id: event.pointerId,
                startX: event.clientX,
                startPos: this.pos,
                lastPos: this.pos,
                lastTime: performance.now(),
            };
            this.velocity = 0;
            try { this.$refs.scrubber.setPointerCapture(event.pointerId); } catch {}
            this.$refs.scrubber.classList.add('is-grabbing');
        },

        onScrubMove(event) {
            const wd = this.wheelDrag;
            if (!wd || event.pointerId !== wd.id) return;
            const dx = event.clientX - wd.startX;
            // Responsive tactile gearing on the knurled wheel
            this.applyDragDelta(wd, dx, 68);
        },

        onScrubUp(event) {
            const wd = this.wheelDrag;
            if (!wd || event.pointerId !== wd.id) return;
            this.wheelDrag = null;
            this.$refs.scrubber?.classList.remove('is-grabbing');
            try { this.$refs.scrubber?.releasePointerCapture?.(event.pointerId); } catch {}
            this.settleFromVelocity();
        },

        applyDragDelta(state, dx, unit) {
            const now = performance.now();
            const dt = Math.max(8, now - state.lastTime) / 1000;
            const nextPos = state.startPos - (dx * this.dirSign) / unit;
            const instant = (nextPos - state.lastPos) / dt;
            this.velocity = clamp(this.velocity * 0.55 + instant * 0.45, -12, 12);
            state.lastPos = nextPos;
            state.lastTime = now;
            this.pos = nextPos;
            this.targetPos = nextPos;
            const n = this.shoes.length;
            this.activeIndex = ((Math.round(nextPos) % n) + n) % n;
            this.render();
        },

        settleFromVelocity() {
            const momentum = this.reducedMotion ? 0 : clamp(this.velocity * 0.08, -0.8, 0.8);
            this.targetPos = Math.round(this.pos + momentum);
            const n = this.shoes.length;
            this.activeIndex = ((this.targetPos % n) + n) % n;
        },

        // ---- Physics Loop & Diagonal Orbital Curve Render -----------------

        tick(now) {
            const dt = Math.min(0.032, Math.max(0.001, (now - this.lastTime) / 1000));
            this.lastTime = now;

            const moving = Math.abs(this.pos - this.targetPos) > 0.0008 || Math.abs(this.velocity) > 0.008;
            if (moving && !this.drag && !this.wheelDrag) {
                const steps = Math.max(1, Math.ceil(dt / STEP_DT));
                const h = dt / steps;
                for (let i = 0; i < steps; i++) {
                    const accel = -SPRING_K * (this.pos - this.targetPos) - SPRING_D * this.velocity;
                    this.velocity += accel * h;
                    this.pos += this.velocity * h;
                }
                if (Math.abs(this.pos - this.targetPos) < 0.0015 && Math.abs(this.velocity) < 0.015) {
                    this.pos = this.targetPos;
                    this.velocity = 0;
                }
                this.render();
            }

            this.rafId = requestAnimationFrame((next) => this.tick(next));
        },

        render() {
            const n = this.shoes.length;
            const dir = this.dirSign;
            const w = this.stageW;
            const h = this.stageH;
            const isNarrow = w < 640;

            // Update the metallic knurled thumbwheel texture shift live
            if (this.$refs.scrubberTicks) {
                const shift = (-this.pos * 96 * dir).toFixed(1);
                this.$refs.scrubberTicks.style.backgroundPosition = `${shift}px 0`;
            }

            for (let i = 0; i < this.els.length; i++) {
                const el = this.els[i];
                const d = ringDelta(i, this.pos, n);
                const abs = Math.abs(d);

                // Sweeping diagonal orbital arc matching Video 2:
                // d < 0 sweeps lower-left toward foreground edge;
                // d = 0 sits large and crisp in center;
                // d > 0 curves gracefully upper-right into receding depth.
                let x = 0;
                let y = 0;
                let scale = 1;
                let rot = -2;
                let opacity = 1;

                if (d >= 0) {
                    const spreadX = isNarrow ? w * 0.44 : clamp(w * 0.265, 220, 355);
                    const spreadY = isNarrow ? h * 0.14 : clamp(h * 0.175, 76, 118);
                    x = (Math.pow(d, 0.88) * spreadX) * dir;
                    y = -Math.sin(Math.min(d, 2.3) * 0.92) * spreadY;
                    scale = clamp(1.06 - d * 0.31 + d * d * 0.028, 0.24, 1.06);
                    rot = (-2 + d * 8.5) * dir;
                    opacity = d > 2.65 ? 0 : clamp(1 - Math.max(0, d - 1.5) * 0.45, 0.35, 1);
                } else {
                    const ad = -d;
                    const spreadX = isNarrow ? w * 0.36 : clamp(w * 0.195, 165, 275);
                    const spreadY = isNarrow ? h * 0.22 : clamp(h * 0.26, 110, 175);
                    x = -(Math.pow(ad, 0.9) * spreadX) * dir;
                    y = Math.pow(ad, 0.92) * spreadY;
                    scale = clamp(1.06 - ad * 0.38 + ad * ad * 0.04, 0.2, 1.06);
                    rot = (-2 - ad * 9.5) * dir;
                    opacity = ad > 2.3 ? 0 : clamp(1 - Math.max(0, ad - 1.2) * 0.65, 0.2, 1);
                }

                const zIndex = Math.round(60 - abs * 14);
                el.style.zIndex = String(zIndex);
                el.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) scale(${scale.toFixed(3)}) rotate(${rot.toFixed(2)}deg)`;
                el.style.opacity = opacity.toFixed(3);
                el.style.pointerEvents = opacity < 0.1 ? 'none' : 'auto';
                el.classList.toggle('is-active', i === this.activeIndex);
            }
        },

        // ---- Bag Action ---------------------------------------------------

        showToast(message) {
            this.toast = message;
            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => { this.toast = ''; }, 2800);
        },

        bumpHeaderBag(delta = 1, exactCount = null) {
            document.querySelectorAll('#cart-count, [data-bag-count], header a[href*="/cart"] span').forEach((badge) => {
                const n = Number(badge.textContent?.trim());
                if (!Number.isNaN(n)) {
                    badge.textContent = String(exactCount !== null ? exactCount : n + delta);
                    badge.classList.remove('animate-pulse-badge');
                    void badge.offsetWidth;
                    badge.classList.add('animate-pulse-badge');
                }
            });
        },

        async addToBag() {
            const shoe = this.activeShoe;
            const size = this.selectedSize;
            if (!shoe || !size || this.bagState === 'loading') return;

            this.bagState = 'loading';
            let previewMode = false;
            let count = null;

            try {
                const res = await fetch(this.cartUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        ...(this.csrf ? { 'X-CSRF-TOKEN': this.csrf } : {}),
                    },
                    body: JSON.stringify({
                        product_id: shoe.id,
                        variant_id: size.variant_id || null,
                        quantity: 1,
                    }),
                });
                if (!res.ok) {
                    previewMode = true;
                } else {
                    const data = await res.json();
                    count = data.count ?? null;
                }
            } catch {
                previewMode = true;
            }

            // Brief tactile spinner beat like Video 2 Frame 13
            await new Promise((r) => setTimeout(r, 380));
            this.bagState = 'done';
            this.bumpHeaderBag(1, previewMode ? null : count);
            this.showToast(previewMode ? (this.labels.previewAdded || 'Added to bag (preview)') : (this.labels.added || 'Added to bag'));
            setTimeout(() => { this.bagState = 'idle'; }, 1900);
        },
    };
}
