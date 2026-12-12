import L from 'leaflet';

const DHAKA_CENTER = [23.7808, 90.4000];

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

function riderDivIcon(rider) {
    const isFreshAndActive = Boolean(rider.is_on_duty && rider.is_fresh);
    const bg = isFreshAndActive ? '#E65100' : '#64748B';
    const opacity = isFreshAndActive ? '1' : '0.78';
    const pulse = isFreshAndActive
        ? '<span class="rider-pulse-ring" style="position:absolute;inset:-4px;border-radius:9999px;background:#E65100;"></span>'
        : '';
    const initials = escapeHtml((rider.name || 'R').slice(0, 2).toUpperCase());
    const nameLabel = escapeHtml(rider.name);

    return L.divIcon({
        className: 'gd-div-icon',
        iconSize: [110, 52],
        iconAnchor: [55, 22],
        popupAnchor: [0, -20],
        html: `
            <div style="display:flex;flex-direction:column;align-items:center;opacity:${opacity};pointer-events:auto;">
                <div style="position:relative;width:34px;height:34px;border-radius:9999px;background:${bg};border:2.5px solid #FFFFFF;box-shadow:0 4px 10px rgba(15,41,66,0.28);display:flex;align-items:center;justify-content:center;color:#FFFFFF;font-weight:700;font-size:12px;">
                    ${pulse}
                    <span style="position:relative;z-index:1;">${initials}</span>
                </div>
                <span style="margin-top:3px;padding:1px 7px;border-radius:9999px;background:#0F2942;color:#FFFFFF;font-size:11px;font-weight:600;white-space:nowrap;box-shadow:0 2px 6px rgba(0,0,0,0.2);">
                    ${nameLabel}
                </span>
            </div>
        `,
    });
}

function orderDivIcon(order) {
    const fill = ORDER_PIN_COLORS[order.status] || '#0F2942';
    const code = escapeHtml(order.code);

    return L.divIcon({
        className: 'gd-div-icon',
        iconSize: [30, 36],
        iconAnchor: [15, 34],
        popupAnchor: [0, -30],
        html: `
            <div title="${code}" style="display:flex;flex-direction:column;align-items:center;">
                <svg width="28" height="34" viewBox="0 0 28 34" fill="none" xmlns="http://www.w3.org/2000/svg" style="filter:drop-shadow(0 3px 5px rgba(15,41,66,0.28));">
                    <path d="M14 0C6.268 0 0 6.268 0 14C0 23.5 14 34 14 34C14 34 28 23.5 28 14C28 6.268 21.732 0 14 0Z" fill="${fill}"/>
                    <circle cx="14" cy="13.5" r="5.5" fill="#FFFFFF"/>
                </svg>
            </div>
        `,
    });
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
        map: null,
        tileLayer: null,
        tileErrors: 0,
        usingFallbackTiles: false,
        resizeObserver: null,
        riderEntries: new Map(),
        orderMarkers: new Map(),
        routeLines: new Map(),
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

            this.map = L.map(container, {
                center: DHAKA_CENTER,
                zoom: 12,
                zoomControl: true,
            });

            // Esri World Street Map: crisp, free, zero-API-key street map (never returns OSM's 403 Access Blocked tile)
            const esriStreets = L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
                {
                    maxZoom: 19,
                    attribution: 'Tiles &copy; Esri &mdash; OpenStreetMap contributors',
                }
            );

            const osmHot = L.tileLayer(
                'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
                {
                    maxZoom: 19,
                    subdomains: 'abc',
                    attribution: '&copy; OpenStreetMap contributors, Humanitarian OSM Team',
                }
            );

            const esriSatellite = L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                {
                    maxZoom: 19,
                    attribution: 'Tiles &copy; Esri World Imagery',
                }
            );

            // Automatic fallback to OpenStreetMap France HOT style if Esri fails to load tiles
            esriStreets.on('tileerror', () => {
                this.tileErrors += 1;
                if (this.tileErrors >= 3 && !this.usingFallbackTiles && this.map) {
                    this.usingFallbackTiles = true;
                    this.map.removeLayer(esriStreets);
                    this.tileLayer = osmHot.addTo(this.map);
                }
            });

            this.tileLayer = esriStreets.addTo(this.map);

            L.control
                .layers(
                    {
                        'Street Map': esriStreets,
                        'OSM Dhaka': osmHot,
                        Satellite: esriSatellite,
                    },
                    null,
                    { position: 'topright', collapsed: true }
                )
                .addTo(this.map);

            // Ensure Leaflet recalculates size once flex/grid layout settles or resizes
            if (typeof ResizeObserver !== 'undefined') {
                this.resizeObserver = new ResizeObserver(() => {
                    this.map?.invalidateSize();
                });
                this.resizeObserver.observe(container);
            }
            setTimeout(() => this.map?.invalidateSize(), 150);
            setTimeout(() => this.map?.invalidateSize(), 600);

            this.fetchData();
            this.pollTimer = setInterval(() => this.fetchData(), pollIntervalMs);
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
            }
            for (const line of this.routeLines.values()) {
                line.remove();
            }
            this.routeLines.clear();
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
                const nextLatLng = [Number(rider.lat), Number(rider.lng)];
                const existing = this.riderEntries.get(rider.id);

                const iconKey = `${rider.is_on_duty ? 1 : 0}-${rider.is_fresh ? 1 : 0}-${rider.name}`;

                if (!existing) {
                    const marker = L.marker(nextLatLng, {
                        icon: riderDivIcon(rider),
                        zIndexOffset: rider.is_on_duty && rider.is_fresh ? 500 : 100,
                    })
                        .addTo(this.map)
                        .bindPopup(riderPopupHtml(rider));

                    this.riderEntries.set(rider.id, {
                        marker,
                        iconKey,
                        animFrame: null,
                    });
                } else {
                    // Only replace icon when status/name changes so pulse ring animation never flickers
                    if (existing.iconKey !== iconKey) {
                        existing.marker.setIcon(riderDivIcon(rider));
                        existing.iconKey = iconKey;
                    }
                    existing.marker.setZIndexOffset(rider.is_on_duty && rider.is_fresh ? 500 : 100);
                    existing.marker.setPopupContent(riderPopupHtml(rider));
                    this.animateMarker(existing, nextLatLng);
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
                const latLng = [Number(order.lat), Number(order.lng)];
                const existing = this.orderMarkers.get(order.code);

                if (!existing) {
                    const marker = L.marker(latLng, {
                        icon: orderDivIcon(order),
                        zIndexOffset: 50,
                    })
                        .addTo(this.map)
                        .bindPopup(orderPopupHtml(order));
                    this.orderMarkers.set(order.code, marker);
                } else {
                    existing.setLatLng(latLng);
                    existing.setIcon(orderDivIcon(order));
                    existing.setPopupContent(orderPopupHtml(order));
                }
            }

            for (const [code, marker] of this.orderMarkers.entries()) {
                if (!seenOrderCodes.has(code)) {
                    marker.remove();
                    this.orderMarkers.delete(code);
                }
            }

            // Draw dashed route lines connecting each active rider to their assigned order pin
            const seenRoutes = new Set();
            for (const rider of this.riders) {
                const orderCode = rider.current_order?.code;
                if (!orderCode || rider.lat === null || rider.lng === null) {
                    continue;
                }
                const orderMarker = this.orderMarkers.get(orderCode);
                if (!orderMarker) {
                    continue;
                }
                seenRoutes.add(rider.id);
                const points = [[Number(rider.lat), Number(rider.lng)], orderMarker.getLatLng()];
                const existingLine = this.routeLines.get(rider.id);
                if (!existingLine) {
                    const line = L.polyline(points, {
                        color: rider.is_on_duty && rider.is_fresh ? '#E65100' : '#94A3B8',
                        weight: 3,
                        opacity: 0.72,
                        dashArray: '6, 8',
                    }).addTo(this.map);
                    this.routeLines.set(rider.id, line);
                } else {
                    existingLine.setLatLngs(points);
                    existingLine.setStyle({
                        color: rider.is_on_duty && rider.is_fresh ? '#E65100' : '#94A3B8',
                    });
                }
            }

            for (const [riderId, line] of this.routeLines.entries()) {
                if (!seenRoutes.has(riderId)) {
                    line.remove();
                    this.routeLines.delete(riderId);
                }
            }
        },

        animateMarker(entry, target) {
            const current = entry.marker.getLatLng();
            if (Math.abs(current.lat - target[0]) < 1e-6 && Math.abs(current.lng - target[1]) < 1e-6) {
                return;
            }

            if (entry.animFrame) {
                cancelAnimationFrame(entry.animFrame);
                entry.animFrame = null;
            }

            if (prefersReducedMotion()) {
                entry.marker.setLatLng(target);
                return;
            }

            const startLat = current.lat;
            const startLng = current.lng;
            const duration = 900;
            const startTime = performance.now();

            const step = (now) => {
                const elapsed = now - startTime;
                const t = Math.min(1, elapsed / duration);
                const eased = 1 - Math.pow(1 - t, 3);
                const lat = startLat + (target[0] - startLat) * eased;
                const lng = startLng + (target[1] - startLng) * eased;
                entry.marker.setLatLng([lat, lng]);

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
            const latLng = entry.marker.getLatLng();
            if (prefersReducedMotion()) {
                this.map.setView(latLng, 15);
            } else {
                this.map.flyTo(latLng, 15, { duration: 0.6 });
            }
            entry.marker.openPopup();
        },

        fitAll(animate = true) {
            if (!this.map) {
                return;
            }

            const points = [];
            for (const entry of this.riderEntries.values()) {
                points.push(entry.marker.getLatLng());
            }
            for (const marker of this.orderMarkers.values()) {
                points.push(marker.getLatLng());
            }

            if (points.length === 0) {
                this.map.setView(DHAKA_CENTER, 12);
                return;
            }

            const bounds = L.latLngBounds(points);
            this.map.fitBounds(bounds, {
                padding: [40, 40],
                maxZoom: 14,
                animate: animate && !prefersReducedMotion(),
            });
        },
    };
}
