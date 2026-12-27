import { test, expect } from '@playwright/test';

test.use({ trace: 'off', screenshot: 'off', video: 'off' });

const CUSTOMER_EMAIL = process.env.E2E_CUSTOMER_EMAIL || 'customer@khalo.test';
const CUSTOMER_PASS = process.env.E2E_CUSTOMER_PASSWORD || 'password';
const ADMIN_EMAIL = process.env.E2E_ADMIN_EMAIL || 'admin@khalo.test';
const ADMIN_PASS = process.env.E2E_ADMIN_PASSWORD || 'password';

test.describe('Khalo Phase 1 RTL E2E Journeys', () => {
  test('guest browsing and auth redirect on checkout', async ({ page }) => {
    await page.goto('/products');
    await expect(page).toHaveURL(/products/);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await page.goto('/products/1');
    await expect(page.locator('h1')).toContainText('تي شيرت قطني');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await page.goto('/user/checkout/1');
    await expect(page).toHaveURL(/login/);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  });

  test('customer login, cart rendering, and Arabic RTL mobile viewport', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/login');
    await page.fill('input[name="email"]', CUSTOMER_EMAIL);
    await page.fill('input[name="password"]', CUSTOMER_PASS);
    await page.click('button[type="submit"]');

    await page.goto('/user/cart');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  });

  test('admin must complete MFA before accessing staff administration', async ({ page }) => {
    await page.goto('/login');
    await page.fill('input[name="email"]', ADMIN_EMAIL);
    await page.fill('input[name="password"]', ADMIN_PASS);
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/admin\/mfa\/(setup|challenge)$/);

    const response = await page.goto('/admin/owner/staff');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/mfa\/(setup|challenge)$/);
  });

  test('customer cart persists across logout and a paymentless order can be canceled', async ({ page }) => {
    const legacyLocal = process.env.E2E_BASE_URL === 'http://127.0.0.1:8787';
    const auditLocal = process.env.E2E_AUDIT_LOCAL === '1' && process.env.E2E_BASE_URL === 'http://127.0.0.1:8877'
      && Boolean(process.env.E2E_SECOND_EMAIL);
    const localFixture = (legacyLocal || auditLocal) && Boolean(process.env.E2E_SECOND_PASSWORD);
    test.skip(!localFixture, 'Requires a designated local customer fixture and the local QA site.');

    const secondEmail = process.env.E2E_SECOND_EMAIL || 'second@khalo.test';
    await page.goto('/login');
    await page.fill('input[name="email"]', secondEmail);
    await page.fill('input[name="password"]', process.env.E2E_SECOND_PASSWORD);
    await page.locator('button[type="submit"]').click();
    await page.waitForURL('**/');

    await page.goto('/products/2');
    await expect(page.locator('h1')).toContainText('قميص كتان');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('option[value="4"]')).toBeDisabled();
    await expect(page.locator('option[value="5"]')).toBeEnabled();
    await expect(page.locator('select[name="variant_id"]')).toHaveValue('5');
    await page.selectOption('select[name="variant_id"]', '5');
    await page.getByRole('button', { name: 'أضف إلى السلة' }).click();
    await page.waitForURL('**/user/cart');
    await expect(page.locator('body')).toContainText('قميص كتان');
    const quantity = page.locator('input[type="number"]').first();
    await quantity.fill('2');
    await Promise.all([
      page.waitForURL('**/user/checkout/*'),
      page.locator('form').filter({ has: quantity }).getByRole('button', { name: 'المتابعة لإتمام الطلب' }).click(),
    ]);
    const checkoutUrl = page.url();

    await page.goto('/products/2');
    await page.locator('.site-menu summary:visible').count().then(async count => {
      if (count) await page.locator('.site-menu summary:visible').click();
    });
    await page.getByRole('button', { name: 'تسجيل الخروج' }).click();
    await page.waitForURL('**/');
    await page.goto(checkoutUrl);
    await page.waitForURL('**/login');
    await page.fill('input[name="email"]', secondEmail);
    await page.fill('input[name="password"]', process.env.E2E_SECOND_PASSWORD);
    await page.locator('button[type="submit"]').click();
    await page.waitForURL(checkoutUrl);
    await expect(page.locator('body')).toContainText('إتمام الطلب');
    await expect(page.locator('input[name="governorate"]')).toBeVisible();
    await page.goto('/user/cart');
    await expect(page.locator('body')).toContainText('قميص كتان');
    await expect(page.locator('input[type="number"]').first()).toHaveValue('2');

    const cartForm = page.locator('form').filter({ has: page.locator('input[type="number"]') }).first();
    await Promise.all([
      page.waitForURL('**/user/checkout/*'),
      cartForm.getByRole('button', { name: 'المتابعة لإتمام الطلب' }).click(),
    ]);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('select[name="payment_method"]')).toHaveCount(0);
    await expect(page.locator('body')).toContainText('لا يُطلب الدفع الإلكتروني في هذه المرحلة');

    for (const [name, value] of Object.entries({
      name: 'Khalo Second',
      email: secondEmail,
      phone: '01012345678',
      governorate: 'القاهرة',
      city: 'مدينة نصر',
      street: 'شارع عباس العقاد',
      building_number: '15',
      floor: '3',
      apartment: '7',
      requested_coupon_code: 'LOCAL10',
    })) {
      await page.fill(`[name="${name}"]`, value);
    }

    await page.getByRole('button', { name: 'تطبيق الكود' }).click();
    await expect(page.getByText('تم تطبيق كود الخصم وتحديث الإجمالي.')).toBeVisible();

    await page.fill('input[name="phone"]', '12345');
    await page.getByRole('button', { name: 'إرسال الطلب للمراجعة' }).click();
    await expect(page.locator('body')).toContainText('يرجى إدخال رقم هاتف محمول مصري صحيح');
    await page.fill('input[name="phone"]', '01012345678');

    const [checkoutRequest] = await Promise.all([
      page.waitForRequest(request => request.method() === 'POST' && /\/user\/checkout\/\d+$/.test(new URL(request.url()).pathname)),
      page.waitForURL('**/user/order-details/*'),
      page.getByRole('button', { name: 'إرسال الطلب للمراجعة' }).click(),
    ]);
    const orderUrl = page.url();
    const retry = await page.request.post(checkoutRequest.url(), {
      data: checkoutRequest.postData(),
      headers: { 'content-type': 'application/x-www-form-urlencoded' },
    });
    expect(retry.status()).toBe(200);
    expect(retry.url()).toBe(orderUrl);
    await expect(page.locator('body')).toContainText('في انتظار الموافقة');
    await expect(page.locator('body')).toContainText('1,350.00');
    await page.getByRole('button', { name: 'إلغاء الطلب' }).click();
    await expect(page.locator('body')).toContainText('تم الإلغاء');
  });
});
