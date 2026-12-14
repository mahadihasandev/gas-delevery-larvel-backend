import { test, expect } from '@playwright/test';

test.describe('GasDelivery Backend REST API (Playwright E2E)', () => {
    test('health endpoint returns ok with security headers', async ({ request }) => {
        const res = await request.get('/api/health');
        expect(res.status()).toBe(200);
        expect(res.headers()['x-content-type-options']).toBe('nosniff');
        expect(res.headers()['x-frame-options']).toBe('DENY');

        const body = await res.json();
        expect(body.success).toBe(true);
        expect(body.data.status).toBe('ok');
    });

    test('public catalog returns all 7 requested LPG brands, refills, packages, and stoves/pipes', async ({ request }) => {
        const res = await request.get('/api/v1/catalog');
        expect(res.status()).toBe(200);

        const { data } = await res.json();
        const brandNames = data.brands.map((b) => b.name);

        for (const expected of [
            'Bashundhara LP Gas',
            'Omera LPG',
            'LAUGFS Gas',
            'Totalgaz',
            'Jamuna Gas',
            'Fresh LPG (Meghna Group of Industries)',
            'BM LP Gas',
        ]) {
            expect(brandNames).toContain(expected);
        }

        const types = new Set(data.products.map((p) => p.type));
        expect(data.products.length).toBeGreaterThanOrEqual(20);
        expect(types.has('refill')).toBe(true);
        expect(types.has('package')).toBe(true);
        expect(types.has('accessory')).toBe(true);

        // Verify backend-managed Home Banners are served and image URL is reachable
        expect(Array.isArray(data.banners)).toBe(true);
        expect(data.banners.length).toBeGreaterThanOrEqual(3);
        const firstBannerImg = await request.get(data.banners[0].image_url);
        expect(firstBannerImg.status()).toBe(200);

        // Verify backend-managed App Categories & Refill Accordion
        expect(Array.isArray(data.categories)).toBe(true);
        const refillAcc = data.categories.find((c) => c.is_accordion === true);
        expect(refillAcc).toBeTruthy();
        expect(refillAcc.children.length).toBeGreaterThanOrEqual(7);
        const catImg = await request.get(refillAcc.image_url);
        expect(catImg.status()).toBe(200);
    });

    test('unified email+password login auto-detects delivery man vs customer', async ({ request }) => {
        // 1. Employee / Delivery man login
        const riderRes = await request.post('/api/v1/auth/login', {
            data: {
                email: 'rahim@gasdelivery.test',
                password: 'Rider@123',
                device_name: 'Playwright-Test',
            },
        });
        expect(riderRes.status()).toBe(200);
        const riderBody = await riderRes.json();
        expect(riderBody.data.role).toBe('rider');
        expect(riderBody.data.rider.name).toBe('Rahim');

        // 2. Customer login
        const customerRes = await request.post('/api/v1/auth/login', {
            data: {
                email: 'customer@gasdelivery.test',
                password: 'Customer@123',
                device_name: 'Playwright-Test',
            },
        });
        expect(customerRes.status()).toBe(200);
        const customerBody = await customerRes.json();
        expect(customerBody.data.role).toBe('customer');
        expect(customerBody.data.customer.email_verified).toBe(true);

        // 3. Customer can list their orders & live tracking
        const ordersRes = await request.get('/api/v1/customer/orders', {
            headers: { Authorization: `Bearer ${customerBody.data.token}` },
        });
        expect(ordersRes.status()).toBe(200);
        const ordersBody = await ordersRes.json();
        expect(ordersBody.data.length).toBeGreaterThan(0);

        const activeOrder = ordersBody.data.find((o) => o.status === 'out_for_delivery');
        expect(activeOrder).toBeTruthy();

        const trackRes = await request.get(`/api/v1/customer/orders/${activeOrder.code}/tracking`, {
            headers: { Authorization: `Bearer ${customerBody.data.token}` },
        });
        expect(trackRes.status()).toBe(200);
        const trackBody = await trackRes.json();
        expect(trackBody.data.tracking_active).toBe(true);
        expect(trackBody.data.rider.lat).toBeTruthy();
        expect(trackBody.data.rider.lng).toBeTruthy();
        expect(Array.isArray(trackBody.data.trail)).toBe(true);
        expect(trackBody.data.trail.length).toBeGreaterThanOrEqual(2);
    });
});
