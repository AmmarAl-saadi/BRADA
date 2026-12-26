import Alpine from 'alpinejs';
import rackRack from './rack';
import lookbookStage from './lookbook';
import footwearWheel from './wheel';

window.Alpine = Alpine;

/**
 * Global storefront helpers. Everything degrades gracefully without JS:
 * forms post normally, drawers are links to full pages.
 */
Alpine.data('productOptions', (variants, initial = {}) => ({
    // ?color=<id> preselects a colourway (server sets it; this also covers static pages).
    colour: initial.colour ?? (Number(new URLSearchParams(window.location.search).get('color')) || null),
    size: initial.size ?? null,
    quantity: 1,
    variants,
    get variant() {
        return this.variants.find(
            (v) => String(v.color_id) === String(this.colour) && String(v.size_id) === String(this.size),
        );
    },
    get image() {
        if (!this.variant || !this.variant.image) return null;
        return this.variant.image;
    },
    get stock() {
        return this.variant ? Number(this.variant.stock) : 0;
    },
    get available() {
        return this.stock > 0;
    },
    get price() {
        return this.variant && this.variant.price ? this.variant.price : initial.basePrice;
    },
    sizeStock(sizeId) {
        const found = this.variants.find(
            (v) => String(v.color_id) === String(this.colour) && String(v.size_id) === String(sizeId),
        );
        return found ? Number(found.stock) : 0;
    },
}));

Alpine.data('rackRack', rackRack);
Alpine.data('lookbookStage', lookbookStage);
Alpine.data('footwearWheel', footwearWheel);

Alpine.data('miniCart', (count = 0) => ({
    open: false,
    count,
    show() {
        this.open = true;
    },
    hide() {
        this.open = false;
    },
}));

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});
