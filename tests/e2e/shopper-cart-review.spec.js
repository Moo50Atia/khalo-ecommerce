import { test, expect } from '@playwright/test';
import { randomBytes } from 'node:crypto';

const localAudit = process.env.E2E_AUDIT_LOCAL === '1'
  && process.env.E2E_BASE_URL === 'http://127.0.0.1:8877';
test.skip(!localAudit, 'Requires the isolated local audit stack.');
test.use({ trace: 'off', screenshot: 'off', video: 'off' });

function money(text) {
  const match = text.match(/[\d,]+\.\d{2}/);
  expect(match).toBeTruthy();
  return Math.round(Number(match[0].replaceAll(',', '')) * 100);
}

for (const viewport of [{ width: 390, height: 844 }, { width: 1440, height: 900 }]) {
  test(`signed-in cart updates and continues with coupon totals at ${viewport.width}px`, async ({ page }) => {
    test.setTimeout(90_000);
    await page.setViewportSize(viewport);
    await page.goto('/register');
    const suffix = randomBytes(8).toString('hex');
    const password = randomBytes(18).toString('hex');
    await page.locator('[name=name]').fill('Synthetic Cart Review');
    await page.locator('[name=email]').fill(`cart-review-${suffix}@khalo.test`);
    await page.locator('[name=password]').fill(password);
    await page.locator('[name=password_confirmation]').fill(password);
    await page.locator('button[type=submit]').click();

    await page.goto('/products');
    const urls = await page.locator('a[href*="/products/"]').evaluateAll(links => [...new Set(links.map(link => link.href))]);
    let selected = null;
    for (const url of urls) {
      await page.goto(url);
      const options = page.locator('select[name=variant_id] option:not([disabled])');
      for (const option of await options.all()) {
        const stock = Number((await option.textContent()).match(/متبقي\s+(\d+)/)?.[1] ?? 0);
        if (stock >= 3) {
          selected = await option.getAttribute('value');
          break;
        }
      }
      if (selected) break;
    }
    expect(selected, 'A synthetic audit product needs stock of at least three').toBeTruthy();
    await page.locator('select[name=variant_id]').selectOption(selected);
    await page.getByRole('button', { name: 'أضف إلى السلة' }).click();
    await expect(page).toHaveURL(/\/user\/cart$/);
    const quantity = page.locator('#update-cart-form input[type=number]');
    await quantity.fill('2');
    await page.getByRole('button', { name: 'تحديث الكميات' }).click();
    await expect(quantity).toHaveValue('2');

    await page.locator('[name=coupon_code]').fill('LOCAL10');
    await page.getByRole('button', { name: 'تطبيق الكود' }).click();
    const summary = page.getByTestId('cart-summary');
    await expect(summary).toContainText('خصم الكوبون');
    const amounts = summary.locator('dd bdi');
    await expect(amounts).toHaveCount(3);
    const subtotal = money(await amounts.nth(0).innerText());
    const discount = money(await amounts.nth(1).innerText());
    const total = money(await amounts.nth(2).innerText());
    expect(discount).toBe(Math.floor(subtotal / 10));
    expect(total).toBe(subtotal - discount);

    await quantity.fill('3');
    await page.getByRole('button', { name: 'المتابعة لإتمام الطلب' }).click();
    await expect(page).toHaveURL(/\/user\/checkout\/\d+$/);
    await expect(page.getByRole('heading', { name: 'إتمام الطلب' })).toBeVisible();
    await expect(page.getByTestId('checkout-submit-total').locator('bdi')).toHaveText(
      await page.locator('aside[aria-labelledby="order-summary-heading"] p').last().locator('bdi').innerText()
    );
    const checkoutSummary = page.locator('aside[aria-labelledby="order-summary-heading"]');
    await expect(checkoutSummary).toContainText('LOCAL10');
    const checkoutTotal = money(await page.getByTestId('checkout-submit-total').locator('bdi').innerText());
    const nextSubtotal = Math.round(subtotal * 1.5);
    expect(checkoutTotal).toBe(nextSubtotal - Math.floor(nextSubtotal / 10));
  });
}
