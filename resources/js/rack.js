/**
 * Physical boutique 3D clothing rail — exact motion-graphic fidelity to reference video.
 *
 * Highlights:
 *  - Airy 7-garment architectural steel rail where every hook stays strictly inside brackets
 *  - Crisp ~72deg resting side-profile with spring-physics parting & velocity-coupled sway
 *  - Caption tracks smoothly underneath whichever garment is opened; SEE AVAILABILITY stays centered
 *  - Slow idle auto-peek when untouched; instant hover tracking on desktop; swipe on mobile
 *  - Seamless FLIP flying zoom-to-spotlight directly from the clicked garment's live rail slot
 *  - 60fps organic multi-crest liquid-drip SVG clipPath color wash on colorway switch
 *  - Realistic damped pendulum swing on clicked paper hang-tags + 3D FRONT|BACK hanger flip
 */
const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

const SPRING_K = 235;
const SPRING_D = 25;
const SPRING_STEP = 0.008;
const WIPE_MS = 580;
const AUTO_PEEK_MS = 3200;

function tagInkFor(hex) {
    const clean = String(hex || '').replace('#', '').trim();
    const full = clean.length === 3
        ? clean[0] + clean[0] + clean[1] + clean[1] + clean[2] + clean[2]
        : clean;
    if (full.length !== 6 || !/^[0-9a-fA-F]{6}$/.test(full)) return '#201811';
    const r = parseInt(full.slice(0, 2), 16) / 255;
    const g = parseInt(full.slice(2, 4), 16) / 255;
    const b = parseInt(full.slice(4, 6), 16) / 255;
    const luminance = 0.2126 * r + 0.7152 * g + 0.0722 * b;
    return luminance > 0.58 ? '#201811' : '#fbf6ec';
}

function easeInOutCubic(t) {
    return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
}

/**
 * Generate an organic multi-column liquid-wave SVG path in objectBoundingBox [0..1]
 * sweeping upward from bottom hem (p=0) to collar (p=1), replicating video frame f_45.
 */
function buildLiquidWavePath(progress) {
    const baseY = 1.12 - progress * 1.28; // sweeps 1.12 -> -0.16
    const waveAmp = Math.sin(progress * Math.PI) * 0.072; // strongest mid-wash, flat at start & finish
    const cols = 16;
    const pts = [];

    for (let i = 0; i <= cols; i++) {
        const x = i / cols;
        // Multi-frequency staggered organic drip wave crests (5-6 smooth undulating columns)
        const harmonic =
            Math.sin(x * Math.PI * 6.0 + 0.4) * 0.55 +
            Math.sin(x * Math.PI * 11.0 - progress * 4.2) * 0.30 +
            Math.cos(x * Math.PI * 3.0 + 1.1) * 0.15;
        const y = clamp(baseY + harmonic * waveAmp, -0.05, 1.05);
        pts.push(`${x.toFixed(4)},${y.toFixed(4)}`);
    }

    return `M0,1.05 L0,${pts[0].split(',')[1]} ` +
        pts.slice(1).map((p) => `L${p}`).join(' ') +
        ' L1,1.05 Z';
}

export default function rackRack(items = [], labels = {}) {
    return {
        items,
        labels,
        activeIndex: items.length > 2 ? Math.floor(items.length / 2) : 0,
        openIndex: items.length > 2 ? Math.floor(items.length / 2) : 0,
        selectedVariantByItemId: {},
        sideByItemId: {},
        spotlight: false,
        spotlightSettled: false,
        swingingColorId: null,
        uid: '',

        // Per-item spring physics state + mobile rail pos
        springs: [],
        mPos: 0,
        mVel: 0,
        rafId: null,
        waveRafId: null,
        lastTime: 0,
        clock: 0,
        dirSign: 1,
        stageW: 1200,
        railW: 860,
        cardW: 260,
        isMobile: false,
        reducedMotion: false,
        els: [],
        drag: null,
        suppressClick: false,
        resizeObserver: null,
        motionQuery: null,
        hoveringStage: false,
        autoDir: 1,
        autoTimer: null,
        swingTimer: null,
        closeTimer: null,
        wipeTimers: {},
        wipeBusy: {},
        shown: {},

        init() {
            this.uid = 'rack-' + Math.random().toString(36).slice(2, 8);
            this.dirSign = document.documentElement.dir === 'rtl' || document.body.dir === 'rtl' ? -1 : 1;
            this.motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.reducedMotion = this.motionQuery.matches;
            this.onMotionChange = (event) => {
                this.reducedMotion = event.matches;
                if (this.reducedMotion) this.stopAutoPeek();
                else this.startAutoPeek();
                this.snapAll();
            };
            this.motionQuery.addEventListener?.('change', this.onMotionChange);

            const stage = this.$refs.stage;
            this.els = Array.from(stage.querySelectorAll('[data-rack-index]'));
            stage.classList.add('is-ready');

            for (const item of this.items) {
                const first = item.colors && item.colors.length ? item.colors[0] : null;
                if (first) this.selectedVariantByItemId[item.id] = first.id;
                this.sideByItemId[item.id] = 'front';
                this.shown[item.id] = this.frontUrl(item, first);
            }

            this.mPos = this.activeIndex;
            this.measure();
            this.springs = this.items.map((_, i) => {
                const t = this.targetFor(i);
                return { x: t.x, vx: 0, rot: t.rot, vrot: 0, z: t.z, vz: 0, s: t.s, vs: 0 };
            });

            this.render();
            this.$nextTick(() => this.paintItem(this.activeItem?.id, { includeModal: true }));

            this.resizeObserver = new ResizeObserver(() => {
                this.measure();
                this.snapAll();
            });
            this.resizeObserver.observe(stage);

            this.lastTime = performance.now();
            this.rafId = requestAnimationFrame((now) => this.tick(now));
            this.startAutoPeek();
        },

        destroy() {
            if (this.rafId) cancelAnimationFrame(this.rafId);
            if (this.waveRafId) cancelAnimationFrame(this.waveRafId);
            this.resizeObserver?.disconnect();
            this.motionQuery?.removeEventListener?.('change', this.onMotionChange);
            this.stopAutoPeek();
            clearTimeout(this.swingTimer);
            clearTimeout(this.closeTimer);
            for (const key of Object.keys(this.wipeTimers)) clearTimeout(this.wipeTimers[key]);
            document.body.classList.remove('rack-lock');
        },

        // ---- Derived data -------------------------------------------------

        get activeItem() {
            const idx = this.openIndex !== null ? this.openIndex : this.activeIndex;
            return this.items[idx] ?? this.items[0] ?? null;
        },

        get canPrev() {
            return this.activeIndex > 0;
        },

        get canNext() {
            return this.activeIndex < this.items.length - 1;
        },

        get counterText() {
            const idx = this.openIndex !== null ? this.openIndex : this.activeIndex;
            const template = this.labels.counter || ':current / :total';
            return template
                .replace(':current', String(idx + 1).padStart(2, '0'))
                .replace(':total', String(this.items.length).padStart(2, '0'));
        },

        itemById(id) {
            return this.items.find((item) => String(item.id) === String(id)) || null;
        },

        itemIndex(id) {
            return this.items.findIndex((item) => String(item.id) === String(id));
        },

        colorById(item, colorId) {
            if (!item || colorId === null || colorId === undefined) return null;
            return (item.colors || []).find((color) => String(color.id) === String(colorId)) || null;
        },

        colorFor(item) {
            if (!item) return null;
            return this.colorById(item, this.selectedVariantByItemId[item.id]);
        },

        frontUrl(item, color) {
            if (!item) return '';
            return (color && color.front_image) || item.front_image || '';
        },

        backUrl(item, color) {
            if (!item || !color) return '';
            if (color.back_image) return color.back_image;
            return (item.colors || []).length <= 1 ? (item.back_image || '') : '';
        },

        hasBack(item) {
            if (!item) return false;
            return Boolean(this.backUrl(item, this.colorFor(item)));
        },

        sideFor(itemId) {
            const item = this.itemById(itemId);
            return this.sideByItemId[itemId] === 'back' && this.hasBack(item) ? 'back' : 'front';
        },

        priceFor(item) {
            if (!item || typeof item !== 'object') return '';
            const color = this.colorFor(item);
            return (color && color.price) || item.price || '';
        },

        productUrl(item) {
            if (!item || !item.url) return '#';
            const color = this.colorFor(item);
            if (!color || color.id === null || color.id === undefined) return item.url;
            return item.url + (item.url.includes('?') ? '&' : '?') + 'color=' + encodeURIComponent(color.id);
        },

        tagInk(hex) {
            return tagInkFor(hex);
        },

        preload(url) {
            if (!url) return;
            const img = new Image();
            img.decoding = 'async';
            img.src = url;
        },

        preloadAround() {
            const item = this.activeItem;
            if (!item) return;
            for (const c of item.colors || []) {
                this.preload(this.frontUrl(item, c));
                if (c.back_image) this.preload(c.back_image);
            }
            for (const offset of [-1, 1]) {
                const neighbour = this.items[this.activeIndex + offset];
                if (neighbour) this.preload(this.frontUrl(neighbour, this.colorFor(neighbour)));
            }
        },

        // ---- Slow idle auto-peek -----------------------------------------

        startAutoPeek(delay = AUTO_PEEK_MS) {
            this.stopAutoPeek();
            if (this.reducedMotion || this.items.length < 2) return;
            this.autoTimer = setTimeout(() => {
                this.autoTimer = null;
                if (this.spotlight || this.drag || this.hoveringStage || document.hidden || this.reducedMotion) {
                    this.startAutoPeek(1400);
                    return;
                }
                const last = this.items.length - 1;
                if (this.activeIndex >= last) this.autoDir = -1;
                else if (this.activeIndex <= 0) this.autoDir = 1;
                this.goTo(this.activeIndex + this.autoDir);
                this.startAutoPeek(AUTO_PEEK_MS);
            }, delay);
        },

        stopAutoPeek() {
            if (this.autoTimer) {
                clearTimeout(this.autoTimer);
                this.autoTimer = null;
            }
        },

        // ---- Image layers, 60fps liquid-drip wash & 3D flip ---------------

        itemLayers(itemId, { includeModal = true } = {}) {
            const layers = [];
            const collect = (root, isModal) => {
                if (!root) return;
                root.querySelectorAll('[data-face]').forEach((face) => {
                    const base = face.querySelector('[data-layer="base"]');
                    const wipe = face.querySelector('[data-layer="wipe"]');
                    if (base) layers.push({ side: face.dataset.face, base, wipe, isModal });
                });
            };
            const index = this.itemIndex(itemId);
            if (index >= 0) collect(this.els[index], false);
            if (includeModal && this.spotlight && String(this.activeItem?.id) === String(itemId)) {
                collect(document.getElementById(this.uid + '-spot'), true);
            }
            return layers;
        },

        syncFlip(itemId) {
            const isBack = this.sideFor(itemId) === 'back';
            const index = this.itemIndex(itemId);
            if (index >= 0) {
                this.els[index].querySelectorAll('[data-flip]').forEach((el) => el.classList.toggle('is-back', isBack));
            }
            if (this.spotlight && String(this.activeItem?.id) === String(itemId)) {
                document.getElementById(this.uid + '-spot')?.querySelectorAll('[data-flip]')
                    .forEach((el) => el.classList.toggle('is-back', isBack));
            }
        },

        setWavePath(progress) {
            const pathEl = document.getElementById(this.uid + '-wave-path');
            if (pathEl) {
                pathEl.setAttribute('d', buildLiquidWavePath(progress));
            }
        },

        resetLayer(key, base, wipe, url) {
            clearTimeout(this.wipeTimers[key]);
            this.wipeBusy[key] = false;
            if (wipe) {
                wipe.classList.remove('is-wiping');
                wipe.dataset.target = '';
            }
            if (!base) return;
            if (url) {
                base.src = url;
                base.style.visibility = '';
            } else {
                base.removeAttribute('src');
                base.style.visibility = 'hidden';
            }
        },

        paintItem(itemId, { includeModal = true } = {}) {
            const item = this.itemById(itemId);
            if (!item) return;
            const color = this.colorFor(item);
            const front = this.frontUrl(item, color);
            const back = this.backUrl(item, color);
            for (const { side, base, wipe } of this.itemLayers(itemId, { includeModal })) {
                const key = itemId + ':' + side;
                this.resetLayer(key, base, wipe, side === 'back' ? back : front);
            }
            this.setWavePath(0);
            this.shown[itemId] = front;
            this.syncFlip(itemId);
        },

        switchImages(itemId, { front, back, animate = true }) {
            const item = this.itemById(itemId);
            if (!item) return;
            if (this.waveRafId) {
                cancelAnimationFrame(this.waveRafId);
                this.waveRafId = null;
            }

            const layers = this.itemLayers(itemId);
            const modalWipes = [];

            for (const { side, base, wipe, isModal } of layers) {
                const key = itemId + ':' + side + (isModal ? ':m' : ':r');
                const nextUrl = side === 'back' ? back : front;
                const wasBusy = this.wipeBusy[key];
                clearTimeout(this.wipeTimers[key]);
                this.wipeBusy[key] = false;

                if (wipe) wipe.classList.remove('is-wiping');

                if (!nextUrl) {
                    base.removeAttribute('src');
                    base.style.visibility = 'hidden';
                    if (wipe) wipe.dataset.target = '';
                    continue;
                }

                base.style.visibility = '';
                if (wasBusy && wipe?.dataset.target) {
                    base.src = wipe.dataset.target;
                } else if (!base.getAttribute('src')) {
                    base.src = nextUrl;
                }

                const currentUrl = base.getAttribute('src') || '';
                if (!animate || this.reducedMotion || !wipe || !isModal || currentUrl === nextUrl) {
                    base.src = nextUrl;
                    if (wipe) wipe.dataset.target = '';
                    continue;
                }

                wipe.src = nextUrl;
                wipe.dataset.target = nextUrl;
                this.wipeBusy[key] = true;
                modalWipes.push({ key, base, wipe, nextUrl });
            }

            if (modalWipes.length) {
                this.setWavePath(0);
                modalWipes.forEach(({ wipe }) => wipe.classList.add('is-wiping'));
                const start = performance.now();

                const stepWave = (now) => {
                    const raw = clamp((now - start) / WIPE_MS, 0, 1);
                    const eased = easeInOutCubic(raw);
                    this.setWavePath(eased);

                    if (raw < 1) {
                        this.waveRafId = requestAnimationFrame(stepWave);
                    } else {
                        this.waveRafId = null;
                        for (const { key, base, wipe, nextUrl } of modalWipes) {
                            this.wipeBusy[key] = false;
                            base.src = nextUrl;
                            wipe.classList.remove('is-wiping');
                            wipe.dataset.target = '';
                        }
                        this.setWavePath(0);
                    }
                };

                this.waveRafId = requestAnimationFrame(stepWave);
            }

            this.syncFlip(itemId);
        },

        selectColor(itemId, colorId) {
            const item = this.itemById(itemId);
            if (!item) return;

            // Play tactile damped pendulum swing on the clicked hanging tag (matches video f_28!)
            this.swingingColorId = null;
            clearTimeout(this.swingTimer);
            this.$nextTick(() => {
                this.swingingColorId = colorId;
                this.swingTimer = setTimeout(() => { this.swingingColorId = null; }, 820);
            });

            if (String(this.selectedVariantByItemId[itemId]) === String(colorId)) return;
            const color = this.colorById(item, colorId);
            if (!color) return;
            this.selectedVariantByItemId[itemId] = color.id;
            const front = this.frontUrl(item, color);
            const back = this.backUrl(item, color);
            if (!back && this.sideByItemId[itemId] === 'back') {
                this.sideByItemId[itemId] = 'front';
                this.syncFlip(itemId);
            }
            this.shown[itemId] = front;
            this.switchImages(itemId, { front, back, animate: true });
        },

        setSide(itemId, side) {
            const item = this.itemById(itemId);
            if (!item) return;
            const next = side === 'back' && this.hasBack(item) ? 'back' : 'front';
            if (this.sideByItemId[itemId] === next) return;
            this.sideByItemId[itemId] = next;
            this.syncFlip(itemId);
        },

        // ---- Airy Fixed-Rail Accordion Geometry (exact video f_03/f_07) ---

        measure() {
            const stage = this.$refs.stage;
            this.stageW = stage ? stage.clientWidth || 1200 : 1200;
            const railEl = stage?.querySelector('.rack-rail');
            this.railW = railEl ? railEl.offsetWidth || this.stageW * 0.7 : this.stageW * 0.7;
            this.isMobile = this.stageW < 768;
            const reference = this.els[0]?.querySelector('.rack-card');
            this.cardW = reference ? reference.offsetWidth || 260 : 260;
        },

        /** Compute exact fixed-rail slot for garment `i` on desktop — airy across ~78% of rail, never out-of-bounds. */
        targetFor(i) {
            const n = this.items.length;
            const dir = this.dirSign;
            const mid = (n - 1) / 2;
            const open = this.openIndex;

            // Exact inner clearance strictly between the two architectural end brackets
            const safeHalf = Math.max(140, this.railW / 2 - 34);
            const hasOpen = open !== null && open >= 0 && open < n;

            // Generous parting space around the opened front-facing garment
            const rawOpenExtra = clamp(this.cardW * 0.42, 74, 128);
            const maxOpenExtra = Math.max(40, safeHalf * 0.34);
            const openExtra = hasOpen ? Math.min(rawOpenExtra, maxOpenExtra) : 0;

            // Fill ~80% of the chrome rail evenly (no cramped bunching in the center!)
            const desiredHalfSpan = safeHalf * (hasOpen ? 0.90 : 0.78);
            const availForSteps = hasOpen
                ? Math.max(80, desiredHalfSpan * 2 - openExtra * 2)
                : desiredHalfSpan * 2;
            const baseStep = n > 1 ? clamp(availForSteps / (n - 1), 30, 108) : 90;

            const rawX = (k) => {
                let x = (k - mid) * baseStep;
                if (hasOpen && k !== open) {
                    x += (k < open ? -1 : 1) * openExtra;
                }
                return x;
            };

            const minRaw = rawX(0);
            const maxRaw = rawX(n - 1);
            let groupShift = hasOpen ? (mid - open) * (baseStep * 0.18) : 0;
            if (minRaw + groupShift < -safeHalf) groupShift = -safeHalf - minRaw;
            if (maxRaw + groupShift > safeHalf) groupShift = safeHalf - maxRaw;

            const x = clamp(rawX(i) + groupShift, -safeHalf, safeHalf);
            let rot = 72; // crisp sculpted side-profile matching reference video
            let z = 0;
            let s = 0.98;

            if (hasOpen) {
                if (i === open) {
                    rot = 0;
                    z = 95;
                    s = 1.05;
                } else {
                    const side = i < open ? -1 : 1;
                    rot = side < 0 ? 73 : -73;
                    z = -18;
                    s = 0.97;
                }
            }

            return { x: x * dir, rot: rot * dir, z, s };
        },

        snapAll() {
            for (let i = 0; i < this.springs.length; i++) {
                const t = this.targetFor(i);
                this.springs[i] = { x: t.x, vx: 0, rot: t.rot, vrot: 0, z: t.z, vz: 0, s: t.s, vs: 0 };
            }
            this.mPos = this.activeIndex;
            this.mVel = 0;
            this.render();
        },

        tick(now) {
            const dt = Math.min(0.032, Math.max(0.001, (now - this.lastTime) / 1000));
            this.lastTime = now;
            this.clock += dt;

            const steps = Math.max(1, Math.ceil(dt / SPRING_STEP));
            const h = dt / steps;

            if (this.isMobile) {
                if (!this.drag) {
                    for (let k = 0; k < steps; k++) {
                        const a = -SPRING_K * (this.mPos - this.activeIndex) - SPRING_D * this.mVel;
                        this.mVel += a * h;
                        this.mPos += this.mVel * h;
                    }
                    if (Math.abs(this.mPos - this.activeIndex) < 0.001 && Math.abs(this.mVel) < 0.01) {
                        this.mPos = this.activeIndex;
                        this.mVel = 0;
                    }
                }
            } else {
                for (let i = 0; i < this.springs.length; i++) {
                    const st = this.springs[i];
                    const t = this.targetFor(i);
                    for (let k = 0; k < steps; k++) {
                        st.vx += (-SPRING_K * (st.x - t.x) - SPRING_D * st.vx) * h;
                        st.x += st.vx * h;
                        st.vrot += (-SPRING_K * (st.rot - t.rot) - SPRING_D * st.vrot) * h;
                        st.rot += st.vrot * h;
                        st.vz += (-SPRING_K * (st.z - t.z) - SPRING_D * st.vz) * h;
                        st.z += st.vz * h;
                        st.vs += (-SPRING_K * (st.s - t.s) - SPRING_D * st.vs) * h;
                        st.s += st.vs * h;
                    }
                }
            }

            this.render();
            this.rafId = requestAnimationFrame((next) => this.tick(next));
        },

        render() {
            const dir = this.dirSign;
            const swayOn = !this.reducedMotion;
            const t = this.clock;
            const captionEl = this.$refs.caption;

            if (this.isMobile) {
                const spacing = this.cardW * 0.44;
                const gap = this.cardW * 0.34;
                const rail = this.$refs.stage?.querySelector('.rack-rail');
                const railHalf = rail ? Math.max(120, rail.offsetWidth / 2 - 14) : 9999;

                for (let i = 0; i < this.els.length; i++) {
                    const el = this.els[i];
                    const swingEl = el.querySelector('.rack-swing');
                    if (!swingEl) continue;
                    const offset = i - this.mPos;
                    const abs = Math.abs(offset);
                    const sign = offset > 0 ? 1 : -1;
                    const near = clamp(1 - abs, 0, 1);
                    const x = (offset * spacing + sign * gap * Math.min(abs, 1)) * dir;
                    const tilt = abs < 0.001 ? 0 : -dir * sign * Math.min(72, abs * 60);
                    const z = 80 * near - Math.min(abs, 3) * 28;
                    const scale = 1.02 - Math.min(abs, 2.5) * 0.05;
                    const edgeFade = clamp((railHalf - Math.abs(x)) / 32, 0, 1);
                    const hidden = Math.abs(x) > railHalf || abs > 3.2;

                    el.style.zIndex = String(100 - Math.round(abs * 10));
                    el.style.pointerEvents = hidden ? 'none' : 'auto';
                    el.classList.toggle('is-active', i === this.activeIndex);
                    swingEl.style.transform = `translate3d(${x.toFixed(1)}px, 0, ${z.toFixed(1)}px) rotateY(${tilt.toFixed(1)}deg) scale(${scale.toFixed(3)})`;
                    swingEl.style.opacity = hidden ? '0' : edgeFade.toFixed(3);
                    swingEl.style.setProperty('--garment-b', (0.93 + near * 0.07).toFixed(3));
                }
                if (captionEl) captionEl.style.transform = 'translate3d(0px, 0, 0)';
                return;
            }

            // Desktop: fixed architectural chrome rail with fluid spring parting & natural pendulum sway
            for (let i = 0; i < this.els.length; i++) {
                const el = this.els[i];
                const swingEl = el.querySelector('.rack-swing');
                const st = this.springs[i];
                if (!swingEl || !st) continue;

                const isOpen = this.openIndex === i;
                const sway = swayOn
                    ? Math.sin(t * 1.1 + i * 1.55) * (isOpen ? 0.22 : 0.42) + clamp(-st.vx * 0.0055, -5.5, 5.5)
                    : 0;
                const openFactor = clamp(1 - Math.abs(st.rot) / 72, 0, 1);
                const zIdx = isOpen ? 90 : 40 - Math.abs(i - (this.openIndex ?? Math.floor(this.items.length / 2)));

                el.style.zIndex = String(zIdx);
                el.style.pointerEvents = 'auto';
                el.classList.toggle('is-active', isOpen);
                swingEl.style.transform =
                    `translate3d(${st.x.toFixed(2)}px, 0, ${st.z.toFixed(1)}px) ` +
                    `rotateY(${st.rot.toFixed(2)}deg) scale(${st.s.toFixed(3)}) rotateZ(${sway.toFixed(2)}deg)`;
                swingEl.style.opacity = '1';
                swingEl.style.setProperty('--garment-b', (0.94 + openFactor * 0.06).toFixed(3));
            }

            // Quiet caption tracks smoothly underneath the opened garment (clamped cleanly inside viewport!)
            if (captionEl) {
                const open = this.openIndex;
                const st = open !== null ? this.springs[open] : null;
                const maxShift = Math.max(0, this.railW / 2 - 110);
                const shiftX = st ? clamp(st.x, -maxShift, maxShift) : 0;
                captionEl.style.transform = `translate3d(${shiftX.toFixed(1)}px, 0, 0)`;
                captionEl.style.opacity = open !== null ? '1' : '0';
            }
        },

        // ---- Hover, focus, click & navigation -----------------------------

        onStageEnter(event) {
            if (event.pointerType && event.pointerType !== 'mouse') return;
            this.hoveringStage = true;
            this.stopAutoPeek();
        },

        onStageLeave(event) {
            if (event.pointerType && event.pointerType !== 'mouse') return;
            this.hoveringStage = false;
            if (!this.isMobile && !this.spotlight) {
                this.openIndex = null;
            }
            this.startAutoPeek(2600);
        },

        onItemEnter(index, event) {
            if (this.spotlight || this.drag || this.isMobile) return;
            if (event.pointerType && event.pointerType !== 'mouse') return;
            if (event.target?.closest?.('.rack-readout')) return;
            this.hoveringStage = true;
            this.stopAutoPeek();
            this.activeIndex = index;
            this.openIndex = index;
        },

        onItemFocus(index) {
            if (this.spotlight || this.drag) return;
            this.activeIndex = index;
            this.openIndex = index;
        },

        onItemClick(index, event) {
            if (this.suppressClick) return;
            if (this.isMobile && index !== this.activeIndex) {
                this.goTo(index);
                return;
            }
            this.activeIndex = index;
            this.openIndex = index;
            this.openSpotlight(event);
        },

        step(delta) {
            this.goTo(this.activeIndex + delta);
        },

        goTo(index) {
            const target = clamp(index, 0, this.items.length - 1);
            const changed = target !== this.activeIndex;
            const previous = this.items[this.activeIndex];
            this.activeIndex = target;
            this.openIndex = target;

            if (changed && previous && this.sideByItemId[previous.id] === 'back') {
                this.sideByItemId[previous.id] = 'front';
                this.syncFlip(previous.id);
            }

            if (this.spotlight && changed) {
                this.preloadAround();
                this.$nextTick(() => {
                    const item = this.activeItem;
                    if (item) this.paintItem(item.id);
                });
            }

            if (this.reducedMotion) this.snapAll();
        },

        onArrow(side, event) {
            event?.preventDefault();
            event?.stopPropagation();
            this.step(side * this.dirSign);
        },

        onKeydown(event) {
            if (this.spotlight) return;
            if (event.key === 'ArrowLeft') this.onArrow(-1, event);
            else if (event.key === 'ArrowRight') this.onArrow(1, event);
        },

        onWheel() {},

        // ---- Mobile touch swipe -------------------------------------------

        onPointerDown(event) {
            if (!this.isMobile || this.spotlight || this.items.length < 2) return;
            if (event.target.closest?.('[data-no-drag]')) return;
            this.stopAutoPeek();
            this.drag = {
                id: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                startPos: this.mPos,
                lastPos: this.mPos,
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
                this.mVel = 0;
                try { this.$refs.stage.setPointerCapture(event.pointerId); } catch {}
            }
            const unit = Math.max(140, this.cardW * 0.78);
            const now = performance.now();
            const dt = Math.max(8, now - drag.lastTime) / 1000;
            const nextPos = clamp(drag.startPos - (dx * this.dirSign) / unit, -0.35, this.items.length - 1 + 0.35);
            this.mVel = clamp(this.mVel * 0.6 + ((nextPos - drag.lastPos) / dt) * 0.4, -12, 12);
            drag.lastPos = nextPos;
            drag.lastTime = now;
            this.mPos = nextPos;
        },

        onPointerUp(event) {
            const drag = this.drag;
            if (!drag || event.pointerId !== drag.id) return;
            this.drag = null;
            try { this.$refs.stage.releasePointerCapture?.(event.pointerId); } catch {}
            if (!drag.locked) return;
            this.suppressClick = true;
            setTimeout(() => { this.suppressClick = false; }, 60);
            const momentum = this.reducedMotion ? 0 : clamp(this.mVel * 0.05, -0.6, 0.6);
            this.goTo(Math.round(this.mPos + momentum));
        },

        onWindowResize() {
            this.measure();
            this.snapAll();
        },

        // ---- Seamless FLIP Flying Zoom-to-Spotlight -----------------------

        sourceCardRect() {
            const idx = this.openIndex !== null ? this.openIndex : this.activeIndex;
            const card = this.els[idx]?.querySelector('.rack-card');
            return card ? card.getBoundingClientRect() : null;
        },

        openSpotlight() {
            const item = this.activeItem;
            if (!item || this.spotlight) return;
            clearTimeout(this.closeTimer);

            const fromRect = this.sourceCardRect();
            this.spotlight = true;
            this.spotlightSettled = false;
            this.stopAutoPeek();
            document.body.classList.add('rack-lock');
            this.preloadAround();

            this.$nextTick(() => {
                this.paintItem(item.id);
                const flyer = document.getElementById(this.uid + '-flyer');

                if (flyer && fromRect && !this.reducedMotion) {
                    const toRect = flyer.getBoundingClientRect();
                    if (toRect.width > 10 && fromRect.width > 10) {
                        const dx = (fromRect.left + fromRect.width / 2) - (toRect.left + toRect.width / 2);
                        const dy = (fromRect.top + fromRect.height / 2) - (toRect.top + toRect.height / 2);
                        const s = clamp(fromRect.height / toRect.height, 0.45, 1.15);

                        flyer.style.transition = 'none';
                        flyer.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0) scale(${s.toFixed(3)})`;
                        void flyer.offsetWidth;
                        flyer.style.transition = 'transform 0.54s cubic-bezier(0.22, 1, 0.36, 1)';
                        requestAnimationFrame(() => {
                            flyer.style.transform = 'translate3d(0, 0, 0) scale(1)';
                            this.spotlightSettled = true;
                        });
                    } else {
                        this.spotlightSettled = true;
                    }
                } else {
                    this.spotlightSettled = true;
                }

                document.getElementById(this.uid + '-spot')?.focus({ preventScroll: true });
            });
        },

        closeSpotlight() {
            if (!this.spotlight) return;
            clearTimeout(this.closeTimer);

            const flyer = document.getElementById(this.uid + '-flyer');
            const toRect = this.sourceCardRect();

            if (flyer && toRect && !this.reducedMotion) {
                const curRect = flyer.getBoundingClientRect();
                if (curRect.width > 10 && toRect.width > 10) {
                    const dx = (toRect.left + toRect.width / 2) - (curRect.left + curRect.width / 2);
                    const dy = (toRect.top + toRect.height / 2) - (curRect.top + curRect.height / 2);
                    const s = clamp(toRect.height / curRect.height, 0.45, 1.15);
                    flyer.style.transition = 'transform 0.36s cubic-bezier(0.32, 0.72, 0, 1)';
                    flyer.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0) scale(${s.toFixed(3)})`;
                }
            }

            this.spotlightSettled = false;

            const finish = () => {
                this.spotlight = false;
                document.body.classList.remove('rack-lock');
                if (flyer) {
                    flyer.style.transition = 'none';
                    flyer.style.transform = '';
                }
                this.startAutoPeek(2800);
                this.$nextTick(() => {
                    const item = this.activeItem;
                    if (item) this.paintItem(item.id, { includeModal: false });
                });
            };

            if (this.reducedMotion) {
                finish();
            } else {
                this.closeTimer = setTimeout(finish, 330);
            }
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
