/**
 * Boutique 3D clothing rail with a quick-view spotlight.
 *
 * State
 *   activeIndex                - garment currently pulled out to the camera
 *   selectedVariantByItemId    - colour chosen per garment (item id -> colour id)
 *   sideByItemId               - 'front' | 'back' per garment
 *   pos / velocity             - spring-driven rail position (float index)
 *
 * Layout: every garment sits on a perspective rail. Its transform is derived
 * from its offset to `pos`: the centre piece faces the camera, neighbours turn
 * into a 3/4 side profile and part sideways to give the active piece room.
 * Transform origin is the top centre (hanger hook), so sway pivots from the rail.
 *
 * Images: base + wipe layers per face. A colour change sweeps the new image
 * down over the old one with clip-path. The back face shows the back image and
 * the flip shares its rotation with the hanger so it stays hooked on the rail.
 */
const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
const smooth = (value) => {
    const t = clamp(value, 0, 1);
    return t * t * (3 - 2 * t);
};

const SPRING_STIFFNESS = 220;
const SPRING_DAMPING = 25;
const SPRING_STEP = 0.008;
const WIPE_MS = 520;
const AUTO_SCROLL_MS = 3200;
const SIDE_TILT = 56; // degrees of side-profile turn for neighbours

// Hanger geometry (must match the compact SVG viewBox 120 x 120 in rack-stage.blade.php).
const HANGER_VIEW_W = 120;
const HANGER_RAIL_Y = 14; // svg y at the centre of the hook loop, where the rail passes
const HANGER_APEX_Y = 78; // svg y where the inner wood neck tucks inside the collar
const hangerCache = new Map();

/** Pick readable ink colour for a hanging paper tag background hex. */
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

/**
 * Measure a 4:5 garment cutout: how wide it is across the shoulders (fraction
 * of the canvas) and where its top edge sits (fraction of the height). The
 * hanger uses the top edge so its wooden neck lands on the collar and its hook
 * still loops over the rail.
 */
function measureHanger(url) {
    const fallback = { frac: 0.72, top: 0.05 };
    if (!url) return Promise.resolve(fallback);
    if (hangerCache.has(url)) return hangerCache.get(url);

    const promise = new Promise((resolve) => {
        const img = new Image();
        img.decoding = 'async';
        img.onload = () => {
            try {
                const w = 120;
                const h = 150;
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                ctx.drawImage(img, 0, 0, w, h);
                const data = ctx.getImageData(0, 0, w, h).data;
                const shoulderFrom = Math.round(h * 0.1);
                const shoulderTo = Math.round(h * 0.36);
                let widest = 0;
                let topRow = -1;
                for (let y = 0; y < h; y++) {
                    let first = -1;
                    let last = -1;
                    for (let x = 0; x < w; x++) {
                        if (data[(y * w + x) * 4 + 3] > 60) {
                            if (first < 0) first = x;
                            last = x;
                        }
                    }
                    if (first >= 0) {
                        if (topRow < 0) topRow = y;
                        if (y >= shoulderFrom && y <= shoulderTo) {
                            widest = Math.max(widest, last - first + 1);
                        }
                    }
                }
                resolve({
                    frac: widest > 0 ? clamp(widest / w, 0.44, 0.96) : fallback.frac,
                    top: topRow >= 0 ? topRow / h : fallback.top,
                });
            } catch (error) {
                resolve(fallback);
            }
        };
        img.onerror = () => resolve(fallback);
        img.src = url;
    });

    hangerCache.set(url, promise);

    return promise;
}

// Vertical reach of the hanger from the rail loop down to the wooden neck.
const HANGER_DROP = HANGER_APEX_Y - HANGER_RAIL_Y;

export default function rackRack(items = [], labels = {}) {
    return {
        items,
        labels,
        activeIndex: 0,
        selectedVariantByItemId: {},
        sideByItemId: {},
        spotlight: false,
        uid: '',

        // Non-reactive physics and DOM state.
        pos: 0,
        velocity: 0,
        rafId: null,
        lastTime: 0,
        clock: 0,
        dirSign: 1,
        spacing: 200,
        partGap: 120,
        cardWidth: 280,
        reducedMotion: false,
        els: [],
        drag: null,
        suppressClick: false,
        wheelAccum: 0,
        wheelTimer: null,
        resizeObserver: null,
        motionQuery: null,
        hoverTimer: null,
        hoverIndex: null,
        hoverCooldown: 0,
        hoveringStage: false,
        autoDir: 1,
        autoTimer: null,
        wipeTimers: {},
        wipeBusy: {},
        shown: {},
        hangerFrac: {},

        init() {
            this.uid = 'rack-' + Math.random().toString(36).slice(2, 8);
            this.dirSign = document.documentElement.dir === 'rtl' || document.body.dir === 'rtl' ? -1 : 1;
            this.motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.reducedMotion = this.motionQuery.matches;
            this.onMotionChange = (event) => {
                this.reducedMotion = event.matches;
                if (this.reducedMotion) this.stopAutoScroll();
                else this.startAutoScroll();
                this.render(0);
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

            // Start centered on the middle piece so both sides of the rail are full on first load.
            if (this.items.length > 2) {
                this.activeIndex = Math.floor((this.items.length - 1) / 2);
            }

            this.measure();
            this.pos = this.activeIndex;
            this.render(0);
            this.refreshAllHangers();

            // Paint initial images once Alpine has processed the teleported modal.
            this.$nextTick(() => this.paintItem(this.activeItem?.id, { includeModal: true }));

            this.resizeObserver = new ResizeObserver(() => {
                this.measure();
                this.render(0);
            });
            this.resizeObserver.observe(stage);

            this.lastTime = performance.now();
            this.rafId = requestAnimationFrame((now) => this.tick(now));
            this.startAutoScroll();
        },

        destroy() {
            if (this.rafId) cancelAnimationFrame(this.rafId);
            this.resizeObserver?.disconnect();
            this.motionQuery?.removeEventListener?.('change', this.onMotionChange);
            clearTimeout(this.wheelTimer);
            clearTimeout(this.hoverTimer);
            this.stopAutoScroll();
            for (const key of Object.keys(this.wipeTimers)) clearTimeout(this.wipeTimers[key]);
            document.body.classList.remove('rack-lock');
        },

        // ---- Slow auto-scroll (pauses on hover, drag, focus, spotlight) ---

        startAutoScroll(delay = AUTO_SCROLL_MS) {
            this.stopAutoScroll();
            if (this.reducedMotion || this.items.length < 2) return;
            this.autoTimer = setTimeout(() => {
                this.autoTimer = null;
                if (this.spotlight || this.drag || this.hoveringStage || document.hidden || this.reducedMotion) {
                    this.startAutoScroll(1200);
                    return;
                }
                const last = this.items.length - 1;
                if (this.activeIndex >= last) this.autoDir = -1;
                else if (this.activeIndex <= 0) this.autoDir = 1;
                this.goTo(this.activeIndex + this.autoDir);
                this.startAutoScroll(AUTO_SCROLL_MS);
            }, delay);
        },

        stopAutoScroll() {
            if (this.autoTimer) {
                clearTimeout(this.autoTimer);
                this.autoTimer = null;
            }
        },

        onStageEnter(event) {
            if (event.pointerType && event.pointerType !== 'mouse') return;
            this.hoveringStage = true;
            this.stopAutoScroll();
        },

        onStageLeave(event) {
            if (event.pointerType && event.pointerType !== 'mouse') return;
            this.hoveringStage = false;
            this.startAutoScroll(2200);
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

            // A single-colour product can carry one unassigned back image.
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

        srcFor(item, side) {
            const color = this.colorFor(item);

            if (side === 'back') return this.backUrl(item, color) || this.frontUrl(item, color);

            return this.frontUrl(item, color);
        },

        priceFor(item) {
            if (!item || typeof item !== 'object') return '';
            const color = this.colorFor(item);

            return (color && color.price) || item.price || '';
        },

        priceForId(itemId) {
            return this.priceFor(this.itemById(itemId));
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
            this.preload(this.srcFor(item, 'front'));
            if (this.hasBack(item)) this.preload(this.backUrl(item, this.colorFor(item)));

            for (const offset of [-1, 1]) {
                const neighbour = this.items[this.activeIndex + offset];
                if (neighbour) this.preload(this.srcFor(neighbour, 'front'));
            }
        },

        // ---- Hangers -------------------------------------------------------

        /** Size and hook the wooden hanger of one garment from its cutout. */
        applyHanger(index, url) {
            const el = this.els[index];
            const card = el?.querySelector('.rack-card');
            if (!el || !card || !url) return;

            const paint = (m) => {
                const cw = card.offsetWidth || this.cardWidth;
                const ch = card.offsetHeight || cw * 1.25;
                if (!cw) return;

                const stage = this.$refs.stage;
                const rail = stage.querySelector('.rack-rail');
                const stageRect = stage.getBoundingClientRect();
                const railRect = rail?.getBoundingClientRect();
                const railCenter = railRect ? railRect.top - stageRect.top + railRect.height / 2 : 42;

                // Keep the hook anchored to the rail and the compact wooden neck
                // hidden strictly behind the collar (zero wings sticking out).
                const collarGap = el.offsetTop + card.offsetTop + m.top * ch + 14 - railCenter;
                let scale = clamp(collarGap / HANGER_DROP, 0.38, 1.05);
                const w = clamp(scale * HANGER_VIEW_W, 0.22 * cw, 0.34 * cw);
                scale = w / HANGER_VIEW_W;

                const top = railCenter - HANGER_RAIL_Y * scale - el.offsetTop;
                el.style.setProperty('--hanger-w', w.toFixed(1) + 'px');
                el.style.setProperty('--hanger-top', top.toFixed(1) + 'px');
            };

            const cached = this.hangerFrac[url];
            if (cached) {
                paint(cached);
                return;
            }

            measureHanger(url).then((m) => {
                this.hangerFrac[url] = m;
                paint(m);
            });
        },

        refreshAllHangers() {
            for (let i = 0; i < this.els.length; i++) {
                const item = this.items[i];
                if (item) this.applyHanger(i, this.shown[item.id] || this.frontUrl(item, this.colorFor(item)));
            }
        },

        /** Place the spotlight hanger behind the enlarged garment. */
        positionSpotHanger(m) {
            const spot = document.getElementById(this.uid + '-spot');
            if (!spot) return;
            const flip = spot.querySelector('.rack-spot-flip');
            const hanger = spot.querySelector('.rack-spot-hanger');
            if (!flip || !hanger) return;

            const fw = flip.offsetWidth;
            const fh = flip.offsetHeight;
            if (!fw || !fh) {
                if (this.spotlight) {
                    setTimeout(() => {
                        if (this.spotlight) this.positionSpotHanger(m);
                    }, 60);
                }
                return;
            }

            const w = clamp(m.frac * 0.30, 0.18, 0.24) * fw;
            const scale = w / HANGER_VIEW_W;
            const left = flip.offsetLeft + fw / 2 - w / 2;
            // Seat the long hook stem deep behind the collar so it never floats on any colorway or viewport.
            const top = flip.offsetTop + fh * (m.top + 0.085) - 108 * scale;
            hanger.style.width = w.toFixed(1) + 'px';
            hanger.style.left = left.toFixed(1) + 'px';
            hanger.style.top = top.toFixed(1) + 'px';
        },

        applySpotHanger(itemId, url) {
            if (!url || !this.spotlight || String(this.activeItem?.id) !== String(itemId)) return;
            const cached = this.hangerFrac[url];
            if (cached) {
                this.positionSpotHanger(cached);
                return;
            }
            measureHanger(url).then((m) => {
                this.hangerFrac[url] = m;
                this.applySpotHanger(itemId, url);
            });
        },

        refreshHangers(itemId, url) {
            const index = this.itemIndex(itemId);
            if (index >= 0) this.applyHanger(index, url);
            this.applySpotHanger(itemId, url);
        },

        onWindowResize() {
            this.measure();
            if (!this.spotlight) return;
            const item = this.activeItem;
            if (!item) return;
            const url = this.frontUrl(item, this.colorFor(item));
            const cached = this.hangerFrac[url];
            if (cached) this.positionSpotHanger(cached);
            else this.applySpotHanger(item.id, url);
        },

        // ---- Image layers, vertical wipe and flip -------------------------

        itemLayers(itemId, { includeModal = true } = {}) {
            const layers = [];
            const collect = (root) => {
                if (!root) return;
                root.querySelectorAll('[data-face]').forEach((face) => {
                    const base = face.querySelector('[data-layer="base"]');
                    const wipe = face.querySelector('[data-layer="wipe"]');
                    if (base) layers.push({ side: face.dataset.face, base, wipe });
                });
            };

            const index = this.itemIndex(itemId);
            if (index >= 0) collect(this.els[index]);

            if (includeModal && this.spotlight && String(this.activeItem?.id) === String(itemId)) {
                collect(document.getElementById(this.uid + '-spot'));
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

        resetLayer(key, base, wipe, url) {
            clearTimeout(this.wipeTimers[key]);
            this.wipeBusy[key] = false;
            if (wipe) {
                wipe.classList.remove('is-wiping');
                wipe.style.transition = 'none';
                wipe.style.clipPath = 'inset(0 0 100% 0)';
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

        /**
         * Set the settled images for an item without animating (initial paint,
         * cycling the spotlight, closing it).
         */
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

            this.shown[itemId] = front;
            this.syncFlip(itemId);
            this.refreshHangers(itemId, front);
        },

        finishWipe(key, base, wipe, url) {
            this.wipeBusy[key] = false;
            if (base) {
                base.src = url;
                base.style.visibility = '';
            }
            if (wipe) {
                wipe.style.transition = 'none';
                wipe.classList.remove('is-wiping');
                wipe.style.clipPath = 'inset(0 0 100% 0)';
                void wipe.offsetWidth;
                wipe.style.transition = '';
                wipe.dataset.target = '';
            }
        },

        /**
         * Cross-layer the previous and next image per face and sweep the new one
         * down with clip-path. If a wipe is still running, it is committed first
         * so rapid clicks never leave a half-revealed or blank layer.
         */
        switchImages(itemId, { front, back, animate = true }) {
            const item = this.itemById(itemId);
            if (!item) return;

            this.refreshHangers(itemId, front);

            for (const { side, base, wipe } of this.itemLayers(itemId)) {
                const key = itemId + ':' + side;
                const nextUrl = side === 'back' ? back : front;
                const wasBusy = this.wipeBusy[key];
                clearTimeout(this.wipeTimers[key]);
                this.wipeBusy[key] = false;

                if (wipe) {
                    wipe.style.transition = 'none';
                    wipe.classList.remove('is-wiping');
                    wipe.style.clipPath = 'inset(0 0 100% 0)';
                }

                if (!nextUrl) {
                    base.removeAttribute('src');
                    base.style.visibility = 'hidden';
                    if (wipe) wipe.dataset.target = '';
                    continue;
                }

                base.style.visibility = '';

                if (wasBusy && wipe?.dataset.target) {
                    // Commit the in-flight target, then start the next wipe from it.
                    base.src = wipe.dataset.target;
                } else if (!base.getAttribute('src')) {
                    base.src = nextUrl;
                }

                const currentUrl = base.getAttribute('src') || '';

                if (!animate || this.reducedMotion || !wipe || currentUrl === nextUrl) {
                    base.src = nextUrl;
                    if (wipe) wipe.dataset.target = '';
                    void (wipe && wipe.offsetWidth);
                    if (wipe) wipe.style.transition = '';
                    continue;
                }

                wipe.src = nextUrl;
                wipe.dataset.target = nextUrl;
                wipe.style.transition = 'none';
                wipe.style.clipPath = 'inset(0 0 100% 0)';
                void wipe.offsetWidth; // flush the hidden start state
                wipe.style.transition = '';
                wipe.style.clipPath = 'inset(0 0 0 0)';
                wipe.classList.add('is-wiping');
                this.wipeBusy[key] = true;
                this.wipeTimers[key] = setTimeout(() => this.finishWipe(key, base, wipe, nextUrl), WIPE_MS + 70);
            }

            this.syncFlip(itemId);
        },

        selectColor(itemId, colorId) {
            const item = this.itemById(itemId);
            if (!item) return;
            if (String(this.selectedVariantByItemId[itemId]) === String(colorId)) return;

            const color = this.colorById(item, colorId);
            if (!color) return;

            this.selectedVariantByItemId[itemId] = color.id;

            // A colourway without a back image drops immediately back to the front view.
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

        // ---- Layout -------------------------------------------------------

        measure() {
            const stage = this.$refs.stage;
            const width = stage.clientWidth || 1;
            const reference = this.els[0]?.querySelector('.rack-card');
            const cardWidth = reference ? reference.offsetWidth : Math.min(width * 0.62, 292);

            this.cardWidth = cardWidth || 260;
            // Tight physical boutique cluster: unfocused pieces angle sharply into
            // side profile and part outward smoothly when the active garment faces forward.
            this.spacing = this.cardWidth * 0.24;
            this.partGap = this.cardWidth * 0.40;

            if (this.els.length) this.refreshAllHangers();
        },

        render(now = 0) {
            const dir = this.dirSign;
            const spacing = this.spacing;
            const gap = this.partGap;
            const swayOn = !this.reducedMotion;
            const swing = swayOn ? clamp(-this.velocity * 0.9, -6, 6) : 0;
            const t = this.clock;

            const stage = this.$refs.stage;
            const rail = stage?.querySelector('.rack-rail');
            const railHalf = rail ? Math.max(120, rail.offsetWidth / 2 - 18) : 9999;

            for (let i = 0; i < this.els.length; i++) {
                const el = this.els[i];
                const swingEl = el.querySelector('.rack-swing');
                if (!swingEl) continue;

                const offset = i - this.pos;
                const abs = Math.abs(offset);
                const sign = offset > 0 ? 1 : -1;
                const near = smooth(1 - abs); // 1 at the centre, 0 at neighbours

                // Video-style cluster: neighbours hang nearly sideways along the rail
                // and smoothly part left/right when the active piece turns to face forward.
                const part = sign * gap * smooth(clamp(abs, 0, 1));

                const x = (offset * spacing + part) * dir;
                const pastRail = Math.abs(x) > railHalf;
                const hidden = abs > 5.5 || pastRail;
                const tiltAbs = abs < 1 ? abs * 74 : Math.min(82, 74 + (abs - 1) * 2.5);
                const tilt = abs < 0.0001 ? 0 : -dir * sign * tiltAbs;
                const z = 95 * near - Math.min(abs, 4) * 18;
                const scale = 1.04 - Math.min(abs, 3.5) * 0.032;
                const brightness = 0.9 + near * 0.12;
                const sway = swayOn
                    ? Math.sin(t * 1.1 + i * 1.9) * 0.55 * (1 - near * 0.92)
                      + swing * (0.16 + 0.84 * (1 - near * 0.8))
                    : 0;
                const edgeFade = clamp((railHalf - Math.abs(x)) / 36, 0, 1);
                const opacity = hidden ? 0 : clamp(1 - Math.max(0, abs - 4.2) * 0.6, 0.25, 1) * edgeFade;
                el.style.zIndex = String(100 - Math.round(abs * 10));
                el.style.pointerEvents = hidden ? 'none' : 'auto';
                el.classList.toggle('is-active', i === this.activeIndex);

                swingEl.style.transform =
                    `translate3d(${x.toFixed(2)}px, 0, ${z.toFixed(1)}px) ` +
                    `rotateY(${tilt.toFixed(2)}deg) scale(${scale.toFixed(3)}) rotateZ(${sway.toFixed(2)}deg)`;
                swingEl.style.opacity = opacity.toFixed(3);
                swingEl.style.setProperty('--shadow-o', (0.14 + near * 0.18).toFixed(3));
                swingEl.style.setProperty('--garment-b', brightness.toFixed(3));

                const card = el.querySelector('.rack-card');
                if (card) {
                    card.tabIndex = i === this.activeIndex ? 0 : -1;
                    card.setAttribute('aria-hidden', i === this.activeIndex ? 'false' : 'true');
                }
            }
        },

        // ---- Navigation ---------------------------------------------------

        step(delta) {
            this.goTo(this.activeIndex + delta);
        },

        goTo(index, { animate = true } = {}) {
            const target = clamp(index, 0, this.items.length - 1);
            const changed = target !== this.activeIndex;
            const previous = this.items[this.activeIndex];
            this.activeIndex = target;

            // A garment you step away from returns to its front view.
            if (changed && previous && this.sideByItemId[previous.id] === 'back') {
                this.sideByItemId[previous.id] = 'front';
                this.syncFlip(previous.id);
            }

            if (this.spotlight && changed) {
                this.preloadAround();
                this.$nextTick(() => {
                    const item = this.activeItem;
                    if (item) this.paintItem(item.id);
                    const dialog = document.getElementById(this.uid + '-spot');
                    if (dialog) dialog.scrollTop = 0;
                });
            }

            if (this.reducedMotion || !animate) {
                this.pos = target;
                this.velocity = 0;
                this.render(0);

                return;
            }
        },

        tick(now) {
            const dt = Math.min(0.032, Math.max(0.001, (now - this.lastTime) / 1000));
            this.lastTime = now;
            this.clock += dt;

            const target = this.activeIndex;
            const moving = Math.abs(this.pos - target) > 0.0005 || Math.abs(this.velocity) > 0.01;

            if (moving && !this.drag) {
                const steps = Math.max(1, Math.ceil(dt / SPRING_STEP));
                const h = dt / steps;

                for (let i = 0; i < steps; i++) {
                    const accel = -SPRING_STIFFNESS * (this.pos - target) - SPRING_DAMPING * this.velocity;
                    this.velocity += accel * h;
                    this.pos += this.velocity * h;
                }

                if (Math.abs(this.pos - target) < 0.0015 && Math.abs(this.velocity) < 0.02) {
                    this.pos = target;
                    this.velocity = 0;
                }
            }

            this.render(now);
            this.rafId = requestAnimationFrame((next) => this.tick(next));
        },

        onArrow(side, event) {
            if (event?.defaultPrevented) return;
            event?.preventDefault();
            event?.stopPropagation();
            this.step(side * this.dirSign);
        },

        onKeydown(event) {
            if (this.spotlight) return;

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

        // ---- Hover / focus ------------------------------------------------

        /**
         * Pull a neighbour out only when the pointer comes to rest on it.
         * Moving the pointer across a garment toward the colour tags (or to the
         * arrows) must never switch the rail by accident.
         */
        onItemEnter(index, event) {
            if (this.spotlight || this.drag || this.suppressClick) return;
            if (event.pointerType && event.pointerType !== 'mouse') return;

            this.hoverIndex = index;
            clearTimeout(this.hoverTimer);
            if (index === this.activeIndex) return;
            if (performance.now() < this.hoverCooldown) return;

            this.hoverTimer = setTimeout(() => {
                if (this.drag || this.spotlight || this.hoverIndex !== index) return;
                if (this.suppressClick) return;
                this.hoverCooldown = performance.now() + 120;
                this.goTo(index);
            }, 55);
        },

        onItemLeave(index, event) {
            if (event.pointerType && event.pointerType !== 'mouse') return;
            if (this.hoverIndex === index) {
                this.hoverIndex = null;
            }
            clearTimeout(this.hoverTimer);
        },

        /**
         * Hover intent: every pointer move inside a card restarts the dwell
         * timer, so the rail only switches when the pointer truly comes to rest.
         */
        trackHoverMove() {
            const index = this.hoverIndex;
            if (index === null || index === this.activeIndex) return;

            clearTimeout(this.hoverTimer);
            this.hoverTimer = setTimeout(() => {
                if (this.drag || this.spotlight || this.hoverIndex !== index || this.suppressClick) return;
                this.hoverCooldown = performance.now() + 120;
                this.goTo(index);
            }, 55);
        },

        onItemFocus(index) {
            if (this.spotlight || this.drag) return;
            if (index !== this.activeIndex) this.goTo(index);
        },

        // ---- Pointer drag with momentum -----------------------------------

        onPointerDown(event) {
            if (this.spotlight || this.items.length < 2) return;
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            if (event.target.closest?.('[data-no-drag]')) return;

            clearTimeout(this.hoverTimer);
            this.hoverIndex = null;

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
            if (!drag || event.pointerId !== drag.id) {
                if (!drag && event.pointerType === 'mouse') this.trackHoverMove(event);
                return;
            }

            const dx = event.clientX - drag.startX;
            const dy = event.clientY - drag.startY;

            if (!drag.locked) {
                if (Math.abs(dx) < 7 && Math.abs(dy) < 7) return;

                // A mostly vertical gesture is a page scroll, not a rail drag.
                if (Math.abs(dy) > Math.abs(dx)) {
                    this.drag = null;

                    return;
                }

                drag.locked = true;
                this.velocity = 0;

                try {
                    this.$refs.stage.setPointerCapture(event.pointerId);
                } catch (error) {
                    // Pointer capture is optional; the drag still works inside the stage.
                }
                this.$refs.stage.classList.add('is-dragging');
            }

            const unit = Math.max(160, this.cardWidth * 0.82);
            const now = performance.now();
            const dt = Math.max(8, now - drag.lastTime) / 1000;
            const nextPos = clamp(
                drag.startPos - (dx * this.dirSign) / unit,
                -0.35,
                this.items.length - 1 + 0.35,
            );
            const instant = (nextPos - drag.lastPos) / dt;

            this.velocity = clamp(this.velocity * 0.6 + instant * 0.4, -14, 14);
            drag.lastPos = nextPos;
            drag.lastTime = now;
            this.pos = nextPos;
            this.render(now);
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
            // Hover re-fires on the card under the cursor after capture is
            // released; keep it from snapping the rail back after a drag.
            this.hoverCooldown = performance.now() + 450;
            clearTimeout(this.hoverTimer);
            setTimeout(() => {
                this.suppressClick = false;
            }, 60);

            const momentum = this.reducedMotion ? 0 : clamp(this.velocity * 0.05, -0.65, 0.65);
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
            const item = this.activeItem;
            if (!item || this.spotlight) return;

            this.spotlight = true;
            this.hoverIndex = null;
            clearTimeout(this.hoverTimer);
            this.stopAutoScroll();
            document.body.classList.add('rack-lock');
            this.preloadAround();
            this.$nextTick(() => {
                this.paintItem(item.id);
                document.getElementById(this.uid + '-spot')?.focus();
            });
        },

        closeSpotlight() {
            if (!this.spotlight) return;

            this.spotlight = false;
            document.body.classList.remove('rack-lock');
            this.startAutoScroll(2800);
            this.$nextTick(() => {
                const item = this.activeItem;
                if (item) this.paintItem(item.id, { includeModal: false });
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
