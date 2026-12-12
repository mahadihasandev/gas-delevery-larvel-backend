import { test, expect } from '@playwright/test';

test.describe('GasDelivery Blade Admin Dashboard (Playwright Browser E2E)', () => {
    test('unauthenticated visitor is redirected to admin login', async ({ page }) => {
        await page.goto('/admin', { waitUntil: 'domcontentloaded' });
        await expect(page).toHaveURL(/\/admin\/login$/);
        await expect(page.getByRole('button', { name: /sign in/i })).toBeVisible();
    });

    test('admin signs in and navigates dashboard, orders, live map, daily prices, riders & payments', async ({ page }) => {
        // Sign in
        await page.goto('/admin/login', { waitUntil: 'domcontentloaded' });
        await page.fill('input[name="email"]', 'admin@gasdelivery.test');
        await page.fill('input[name="password"]', 'Admin@12345');
        await page.click('button[type="submit"]');

        await expect(page).toHaveURL(/\/admin$/);
        await expect(page.locator('body')).toContainText(/Orders|Revenue|Riders/i);

        // Orders page
        await page.goto('/admin/orders', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText('GD-');

        // Live tracking map page + Leaflet rendered
        await page.goto('/admin/tracking', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('.leaflet-container')).toBeVisible({ timeout: 10_000 });
        await expect(page.locator('body')).toContainText('Rahim');

        // Today's prices page showing all 7 brands
        await page.goto('/admin/prices', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText('Bashundhara LP Gas');
        await expect(page.locator('body')).toContainText('LAUGFS Gas');
        await expect(page.locator('body')).toContainText('Fresh LPG');

        // Riders & Cash settlement page
        await page.goto('/admin/riders', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText('Rahim');
        await expect(page.locator('body')).toContainText('Karim');

        // Payments (bKash verification queue)
        await page.goto('/admin/payments', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText(/bKash|Payments/i);

        // Home Banners manager (upload/update sliding banner images)
        await page.goto('/admin/banners', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText('Home Banners');
        await expect(page.locator('body')).toContainText('Refill Cylinders Delivered Fast');

        // App Categories & Refill Accordion manager
        await page.goto('/admin/categories', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText('All Refill Cylinders');
        await expect(page.locator('body')).toContainText('Accordion');

        // Gas Brands manager (create, rename, activate/deactivate, delete)
        await page.goto('/admin/brands', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText('Add Brand');
        await expect(page.locator('body')).toContainText('Bashundhara LP Gas');

        // Employees & Permission Manager (Admin only)
        await page.goto('/admin/employees', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText('Employees & Account Permissions');
        await expect(page.locator('body')).toContainText('Kamrul Hasan');
        await expect(page.locator('body')).toContainText('Delivery Boys');

        // Open Manager's Edit & Permission Manager page
        await page.locator('tr', { hasText: 'manager@gasdelivery.test' }).getByRole('link', { name: /Edit & Permissions/i }).click();
        await expect(page.locator('body')).toContainText('Permission Manager');
        await expect(page.locator('body')).toContainText('Assign Delivery Boys');
        await expect(page.locator('body')).toContainText('Admin Exclusive');
    });

    test('manager can sign in to view orders and assign deliveries, but is blocked from employee management', async ({ page }) => {
        await page.goto('/admin/login', { waitUntil: 'domcontentloaded' });
        await page.fill('input[name="email"]', 'manager@gasdelivery.test');
        await page.fill('input[name="password"]', 'Manager@123');
        await page.click('button[type="submit"]');

        await expect(page).toHaveURL(/\/admin$/);
        await expect(page.locator('aside')).toContainText('Manager');
        await expect(page.locator('aside')).not.toContainText('Employees & Roles');

        // Manager can browse Orders
        await page.goto('/admin/orders', { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body')).toContainText('GD-');

        // Manager is strictly blocked (403) from /admin/employees
        const response = await page.goto('/admin/employees', { waitUntil: 'domcontentloaded' });
        expect(response?.status()).toBe(403);
    });
});
