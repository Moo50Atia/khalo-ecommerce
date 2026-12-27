import { test, expect } from '@playwright/test';
import { createHmac } from 'node:crypto';

// Opt in only against an isolated local audit site with disposable, enrolled staff.
test.use({ trace: 'off', screenshot: 'off', video: 'off', launchOptions: { executablePath: process.env.E2E_CHROMIUM_EXECUTABLE_PATH || undefined } });
const enabled = process.env.E2E_ADMIN_AUDIT === '1';
const base = process.env.E2E_BASE_URL || '';
const local = /^http:\/\/(127\.0\.0\.1|localhost):\d+$/.test(base);

function totp(secret) {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  const bits = [...secret.toUpperCase().replace(/=+$/, '')]
    .map(c => alphabet.indexOf(c).toString(2).padStart(5, '0')).join('');
  const key = Buffer.from((bits.match(/.{8}/g) || []).map(b => parseInt(b, 2)));
  const counter = Buffer.alloc(8);
  counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
  const hash = createHmac('sha1', key).update(counter).digest();
  return ((hash.readUInt32BE(hash[19] & 15) & 0x7fffffff) % 1000000).toString().padStart(6, '0');
}

async function signIn(page, role) {
  const email = process.env['E2E_AUDIT_' + role + '_EMAIL'];
  const password = process.env['E2E_AUDIT_' + role + '_PASSWORD'];
  const secret = process.env['E2E_AUDIT_' + role + '_TOTP'];
  if (!email || !password || !secret) throw new Error('Disposable staff credentials are required.');
  try {
    await page.goto('/login');
    await page.locator('[name=email]').fill(email);
    await page.locator('[name=password]').fill(password);
    await page.locator('button[type=submit]').click();
    await page.goto('/admin/dashboard');
    if (new URL(page.url()).pathname !== '/admin/mfa/challenge') throw new Error();
    await page.locator('[name=code]').fill(totp(secret));
    await page.locator('button[type=submit]').click();
    await page.goto('/admin/dashboard');
    if (new URL(page.url()).pathname !== '/admin/dashboard') throw new Error();
  } catch {
    throw new Error('Disposable staff sign-in or MFA verification failed.');
  }
}

test.describe('Authenticated administration audit', () => {
  test.skip(!enabled || !local, 'Requires an explicitly enabled isolated loopback audit site.');
  test('verified administrator can read staff screens and is denied owner controls', async ({ page }) => {
    await signIn(page, 'ADMIN');
    for (const path of ['dashboard', 'products', 'products/create', 'orders', 'users', 'users/create',
      'categories', 'categories/create', 'coupons', 'coupons/create', 'blogs', 'blogs/create', 'inventory', 'mfa/setup']) {
      const response = await page.goto('/admin/' + path);
      expect(response.status(), path).toBe(200);
      await expect(page.locator('h1,h2').first()).toBeVisible();
    }
    for (const path of ['owner/staff', 'owner/settings', 'activity-logs']) {
      const response = await page.goto('/admin/' + path);
      expect(response.status(), path).toBe(403);
    }
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/admin/dashboard');
    const nav = page.getByRole('navigation', { name: 'قائمة الإدارة' });
    await nav.locator('summary').click();
    await expect(nav.getByRole('link', { name: 'المنتجات' })).toBeVisible();
    await expect(nav.getByRole('link', { name: 'إدارة المديرين' })).toHaveCount(0);
  });
  test('verified owner can read owner controls', async ({ page }) => {
    await signIn(page, 'OWNER');
    for (const path of ['owner/staff', 'owner/settings', 'activity-logs']) {
      const response = await page.goto('/admin/' + path);
      expect(response.status(), path).toBe(200);
      await expect(page.locator('h1,h2').first()).toBeVisible();
    }
  });
});
