import * as maplibregl from 'maplibre-gl';

// MapLibre uses [lng, lat] coordinates
const DHAKA_CENTER = [90.4000, 23.7808];

// OpenFreeMap Liberty: 100% free, zero-API-key GPU vector tiles (razor-sharp on any DPI / 4K screen)
const VECTOR_STYLE_URL = 'https://tiles.openfreemap.org/styles/liberty';

const SATELLITE_STYLE = {
    version: 8,
    sources: {
        esri: {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            attribution: 'Tiles &copy; Esri World Imagery',
        },
    },
    layers: [
        {
            id: 'esri-satellite',
            type: 'raster',
            source: 'esri',
            minzoom: 0,
            maxzoom: 19,
        },
    ],
};

const ROUTES_SOURCE_ID = 'rider-order-routes';
const ROUTES_LAYER_ID = 'rider-order-routes-layer';

const STATUS_BADGE_CLASSES = {
    amber: 'background:#FEF3C7;color:#92400E;',
    sky: 'background:#E0F2FE;color:#075985;',
    violet: 'background:#EDE9FE;color:#5B21B6;',
    emerald: 'background:#D1FAE5;color:#065F46;',
    rose: 'background:#FFE4E6;color:#9F1239;',
    slate: 'background:#F1F5F9;color:#334155;',
};

const ORDER_PIN_COLORS = {
    pending: '#D97706',
    assigned: '#0284C7',
    out_for_delivery: '#7C3AED',
};

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function buildRiderElement(rider) {
    const isFreshAndActive = Boolean(rider.is_on_duty && rider.is_fresh);
    const bg = isFreshAndActive ? '#E65100' : '#64748B';
    const opacity = isFreshAndActive ? '1' : '0.8';
    const pulse = isFreshAndActive
        ? '<span class="rider-pulse-ring" style="position:absolute;inset:-4px;border-radius:9999px;background:#E65100;"></span>'
        : '';
    const initials = escapeHtml((rider.name || 'R').slice(0, 2).toUpperCase());
    const nameLabel = escapeHtml(rider.name);

    const el = document.createElement('div');
    el.style.cursor = 'pointer';
    el.innerHTML = `
        <div style="display:flex;flex-direction:column;align-items:center;opacity:${opacity};pointer-events:auto;">
            <div style="position:relative;width:34px;height:34px;border-radius:9999px;background:${bg};border:2.5px solid #FFFFFF;box-shadow:0 4px 10px rgba(15,41,66,0.28);display:flex;align-items:center;justify-content:center;color:#FFFFFF;font-weight:700;font-size:12px;">
                ${pulse}
                <span style="position:relative;z-index:1;">${initials}</span>
            </div>
            <span style="margin-top:3px;padding:1px 7px;border-radius:9999px;background:#0F2942;color:#FFFFFF;font-size:11px;font-weight:600;white-space:nowrap;box-shadow:0 2px 6px rgba(0,0,0,0.2);">
                ${nameLabel}
            </span>
        </div>
    `;
    return el;
}

function buildOrderElement(order) {
    const fill = ORDER_PIN_COLORS[order.status] || '#0F2942';
    const code = escapeHtml(order.code);

    const el = document.createElement('div');
    el.style.cursor = 'pointer';
    el.title = code;
    el.innerHTML = `
        <div style="display:flex;flex-direction:column;align-items:center;">
            <svg width="28" height="34" viewBox="0 0 28 34" fill="none" xmlns="http://www.w3.org/2000/svg" style="filter:drop-shadow(0 3px 5px rgba(15,41,66,0.28));">
                <path d="M14 0C6.268 0 0 6.268 0 14C0 23.5 14 34 14 34C14 34 28 23.5 28 14C28 6.268 21.732 0 14 0Z" fill="${fill}"/>
                <circle cx="14" cy="13.5" r="5.5" fill="#FFFFFF"/>
            </svg>
        </div>
    `;
    return el;
}

function riderPopupHtml(rider) {
    const dutyBadge = rider.is_on_duty
        ? '<span style="padding:2px 8px;border-radius:9999px;font-size:11px;font-weight:600;background:#D1FAE5;color:#065F46;">On duty</span>'
        : '<span style="padding:2px 8px;border-radius:9999px;font-size:11px;font-weight:600;background:#F1F5F9;color:#475569;">Off duty</span>';

    const freshness = rider.is_fresh
        ? `<span style="color:#059669;font-weight:600;">${escapeHtml(rider.last_seen_human)}</span>`
        : `<span style="color:#D97706;font-weight:600;">Stale (${escapeHtml(rider.last_seen_human)})</span>`;

    const orderLine = rider.current_order
        ? `<div style="margin-top:8px;padding-top:8px;border-top:1px solid #E2E8F0;font-size:12px;">
                <div style="color:#64748B;">Current order</div>
                <a href="${escapeHtml(rider.current_order.url)}" style="color:#E65100;font-weight:600;text-decoration:none;">
                    ${escapeHtml(rider.current_order.code)}
                </a>
                <span style="color:#475569;"> · ${escapeHtml(rider.current_order.area || rider.current_order.customer_name || '')}</span>
           </div>`
        : '<div style="margin-top:6px;font-size:12px;color:#64748B;">No active order assigned</div>';

    const phoneHtml = rider.phone
        ? `<div style="margin-top:4px;font-size:12px;"><a href="tel:${escapeHtml(rider.phone)}" style="color:#0F2942;text-decoration:underline;">${escapeHtml(rider.phone)}</a></div>`
        : '';

    return `
        <div style="min-width:190px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <a href="${escapeHtml(rider.url)}" style="font-weight:700;font-size:14px;color:#0F2942;text-decoration:none;">
                    ${escapeHtml(rider.name)}
                </a>
                ${dutyBadge}
            </div>
            ${phoneHtml}
            <div style="margin-top:6px;font-size:12px;color:#475569;">
                Last ping: ${freshness}
            </div>
            ${orderLine}
        </div>
    `;
}

function orderPopupHtml(order) {
    const badgeStyle = STATUS_BADGE_CLASSES[order.status_color] || STATUS_BADGE_CLASSES.slate;
    const riderHtml = order.rider_name
        ? `<div style="margin-top:4px;font-size:12px;color:#475569;">Rider: <strong>${escapeHtml(order.rider_name)}</strong></div>`
        : '<div style="margin-top:4px;font-size:12px;color:#D97706;">Unassigned</div>';

    return `
        <div style="min-width:200px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <a href="${escapeHtml(order.url)}" style="font-weight:700;font-size:13px;color:#E65100;text-decoration:none;">
                    ${escapeHtml(order.code)}
                </a>
                <span style="padding:2px 8px;border-radius:9999px;font-size:11px;font-weight:600;${badgeStyle}">
                    ${escapeHtml(order.status_label)}
                </span>
            </div>
            <div style="margin-top:6px;font-size:12px;font-weight:600;color:#0F2942;">${escapeHtml(order.customer_name)}</div>
            <div style="font-size:12px;color:#475569;">${escapeHtml(order.area ? `${order.area} — ` : '')}${escapeHtml(order.address)}</div>
            <div style="margin-top:4px;font-size:12px;font-weight:700;color:#0F2942;">${escapeHtml(order.total_formatted)}</div>
            ${riderHtml}
        </div>
    `;
}

export default function liveMap({ endpoint, pollIntervalMs = 10000 }) {
    return {
        loading: true,
        error: null,
        riders: [],
        orders: [],
        updatedAtLabel: 'Connecting…',
        selectedRiderId: null,
        mapStyleMode: 'vector',
        map: null,
        styleReady: false,
        resizeObserver: null,
        riderEntries: new Map(),
        orderMarkers: new Map(),
        pollTimer: null,
        hasFittedOnce: false,

        init() {
            this.$nextTick(() => {
                this.mountMap();
            });
        },

        mountMap() {
            const container = this.$refs.mapCanvas;
            if (!container || this.map) {
                return;
            }

            this.map = new maplibregl.Map({
                container,
                style: VECTOR_STYLE_URL,
                center: DHAKA_CENTER,
                zoom: 12.5,
                maxZoom: 20,
                pixelRatio: window.devicePixelRatio || 2,
                attributionControl: { compact: true },
            });

            this.map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');

            // Lightweight Vector / Satellite toggle control
            const self = this;
            const styleToggleControl = {
                onAdd() {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'maplibregl-ctrl maplibregl-ctrl-group';
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.title = 'Switch Street / Satellite';
                    btn.textContent = 'SAT';
                    btn.style.cssText = 'font-size:10px;font-weight:700;width:30px;height:30px;color:#0F2942;';
                    btn.addEventListener('click', () => {
                        self.mapStyleMode = self.mapStyleMode === 'vector' ? 'satellite' : 'vector';
                        btn.textContent = self.mapStyleMode === 'vector' ? 'SAT' : 'MAP';
                        self.styleReady = false;
                        self.map.setStyle(self.mapStyleMode === 'vector' ? VECTOR_STYLE_URL : SATELLITE_STYLE);
                    });
                    wrapper.appendChild(btn);
                    return wrapper;
                },
                onRemove() {},
            };
            this.map.addControl(styleToggleControl, 'top-right');

            this.map.on('style.load', () => {
                this.styleReady = true;
                this.ensureRoutesLayer();
                this.syncRoutes();
            });

            if (typeof ResizeObserver !== 'undefined') {
                this.resizeObserver = new ResizeObserver(() => {
                    this.map?.resize();
                });
                this.resizeObserver.observe(container);
            }
            setTimeout(() => this.map?.resize(), 150);
            setTimeout(() => this.map?.resize(), 600);

            this.fetchData();
            this.pollTimer = setInterval(() => this.fetchData(), pollIntervalMs);
        },

        ensureRoutesLayer() {
            if (!this.map || !this.styleReady) {
                return;
            }
            if (!this.map.getSource(ROUTES_SOURCE_ID)) {
                this.map.addSource(ROUTES_SOURCE_ID, {
                    type: 'geojson',
                    data: { type: 'FeatureCollection', features: [] },
                });
            }
            if (!this.map.getLayer(ROUTES_LAYER_ID)) {
                this.map.addLayer({
                    id: ROUTES_LAYER_ID,
                    type: 'line',
                    source: ROUTES_SOURCE_ID,
                    layout: { 'line-join': 'round', 'line-cap': 'round' },
                    paint: {
                        'line-color': ['get', 'color'],
                        'line-width': 3.2,
                        'line-opacity': 0.78,
                        'line-dasharray': [2, 2],
                    },
                });
            }
        },

        destroy() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
            for (const entry of this.riderEntries.values()) {
                if (entry.animFrame) {
                    cancelAnimationFrame(entry.animFrame);
                }
                entry.marker.remove();
            }
            this.riderEntries.clear();
            for (const entry of this.orderMarkers.values()) {
                entry.marker.remove();
            }
            this.orderMarkers.clear();
            if (this.resizeObserver) {
                this.resizeObserver.disconnect();
                this.resizeObserver = null;
            }
            if (this.map) {
                this.map.remove();
                this.map = null;
            }
        },

        async fetchData() {
            try {
                const response = await fetch(endpoint, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const payload = await response.json();
                this.riders = payload.riders || [];
                this.orders = payload.orders || [];
                this.error = null;
                this.updatedAtLabel = new Date().toLocaleTimeString([], {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                });

                this.syncMarkers();
                if (!this.hasFittedOnce) {
                    this.fitAll(false);
                    this.hasFittedOnce = true;
                }
            } catch (err) {
                this.error = 'Unable to refresh live positions. Retrying…';
            } finally {
                this.loading = false;
            }
        },

        syncMarkers() {
            if (!this.map) {
                return;
            }

            const seenRiderIds = new Set();

            for (const rider of this.riders) {
                if (rider.lat === null || rider.lng === null) {
                    continue;
                }

                seenRiderIds.add(rider.id);
                const nextLngLat = [Number(rider.lng), Number(rider.lat)];
                const existing = this.riderEntries.get(rider.id);
                const iconKey = `${rider.is_on_duty ? 1 : 0}-${rider.is_fresh ? 1 : 0}-${rider.name}`;

                if (!existing) {
                    const popup = new maplibregl.Popup({ offset: 24, maxWidth: '260px' })
                        .setHTML(riderPopupHtml(rider));
                    const marker = new maplibregl.Marker({
                        element: buildRiderElement(rider),
                        anchor: 'center',
                    })
                        .setLngLat(nextLngLat)
                        .setPopup(popup)
                        .addTo(this.map);

                    marker.getElement().style.zIndex = rider.is_on_duty && rider.is_fresh ? '15' : '10';

                    this.riderEntries.set(rider.id, {
                        marker,
                        popup,
                        iconKey,
                        animFrame: null,
                    });
                } else {
                    if (existing.iconKey !== iconKey) {
                        const wasOpen = existing.popup.isOpen();
                        existing.marker.remove();
                        const popup = new maplibregl.Popup({ offset: 24, maxWidth: '260px' })
                            .setHTML(riderPopupHtml(rider));
                        const marker = new maplibregl.Marker({
                            element: buildRiderElement(rider),
                            anchor: 'center',
                        })
                            .setLngLat(nextLngLat)
                            .setPopup(popup)
                            .addTo(this.map);
                        marker.getElement().style.zIndex = rider.is_on_duty && rider.is_fresh ? '15' : '10';
                        if (wasOpen) {
                            marker.togglePopup();
                        }
                        existing.marker = marker;
                        existing.popup = popup;
                        existing.iconKey = iconKey;
                    } else {
                        existing.popup.setHTML(riderPopupHtml(rider));
                        this.animateMarker(existing, nextLngLat);
                    }
                }
            }

            for (const [riderId, entry] of this.riderEntries.entries()) {
                if (!seenRiderIds.has(riderId)) {
                    if (entry.animFrame) {
                        cancelAnimationFrame(entry.animFrame);
                    }
                    entry.marker.remove();
                    this.riderEntries.delete(riderId);
                }
            }

            const seenOrderCodes = new Set();

            for (const order of this.orders) {
                if (order.lat === null || order.lng === null) {
                    continue;
                }

                seenOrderCodes.add(order.code);
                const lngLat = [Number(order.lng), Number(order.lat)];
                const existing = this.orderMarkers.get(order.code);
                const statusKey = `${order.status}`;

                if (!existing) {
                    const popup = new maplibregl.Popup({ offset: 28, maxWidth: '260px' })
                        .setHTML(orderPopupHtml(order));
                    const marker = new maplibregl.Marker({
                        element: buildOrderElement(order),
                        anchor: 'bottom',
                    })
                        .setLngLat(lngLat)
                        .setPopup(popup)
                        .addTo(this.map);
                    marker.getElement().style.zIndex = '5';
                    this.orderMarkers.set(order.code, { marker, popup, statusKey, lngLat });
                } else {
                    existing.lngLat = lngLat;
                    existing.marker.setLngLat(lngLat);
                    existing.popup.setHTML(orderPopupHtml(order));
                    if (existing.statusKey !== statusKey) {
                        const wasOpen = existing.popup.isOpen();
                        existing.marker.remove();
                        const marker = new maplibregl.Marker({
                            element: buildOrderElement(order),
                            anchor: 'bottom',
                        })
                            .setLngLat(lngLat)
                            .setPopup(existing.popup)
                            .addTo(this.map);
                        marker.getElement().style.zIndex = '5';
                        if (wasOpen) {
                            marker.togglePopup();
                        }
                        existing.marker = marker;
                        existing.statusKey = statusKey;
                    }
                }
            }

            for (const [code, entry] of this.orderMarkers.entries()) {
                if (!seenOrderCodes.has(code)) {
                    entry.marker.remove();
                    this.orderMarkers.delete(code);
                }
            }

            this.syncRoutes();
        },

        syncRoutes() {
            if (!this.map || !this.styleReady) {
                return;
            }
            this.ensureRoutesLayer();
            const source = this.map.getSource(ROUTES_SOURCE_ID);
            if (!source) {
                return;
            }

            const features = [];
            for (const rider of this.riders) {
                const orderCode = rider.current_order?.code;
                if (!orderCode || rider.lat === null || rider.lng === null) {
                    continue;
                }
                const orderEntry = this.orderMarkers.get(orderCode);
                if (!orderEntry) {
                    continue;
                }
                features.push({
                    type: 'Feature',
                    properties: {
                        color: rider.is_on_duty && rider.is_fresh ? '#E65100' : '#94A3B8',
                    },
                    geometry: {
                        type: 'LineString',
                        coordinates: [
                            [Number(rider.lng), Number(rider.lat)],
                            orderEntry.lngLat,
                        ],
                    },
                });
            }

            source.setData({ type: 'FeatureCollection', features });
        },

        animateMarker(entry, targetLngLat) {
            const current = entry.marker.getLngLat();
            if (Math.abs(current.lng - targetLngLat[0]) < 1e-6 && Math.abs(current.lat - targetLngLat[1]) < 1e-6) {
                return;
            }

            if (entry.animFrame) {
                cancelAnimationFrame(entry.animFrame);
                entry.animFrame = null;
            }

            if (prefersReducedMotion()) {
                entry.marker.setLngLat(targetLngLat);
                return;
            }

            const startLng = current.lng;
            const startLat = current.lat;
            const duration = 900;
            const startTime = performance.now();

            const step = (now) => {
                const elapsed = now - startTime;
                const t = Math.min(1, elapsed / duration);
                const eased = 1 - Math.pow(1 - t, 3);
                const lng = startLng + (targetLngLat[0] - startLng) * eased;
                const lat = startLat + (targetLngLat[1] - startLat) * eased;
                entry.marker.setLngLat([lng, lat]);

                if (t < 1) {
                    entry.animFrame = requestAnimationFrame(step);
                } else {
                    entry.animFrame = null;
                }
            };

            entry.animFrame = requestAnimationFrame(step);
        },

        focusRider(riderId) {
            this.selectedRiderId = riderId;
            const entry = this.riderEntries.get(riderId);
            if (!entry || !this.map) {
                return;
            }
            const lngLat = entry.marker.getLngLat();
            if (prefersReducedMotion()) {
                this.map.jumpTo({ center: lngLat, zoom: 16 });
            } else {
                this.map.flyTo({ center: lngLat, zoom: 16, duration: 600 });
            }
            if (!entry.popup.isOpen()) {
                entry.marker.togglePopup();
            }
        },

        fitAll(animate = true) {
            if (!this.map) {
                return;
            }

            const points = [];
            for (const entry of this.riderEntries.values()) {
                const ll = entry.marker.getLngLat();
                points.push([ll.lng, ll.lat]);
            }
            for (const entry of this.orderMarkers.values()) {
                points.push(entry.lngLat);
            }

            if (points.length === 0) {
                this.map.jumpTo({ center: DHAKA_CENTER, zoom: 12.5 });
                return;
            }

            if (points.length === 1) {
                this.map.flyTo({
                    center: points[0],
                    zoom: 15.5,
                    duration: animate && !prefersReducedMotion() ? 500 : 0,
                });
                return;
            }

            const bounds = new maplibregl.LngLatBounds(points[0], points[0]);
            for (const pt of points) {
                bounds.extend(pt);
            }
            this.map.fitBounds(bounds, {
                padding: 56,
                maxZoom: 15.5,
                duration: animate && !prefersReducedMotion() ? 500 : 0,
            });
        },
    };
}
