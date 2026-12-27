import { test, expect } from '@playwright/test';

const localAudit = process.env.E2E_AUDIT_LOCAL === '1'
  && process.env.E2E_BASE_URL === 'http://127.0.0.1:8877';
test.skip(!localAudit, 'Requires the isolated local audit stack.');

test('public and auth pages stay Arabic, responsive, and hide framework errors', async ({ page }) => {
  const failedImages = [];
  page.on('requestfailed', request => {
    if (request.resourceType() === 'image') failedImages.push(request.url());
  });
  page.setDefaultTimeout(10_000);

  await page.setViewportSize({ width: 1440, height: 900 });
  for (const path of ['/', '/products', '/blogs', '/about', '/faq', '/contact', '/login', '/register', '/forgot-password']) {
    const response = await page.goto(path);
    expect(response?.status(), path).toBe(200);
    await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('body')).not.toContainText(/(Whoops|Stack trace|SQLSTATE|Laravel|checkout\.[a-z_.]+)/i);
    if (path === '/' && process.env.E2E_UX_SCREENSHOT_DIR) {
      await page.screenshot({ path: `${process.env.E2E_UX_SCREENSHOT_DIR}/storefront-desktop.png`, fullPage: true });
    }
  }

  const missing = await page.goto('/audit-no-such-page');
  expect(missing?.status()).toBe(404);
  await expect(page.getByRole('heading', { name: 'لم نعثر على هذه الصفحة' })).toBeVisible();
  await expect(page.locator('body')).not.toContainText(/(Whoops|Stack trace|SQLSTATE|Laravel|Exception)/i);

  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/');
  if (process.env.E2E_UX_SCREENSHOT_DIR) {
    await page.screenshot({ path: `${process.env.E2E_UX_SCREENSHOT_DIR}/storefront-mobile.png`, fullPage: true });
  }
  const dimensions = await page.evaluate(() => ({ document: document.documentElement.scrollWidth, viewport: window.innerWidth }));
  expect(dimensions.document).toBeLessThanOrEqual(dimensions.viewport);
  await page.locator('.site-menu summary').click();
  await expect(page.locator('.site-menu-panel')).toBeVisible();
  await expect(page.locator('.site-menu-panel').getByRole('link', { name: 'المنتجات' })).toHaveAttribute('href', /\/products$/);
  expect(failedImages).toEqual([]);
});

test('cancelled submissions and restored pages leave controls usable', async ({ page }) => {
  await page.goto('/');
  const result = await page.evaluate(async () => {
    const form = document.createElement('form');
    const button = document.createElement('button');
    button.type = 'submit';
    button.name = 'action';
    button.value = 'save';
    button.textContent = 'حفظ';
    form.append(button);
    document.body.append(form);
    form.addEventListener('submit', event => event.preventDefault(), { once: true });
    form.dispatchEvent(new SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: button }));
    await new Promise(resolve => setTimeout(resolve, 20));
    const cancelledUsable = !button.disabled && !form.hasAttribute('aria-busy');
    form.dispatchEvent(new SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: button }));
    await new Promise(resolve => setTimeout(resolve, 20));
    const loading = button.disabled && form.getAttribute('aria-busy') === 'true';
    window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }));
    const restored = !button.disabled && button.textContent === 'حفظ' && !form.hasAttribute('aria-busy');
    form.remove();
    return { cancelledUsable, loading, restored };
  });
  expect(result).toEqual({ cancelledUsable: true, loading: true, restored: true });
});
