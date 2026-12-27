import { test, expect } from '@playwright/test';
import { randomBytes } from 'node:crypto';

const localAudit = process.env.E2E_AUDIT_LOCAL === '1'
  && process.env.E2E_BASE_URL === 'http://127.0.0.1:8877';
test.skip(!localAudit, 'Requires the isolated local audit stack.');

test('guest cart updates and removes lines, then registration merges and opens checkout', async ({ page }) => {
  test.setTimeout(90_000);
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/products');
  const productUrls = await page.locator('a[href*="/products/"]').evaluateAll(links => [...new Set(links.map(link => link.href))]);
  let productUrl;
  let variantId;
  let stock = 0;
  for (const url of productUrls) {
    await page.goto(url);
    const available = page.locator('select[name=variant_id] option:not([disabled])');
    for (const option of await available.all()) {
      const match = (await option.textContent()).match(/متبقي\s+(\d+)/);
      const count = Number(match?.[1] ?? 0);
      if (count >= 2) {
        productUrl = url;
        variantId = await option.getAttribute('value');
        stock = count;
        break;
      }
    }
    if (variantId) break;
  }
  expect(variantId).toBeTruthy();
  const productSelect = page.locator('select[name=variant_id]');
  await productSelect.selectOption(variantId);
  await expect(page.locator('#selected-variant-price')).toHaveText(await productSelect.locator(`option[value="${variantId}"]`).getAttribute('data-price'));
  const otherVariant = await productSelect.locator(`option:not([disabled]):not([value="${variantId}"])`).first().getAttribute('value').catch(() => null);
  if (otherVariant) {
    await productSelect.selectOption(otherVariant);
    await expect(page.locator('#selected-variant-price')).toHaveText(await productSelect.locator(`option[value="${otherVariant}"]`).getAttribute('data-price'));
    await productSelect.selectOption(variantId);
  }
  await page.getByRole('button', { name: 'أضف إلى السلة' }).click();
  await expect(page).toHaveURL(/\/cart$/);
  await expect(page.getByRole('heading', { name: 'سلة التسوق' })).toBeVisible();

  const line = page.locator('article').filter({ has: page.locator(`form[action$="/items/${variantId}"]`) }).first();
  const quantityForm = line.locator(`form[action$="/items/${variantId}"]`).filter({ has: page.locator('input[name=quantity]') });
  if (stock >= 2) {
    await quantityForm.locator('[name=quantity]').fill('2');
    await quantityForm.getByRole('button', { name: 'تحديث' }).click();
    await expect(quantityForm.locator('[name=quantity]')).toHaveValue('2');
  }

  await line.locator(`form[action$="/items/${variantId}"] button`).last().click();
  await expect(page.getByText('سلتك فارغة حالياً.')).toBeVisible();

  await page.goto(productUrl);
  await page.locator('select[name=variant_id]').selectOption(variantId);
  await page.getByRole('button', { name: 'أضف إلى السلة' }).click();
  await page.getByRole('link', { name: 'المتابعة لإتمام الطلب' }).click();
  await expect(page).toHaveURL(/\/login$/);

  const email = `guest-cart-${randomBytes(8).toString('hex')}@khalo.test`;
  const password = randomBytes(18).toString('hex');
  await page.goto('/register');
  await page.locator('[name=name]').fill('Synthetic Guest Cart Buyer');
  await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill(password);
  await page.locator('[name=password_confirmation]').fill(password);
  await page.locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/user\/checkout\/\d+$/);
  await expect(page.locator('form[action*="/user/checkout/"]')).toBeVisible();
  await expect(page.getByRole('heading', { name: 'إتمام الطلب' })).toBeVisible();
  await expect(page.locator('body')).not.toContainText(/checkout\.[a-z_.]+/i);
  const submitTotal = page.getByTestId('checkout-submit-total');
  await expect(submitTotal).toBeVisible();
  await expect(submitTotal).toContainText('الإجمالي');
  await expect(submitTotal.locator('bdi')).toHaveText(/\d[\d,.]*\s*ج\.م/);
  await submitTotal.scrollIntoViewIfNeeded();
  await expect(submitTotal).toBeInViewport();
  if (process.env.E2E_UX_SCREENSHOT_DIR) {
    await page.screenshot({ path: `${process.env.E2E_UX_SCREENSHOT_DIR}/checkout-mobile.png`, fullPage: true });
  }

  await page.locator('.site-menu summary').click();
  await page.locator('form[action$="/logout"] button:visible').click();
  await page.goto(productUrl);
  await page.locator('select[name=variant_id]').selectOption(variantId);
  await page.getByRole('button', { name: 'أضف إلى السلة' }).click();
  await page.getByRole('link', { name: 'المتابعة لإتمام الطلب' }).click();
  await expect(page).toHaveURL(/\/login$/);
  await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill(password);
  await page.locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/user\/checkout\/\d+$/);
  await page.goto('/user/cart');
  const mergedLines = page.locator('input[name^="items["]');
  await expect(mergedLines).toHaveCount(1);
  await expect(mergedLines.first()).toHaveValue('2');
});
