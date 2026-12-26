/**
 * Design 2 — "Try the Look." Interactive Full-Outfit Editorial Lookbook.
 *
 * Spring-driven horizontal look carousel with depth-of-field blur on flanking
 * looks, click-to-focus hotspot pin inspection, bidirectional pin <-> sidebar
 * highlighting, and real single-piece / full-look bundle bag actions.
 */
const clamp = (v, min, max) => Math.min(max, Math.max(min, v));

const SPRING_K = 210;
const SPRING_D = 25;
const STEP_DT = 0.008;

/** Shortest cyclic offset on a ring of size n (keeps 5 looks balanced endlessly). */
function ringDelta(index, pos, n) {
    if (n <= 1) return 0;
    let d = ((index - pos) % n + n) % n;
    if (d > n / 2) d -= n;
    return d;
}

export default function lookbookStage(looks = [], config = {}) {
    return {
        looks,
        cartUrl: config.cartUrl || '/cart/add',
        csrf: config.csrf || '',
        labels: config.labels || {},
        activeIndex: looks.length > 2 ? Math.floor(looks.length / 2) : 0,
        focused: false,
        hoveredPin: null,
        addingPieceId: null,
        addedPieceIds: {},
        bundleState: 'idle', // 'idle' | 'loading' | 'done'
        toast: '',
        toastTimer: null,

        // Non-reactive spring & layout state
        pos: 0,
        velocity: 0,
        targetPos: 0,
        rafId: null,
        lastTime: 0,
        dirSign: 1,
        stageWidth: 800,
        reducedMotion: false,
        els: [],
        drag: null,
        suppressClick: false,
        wheelAccum: 0,
        wheelTimer: null,
        resizeObserver: null,

        init() {
            this.dirSign = document.documentElement.dir === 'rtl' || document.body.dir === 'rtl' ? -1 : 1;
            this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            const stage = this.$refs.stage;
            this.els = Array.from(stage.querySelectorAll('[data-look-index]'));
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
        },

        get activeLook() {
            const n = this.looks.length;
            if (!n) return null;
            const idx = ((this.activeIndex % n) + n) % n;
            return this.looks[idx] || null;
        },

        measure() {
            const stage = this.$refs.stage;
            this.stageWidth = stage ? stage.clientWidth || 720 : 720;
        },

        step(delta) {
            if (this.looks.length < 2) return;
            this.hoveredPin = null;
            this.targetPos += delta;
            const n = this.looks.length;
            this.activeIndex = ((Math.round(this.targetPos) % n) + n) % n;
            if (this.reducedMotion) {
                this.pos = this.targetPos;
                this.velocity = 0;
                this.render();
            }
        },

        goToIndex(index) {
            const n = this.looks.length;
            if (!n) return;
            const d = ringDelta(index, this.targetPos, n);
            if (Math.abs(d) < 0.01) {
                this.toggleFocus(true);
                return;
            }
            this.hoveredPin = null;
            this.focused = false;
            this.targetPos += d;
            this.activeIndex = ((index % n) + n) % n;
            if (this.reducedMotion) {
                this.pos = this.targetPos;
                this.velocity = 0;
                this.render();
            }
        },

        toggleFocus(forceState = null) {
            const next = forceState === null ? !this.focused : Boolean(forceState);
            this.focused = next;
            if (!next) this.hoveredPin = null;
            if (next) {
                const section = this.$root;
                if (section) {
                    const top = section.getBoundingClientRect().top;
                    if (top < 96) {
                        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            }
            this.render();
        },

        onLookClick(index) {
            if (this.suppressClick) return;
            if (index === this.activeIndex) {
                this.toggleFocus(!this.focused);
            } else {
                this.goToIndex(index);
            }
        },

        onArrow(side, event) {
            event?.preventDefault();
            event?.stopPropagation();
            this.focused = false;
            this.step(side * this.dirSign);
        },

        onKeydown(event) {
            if (event.key === 'Escape' && this.focused) {
                event.preventDefault();
                this.toggleFocus(false);
            } else if (event.key === 'ArrowLeft') {
                this.onArrow(-1, event);
            } else if (event.key === 'ArrowRight') {
                this.onArrow(1, event);
            }
        },

        onWheel(event) {
            if (this.focused || this.looks.length < 2) return;
            if (Math.abs(event.deltaX) < Math.abs(event.deltaY) * 1.2) return;
            event.preventDefault();
            this.wheelAccum += event.deltaX * this.dirSign;
            clearTimeout(this.wheelTimer);
            this.wheelTimer = setTimeout(() => { this.wheelAccum = 0; }, 140);
            if (Math.abs(this.wheelAccum) > 32) {
                const dir = this.wheelAccum > 0 ? 1 : -1;
                this.wheelAccum = 0;
                this.step(dir);
            }
        },

        onPointerDown(event) {
            if (this.focused || this.looks.length < 2) return;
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

        onPointerMove(event) {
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
            const unit = clamp(this.stageWidth * 0.28, 130, 260);
            const now = performance.now();
            const dt = Math.max(8, now - drag.lastTime) / 1000;
            const nextPos = drag.startPos - (dx * this.dirSign) / unit;
            const instant = (nextPos - drag.lastPos) / dt;
            this.velocity = clamp(this.velocity * 0.6 + instant * 0.4, -10, 10);
            drag.lastPos = nextPos;
            drag.lastTime = now;
            this.pos = nextPos;
            this.targetPos = nextPos;
            const n = this.looks.length;
            this.activeIndex = ((Math.round(nextPos) % n) + n) % n;
            this.render();
        },

        onPointerUp(event) {
            const drag = this.drag;
            if (!drag || event.pointerId !== drag.id) return;
            this.drag = null;
            this.$refs.stage.classList.remove('is-dragging');
            try { this.$refs.stage.releasePointerCapture?.(event.pointerId); } catch {}
            if (!drag.locked) return;
            this.suppressClick = true;
            setTimeout(() => { this.suppressClick = false; }, 60);
            const momentum = this.reducedMotion ? 0 : clamp(this.velocity * 0.06, -0.55, 0.55);
            this.targetPos = Math.round(this.pos + momentum);
            const n = this.looks.length;
            this.activeIndex = ((this.targetPos % n) + n) % n;
        },

        tick(now) {
            const dt = Math.min(0.032, Math.max(0.001, (now - this.lastTime) / 1000));
            this.lastTime = now;

            const moving = Math.abs(this.pos - this.targetPos) > 0.0008 || Math.abs(this.velocity) > 0.008;
            if (moving && !this.drag) {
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
            const n = this.looks.length;
            const dir = this.dirSign;
            const w = this.stageWidth;
            const isNarrow = w < 540;
            // Tight studio arc spacing so all 5 looks stay cleanly framed inside the stage
            const stepX = isNarrow ? w * 0.42 : clamp(w * 0.195, 118, 184);

            for (let i = 0; i < this.els.length; i++) {
                const el = this.els[i];
                const d = ringDelta(i, this.pos, n);
                const abs = Math.abs(d);
                const sign = d >= 0 ? 1 : -1;
                const isActive = i === this.activeIndex;

                // Smooth non-linear spread: center has breathing room, outer models stay comfortably in frame
                let x = (d * stepX + sign * Math.min(abs, 1) * (isNarrow ? 10 : 16)) * dir;
                let scale = 1 - Math.min(abs, 2.4) * 0.135;
                let y = Math.min(abs, 2.4) * 10;
                let blur = abs < 0.12 ? 0 : Math.min(3.6, abs * 1.65);
                let opacity = abs > 2.35 ? 0 : clamp(1 - Math.max(0, abs - 1.35) * 0.48, 0.42, 1);

                if (this.focused) {
                    if (isActive) {
                        x = 0;
                        scale = 1.045;
                        y = -4;
                        blur = 0;
                        opacity = 1;
                    } else {
                        x += sign * 75 * dir;
                        opacity = 0;
                        blur = 6;
                    }
                }

                el.style.zIndex = String(50 - Math.round(abs * 10));
                el.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) scale(${scale.toFixed(3)})`;
                el.style.opacity = opacity.toFixed(3);
                el.style.filter = blur > 0.05 ? `blur(${blur.toFixed(2)}px)` : 'none';
                el.style.pointerEvents = opacity < 0.08 ? 'none' : 'auto';
                el.classList.toggle('is-active', isActive);
            }
        },

        // ---- Cart / Preview Bag Actions -----------------------------------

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

        async postCartItem(productId, variantId) {
            try {
                const res = await fetch(this.cartUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        ...(this.csrf ? { 'X-CSRF-TOKEN': this.csrf } : {}),
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        variant_id: variantId || null,
                        quantity: 1,
                    }),
                });
                if (!res.ok) return { preview: true };
                const data = await res.json();
                return { preview: false, count: data.count ?? null };
            } catch {
                return { preview: true };
            }
        },

        async addPiece(piece) {
            if (!piece || this.addingPieceId === piece.product_id) return;
            this.addingPieceId = piece.product_id;
            const result = await this.postCartItem(piece.product_id, piece.variant_id);
            this.addingPieceId = null;
            this.addedPieceIds = { ...this.addedPieceIds, [piece.product_id]: true };
            this.bumpHeaderBag(1, result.count ?? null);
            this.showToast(result.preview ? (this.labels.previewAdded || 'Added to bag (preview)') : (this.labels.added || 'Added to bag'));
            setTimeout(() => {
                const copy = { ...this.addedPieceIds };
                delete copy[piece.product_id];
                this.addedPieceIds = copy;
            }, 1800);
        },

        async addBundle() {
            const look = this.activeLook;
            if (!look || !look.pieces.length || this.bundleState === 'loading') return;
            this.bundleState = 'loading';
            let previewMode = false;
            let lastCount = null;
            for (const piece of look.pieces) {
                const result = await this.postCartItem(piece.product_id, piece.variant_id);
                if (result.preview) previewMode = true;
                if (result.count !== null && result.count !== undefined) lastCount = result.count;
            }
            this.bundleState = 'done';
            this.bumpHeaderBag(look.pieces.length, previewMode ? null : lastCount);
            this.showToast(previewMode ? (this.labels.previewAdded || 'Added to bag (preview)') : (this.labels.added || 'Added to bag'));
            setTimeout(() => { this.bundleState = 'idle'; }, 2000);
        },
    };
}
