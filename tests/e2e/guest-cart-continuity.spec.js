import { test, expect } from '@playwright/test';
import { randomBytes } from 'node:crypto';

const localAudit = process.env.E2E_AUDIT_LOCAL === '1'
  && process.env.E2E_BASE_URL === 'http://127.0.0.1:8877';
test.use({ trace: 'off', screenshot: 'off', video: 'off' });
test.skip(!localAudit, 'Requires the isolated local audit stack.');

test('registration during shopping keeps the cart across old URLs and browser back', async ({ page }) => {
  test.setTimeout(90_000);
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/products');
  const urls = await page.locator('a[href*="/products/"]').evaluateAll(links => [...new Set(links.map(link => link.href))]);
  const choices = [];
  for (const url of urls) {
    await page.goto(url);
    const options = page.locator('select[name=variant_id] option:not([disabled])');
    for (const option of await options.all()) {
      if (Number(await option.getAttribute('data-stock')) >= 3) {
        choices.push({ url, id: await option.getAttribute('value') });
        if (choices.length === 2) break;
      }
    }
    if (choices.length === 2) break;
  }
  expect(choices).toHaveLength(2);
  for (const [index, choice] of choices.entries()) {
    await page.goto(choice.url);
    await page.locator('[name=variant_id]').selectOption(choice.id);
    await page.locator('[name=quantity]').fill(index === 0 ? '2' : '1');
    await page.getByRole('button', { name: 'أضف إلى السلة' }).click();
    await expect(page).toHaveURL(/\/cart$/);
  }
  await expect(page.locator('article form[action*="/cart/items/"]')).toHaveCount(4);
  await page.locator('.site-menu summary').click();
  await page.locator('.site-menu-panel a[href$="/register"]').click();
  const email = `continuity-${randomBytes(8).toString('hex')}@khalo.test`;
  const password = randomBytes(18).toString('hex');
  await page.locator('[name=name]').fill('Synthetic Continuity Buyer');
  await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill(password);
  await page.locator('[name=password_confirmation]').fill(password);
  await page.locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/user\/cart$/);
  await expect(page.locator('input[name^="items["]')).toHaveCount(2);
  await page.goto('/cart');
  await expect(page).toHaveURL(/\/user\/cart$/);
  await expect(page.locator('input[name^="items["]')).toHaveCount(2);
  await page.goto('/products');
  await page.goto('/cart');
  await page.goBack();
  await page.goForward();
  await expect(page).toHaveURL(/\/user\/cart$/);
  await expect(page.locator('input[name^="items["]')).toHaveCount(2);

  await page.locator('.site-menu summary').click();
  await page.locator('form[action$="/logout"] button:visible').click();
  await page.goto(choices[0].url);
  await page.locator('[name=variant_id]').selectOption(choices[0].id);
  await page.getByRole('button', { name: 'أضف إلى السلة' }).click();
  await page.locator('.site-menu summary').click();
  await page.locator('.site-menu-panel a[href$="/login"]').click();
  await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill(password);
  await page.locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/user\/cart$/);
  const quantities = await page.locator('input[name^="items["]').evaluateAll(inputs => inputs.map(input => Number(input.value)).sort());
  expect(quantities).toEqual([1, 3]);
  await page.goto('/cart');
  await expect(page).toHaveURL(/\/user\/cart$/);
  await expect(page.locator('input[name^="items["]')).toHaveCount(2);
});
