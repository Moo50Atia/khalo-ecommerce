import { test, expect } from '@playwright/test';
import { randomBytes } from 'node:crypto';

const localAudit = process.env.E2E_AUDIT_LOCAL === '1'
  && process.env.E2E_BASE_URL === 'http://127.0.0.1:8877';
test.use({ trace: 'off', screenshot: 'off', video: 'off' });
test.skip(!localAudit, 'Requires the isolated local audit stack with LOCAL10.');

test('checkout applies and removes a coupon while preserving delivery details', async ({ page }) => {
  test.setTimeout(90_000);
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/products');
  const urls = await page.locator('a[href*="/products/"]').evaluateAll(links => [...new Set(links.map(link => link.href))]);
  let found = false;
  for (const url of urls) {
    await page.goto(url);
    if (await page.locator('select[name=variant_id] option:not([disabled])').count()) {
      found = true;
      break;
    }
  }
  expect(found).toBeTruthy();
  await page.getByRole('button', { name: 'أضف إلى السلة' }).click();
  await page.getByRole('link', { name: 'المتابعة لإتمام الطلب' }).click();
  await expect(page).toHaveURL(/\/login$/);
  await page.goto('/register');
  await page.locator('[name=name]').fill('Synthetic Coupon Buyer');
  await page.locator('[name=email]').fill(`coupon-${randomBytes(8).toString('hex')}@khalo.test`);
  const password = randomBytes(18).toString('hex');
  await page.locator('[name=password]').fill(password);
  await page.locator('[name=password_confirmation]').fill(password);
  await page.locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/user\/checkout\/\d+$/);

  const total = page.getByTestId('checkout-submit-total').locator('bdi');
  const original = await total.textContent();
  await page.locator('[name=city]').fill('مدينة نصر');
  await page.locator('[name=street]').fill('شارع الاختبار');
  await page.locator('[name=requested_coupon_code]').fill('LOCAL10');
  await page.getByRole('button', { name: 'تطبيق الكود' }).click();
  await expect(page.locator('[name=city]')).toHaveValue('مدينة نصر');
  await expect(page.locator('[name=street]')).toHaveValue('شارع الاختبار');
  await expect(page.getByRole('button', { name: 'إزالة الكود' })).toBeVisible();
  await expect(total).not.toHaveText(original);
  await expect(page.getByText('المجموع قبل الخصم')).toBeVisible();

  await page.locator('[name=requested_coupon_code]').fill('INVALID-CODE');
  await page.getByRole('button', { name: 'تطبيق الكود' }).click();
  await expect(page.locator('[name=city]')).toHaveValue('مدينة نصر');
  await expect(page.locator('#checkout-coupon-error')).toBeVisible();
  await page.getByRole('button', { name: 'إزالة الكود' }).click();
  await expect(page.locator('[name=street]')).toHaveValue('شارع الاختبار');
  await expect(total).toHaveText(original);
  await expect(page.getByRole('button', { name: 'إزالة الكود' })).toHaveCount(0);
});
