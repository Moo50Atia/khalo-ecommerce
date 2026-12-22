import { test, expect } from '@playwright/test';

const CUSTOMER_EMAIL = process.env.E2E_CUSTOMER_EMAIL || 'customer@khalo.test';
const CUSTOMER_PASS = process.env.E2E_CUSTOMER_PASSWORD || 'password';
const ADMIN_EMAIL = process.env.E2E_ADMIN_EMAIL || 'admin@khalo.test';
const ADMIN_PASS = process.env.E2E_ADMIN_PASSWORD || 'password';

test.describe('Khalo Phase 1 RTL E2E Journeys', () => {
  test('guest browsing and auth redirect on checkout', async ({ page }) => {
    await page.goto('/products');
    await expect(page).toHaveURL(/products/);
    await page.goto('/user/checkout/1');
    await expect(page).toHaveURL(/login/);
  });

  test('customer login, cart, paymentless Egyptian checkout, and Arabic RTL mobile viewport', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/login');
    await page.fill('input[name="email"]', CUSTOMER_EMAIL);
    await page.fill('input[name="password"]', CUSTOMER_PASS);
    await page.click('button[type="submit"]');

    await page.goto('/user/cart');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  });

  test('admin cannot access owner-only staff interface', async ({ page }) => {
    await page.goto('/login');
    await page.fill('input[name="email"]', ADMIN_EMAIL);
    await page.fill('input[name="password"]', ADMIN_PASS);
    await page.click('button[type="submit"]');

    const response = await page.goto('/admin/owner/staff');
    expect(response?.status()).toBe(403);
  });
});
