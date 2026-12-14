import './bootstrap';
import 'maplibre-gl/dist/maplibre-gl.css';
import Alpine from 'alpinejs';
import imageCropper from './image-cropper';
import liveMap from './live-map';

window.Alpine = Alpine;

function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

Alpine.data('countUp', (target, isMoney = false, currencySymbol = '৳') => ({
    display: '',
    init() {
        const numeric = Number(target) || 0;
        const format = (val) => {
            const hasDecimals = Math.abs(numeric % 1) > 0.001;
            const rounded = hasDecimals ? Number(val.toFixed(2)) : Math.round(val);
            const formatted = rounded.toLocaleString('en-US', {
                minimumFractionDigits: hasDecimals ? 2 : 0,
                maximumFractionDigits: hasDecimals ? 2 : 0,
            });
            return isMoney ? `${currencySymbol}${formatted}` : formatted;
        };

        if (prefersReducedMotion() || numeric === 0) {
            this.display = format(numeric);
            return;
        }

        const duration = 450;
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            this.display = format(numeric * eased);
            if (progress < 1) {
                requestAnimationFrame(tick);
            } else {
                this.display = format(numeric);
            }
        };

        requestAnimationFrame(tick);
    },
}));

Alpine.data('liveMap', liveMap);
Alpine.data('imageCropper', imageCropper);

Alpine.data('orderForm', (config) => ({
    products: config.products || [],
    items: (config.initialItems && config.initialItems.length > 0)
        ? config.initialItems.map((row) => ({
              product_id: String(row.product_id || ''),
              quantity: Math.max(1, Number(row.quantity) || 1),
          }))
        : [{ product_id: config.products?.[0] ? String(config.products[0].id) : '', quantity: 1 }],
    customer: {
        phone: config.initialCustomer?.phone || '',
        name: config.initialCustomer?.name || '',
        alt_phone: config.initialCustomer?.alt_phone || '',
        address: config.initialCustomer?.address || '',
        area: config.initialCustomer?.area || '',
        landmark: config.initialCustomer?.landmark || '',
        lat: config.initialCustomer?.lat || '',
        lng: config.initialCustomer?.lng || '',
    },
    deliveryFee: Number(config.initialDeliveryFee ?? 0),
    discount: Number(config.initialDiscount ?? 0),
    lookupUrl: config.lookupUrl,
    currencySymbol: config.currencySymbol || '৳',
    lookupState: 'idle', // idle | searching | found | not_found
    lookupMessage: '',
    lookupTimer: null,

    init() {
        if (this.customer.phone && !this.customer.name) {
            this.performLookup(this.customer.phone);
        }
    },

    productMap() {
        const map = {};
        for (const p of this.products) {
            map[String(p.id)] = p;
        }
        return map;
    },

    findProduct(productId) {
        return this.productMap()[String(productId)] || null;
    },

    lineTotal(item) {
        const product = this.findProduct(item.product_id);
        if (!product) return 0;
        const qty = Math.max(0, Number(item.quantity) || 0);
        return Math.round(Number(product.price) * qty * 100) / 100;
    },

    get subtotal() {
        return this.items.reduce((sum, item) => sum + this.lineTotal(item), 0);
    },

    get total() {
        const fee = Math.max(0, Number(this.deliveryFee) || 0);
        const disc = Math.max(0, Number(this.discount) || 0);
        return Math.max(0, Math.round((this.subtotal + fee - disc) * 100) / 100);
    },

    get emptyCylindersExpected() {
        return this.items.reduce((sum, item) => {
            const product = this.findProduct(item.product_id);
            if (product && product.type === 'refill') {
                return sum + Math.max(0, Number(item.quantity) || 0);
            }
            return sum;
        }, 0);
    },

    formatMoney(amount) {
        const val = Number(amount) || 0;
        const hasDecimals = Math.abs(val % 1) > 0.001;
        return this.currencySymbol + val.toLocaleString('en-US', {
            minimumFractionDigits: hasDecimals ? 2 : 0,
            maximumFractionDigits: hasDecimals ? 2 : 0,
        });
    },

    addItem() {
        const defaultId = this.products[0] ? String(this.products[0].id) : '';
        this.items.push({ product_id: defaultId, quantity: 1 });
    },

    removeItem(index) {
        if (this.items.length <= 1) return;
        this.items.splice(index, 1);
    },

    scheduleLookup() {
        clearTimeout(this.lookupTimer);
        const raw = (this.customer.phone || '').replace(/\D+/g, '');
        if (raw.length < 11) {
            this.lookupState = 'idle';
            this.lookupMessage = '';
            return;
        }
        this.lookupState = 'searching';
        this.lookupTimer = setTimeout(() => {
            this.performLookup(this.customer.phone);
        }, 300);
    },

    async performLookup(phone) {
        if (!this.lookupUrl || !phone) return;
        this.lookupState = 'searching';
        try {
            const res = await fetch(`${this.lookupUrl}?phone=${encodeURIComponent(phone)}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) {
                this.lookupState = 'idle';
                return;
            }
            const data = await res.json();
            if (data.found && data.customer) {
                this.customer.phone = data.customer.phone || this.customer.phone;
                this.customer.name = data.customer.name || '';
                this.customer.alt_phone = data.customer.alt_phone || '';
                this.customer.address = data.customer.address || '';
                this.customer.area = data.customer.area || '';
                this.customer.landmark = data.customer.landmark || '';
                this.customer.lat = data.customer.lat ?? '';
                this.customer.lng = data.customer.lng ?? '';
                this.lookupState = 'found';
                const count = data.customer.orders_count ?? 0;
                this.lookupMessage = `Returning customer (${count} past ${count === 1 ? 'order' : 'orders'})`;
            } else {
                this.lookupState = 'not_found';
                this.lookupMessage = 'New customer — details will be saved automatically.';
            }
        } catch {
            this.lookupState = 'idle';
        }
    },
}));

Alpine.start();
