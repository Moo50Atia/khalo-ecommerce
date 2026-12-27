import { test, expect } from '@playwright/test';
import { createHmac, randomBytes } from 'node:crypto';

const localAudit = process.env.E2E_AUDIT_LOCAL === '1'
  && process.env.E2E_BASE_URL === 'http://127.0.0.1:8877';
const base = 'http://127.0.0.1:8877';
const mailpit = 'http://127.0.0.1:18877';

test.use({ trace: 'off', screenshot: 'off', video: 'off' });
test.skip(!localAudit, 'Requires the isolated local audit stack and Mailpit.');

async function register(page) {
  const email = `audit-browser-${randomBytes(8).toString('hex')}@khalo.test`;
  const password = randomBytes(18).toString('hex');
  await page.goto('/register');
  await page.locator('[name=name]').fill('Synthetic Audit Customer');
  await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill(password);
  await page.locator('[name=password_confirmation]').fill(password);
  await Promise.all([page.waitForURL('**/'), page.locator('button[type=submit]').click()]);
  return { email, password };
}

async function mailLink(email, path) {
  for (let attempt = 0; attempt < 20; attempt++) {
    const response = await fetch(`${mailpit}/api/v1/search?query=${encodeURIComponent('to:'+email)}`);
    const { messages } = await response.json();
    for (const message of messages ?? []) {
      const detail = await (await fetch(`${mailpit}/api/v1/message/${message.ID}`)).json();
      const urls = (detail.Text ?? '').match(/https?:\/\/[^\s<>]+/g) ?? [];
      const link = urls.find(url => {
        try {
          const parsed = new URL(url);
          return parsed.origin === 'http://127.0.0.1:8877' && parsed.pathname.startsWith(path);
        } catch { return false; }
      });
      if (link) return link;
    }
    await new Promise(resolve => setTimeout(resolve, 500));
  }
  throw new Error('Expected local Mailpit message was not received.');
}

test('customer account password, optional verification and reset', async ({ page }) => {
  test.setTimeout(90_000);
  const { email, password } = await register(page);
  const updated = randomBytes(18).toString('hex');
  const reset = randomBytes(18).toString('hex');
  await page.goto('/profile/edit');
  const passwordForm = page.locator('form[action$="/password"]');
  await passwordForm.locator('[name=current_password]').fill(password);
  await passwordForm.locator('[name=password]').fill(updated);
  await passwordForm.locator('[name=password_confirmation]').fill(updated);
  await passwordForm.locator('button').click();
  await expect(page.getByText('تم تحديث كلمة المرور.')).toBeVisible();

  await page.goto('/verify-email');
  await page.locator('form[action$="/email/verification-notification"] button').click();
  await expect(page.getByText('أُرسل رابط تأكيد جديد إلى بريدك الإلكتروني.')).toBeVisible();
  const verification = await mailLink(email, '/verify-email/');
  await page.goto(verification);
  await page.goto('/verify-email');
  expect(new URL(page.url()).pathname).toBe('/');

  await page.goto('/');
  await page.locator('form[action$="/logout"] button:visible').click();
  await page.goto('/forgot-password');
  await page.locator('[name=email]').fill(email);
  await page.locator('button[type=submit]').click();
  const resetLink = await mailLink(email, '/reset-password/');
  await page.goto(resetLink);
  await page.locator('[name=password]').fill(reset);
  await page.locator('[name=password_confirmation]').fill(reset);
  await page.locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/login$/);
  await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill(reset);
  await Promise.all([page.waitForURL('**/'), page.locator('button[type=submit]').click()]);
});

test('customer mobile navigation and desktop commerce controls', async ({ page }) => {
  test.setTimeout(90_000);
  const { email } = await register(page);
  await page.goto('/profile/edit');
  const address = page.locator('form').filter({ has: page.locator('[name=address_line1]') });
  for (const [key, value] of Object.entries({
    address_line1: 'Synthetic Street', city: 'Cairo', state: 'Cairo', country: 'Egypt', postal_code: '12345',
  })) await address.locator(`[name=${key}]`).fill(value);
  await address.locator('button').click();
  await expect(address.locator('[name=address_line1]')).toHaveValue('Synthetic Street');
  await page.goto('/products/1');
  await page.getByRole('button', { name: 'أضف إلى المفضلة' }).click();
  await page.goto('/user/wishlist');
  await page.getByRole('button', { name: 'إزالة' }).click();
  await expect(page.getByText('قائمة المنتجات المحفوظة فارغة')).toBeVisible();
  await page.goto('/products/1');
  await page.locator('[name=rating]').fill('5');
  const comment = 'Synthetic audit review '+randomBytes(6).toString('hex');
  await page.locator('[name=comment]').fill(comment);
  await page.getByRole('button', { name: 'إرسال التقييم' }).click();
  await expect(page.getByText(comment)).toBeVisible();
  await page.getByRole('button', { name: 'أضف إلى السلة' }).click();
  await page.locator('form').filter({ has: page.locator('input[name^="items["]') }).getByRole('button', { name: 'المتابعة لإتمام الطلب' }).click();
  await expect(page).toHaveURL(/\/user\/checkout\/\d+$/);
  for (const [key, value] of Object.entries({
    name: 'Synthetic Audit Customer', email, phone: '01012345678', governorate: 'القاهرة',
    city: 'مدينة نصر', street: 'شارع تجريبي', building_number: '15',
  })) await page.locator(`[name=${key}]`).fill(value);
  await page.getByRole('button', { name: 'إرسال الطلب للمراجعة' }).click();
  await expect(page.getByText('في انتظار الموافقة').first()).toBeVisible();
  const detail = page.url();
  await page.goto('/user/orders');
  await page.getByRole('link', { name: 'تتبع' }).first().click();
  await expect(page.getByText('في انتظار الموافقة').first()).toBeVisible();
  await page.goto(detail);
  await page.locator('[name=reason]').fill('Synthetic audit cancellation');
  await page.getByRole('button', { name: 'إلغاء الطلب' }).click();
  await expect(page.getByText('تم الإلغاء').first()).toBeVisible();
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/products');
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await page.locator('summary').filter({ hasText: 'القائمة' }).click();
  await page.locator('.site-menu-panel').getByRole('link', { name: 'سلة التسوق' }).click();
  await expect(page).toHaveURL(/\/user\/cart$/);
});

test('customer confirms password, selects a variant and deletes an unused account', async ({ page }) => {
  test.setTimeout(90_000);
  const { password } = await register(page);
  await page.goto('/confirm-password');
  await page.locator('[name=password]').fill(password);
  await page.getByRole('button', { name: 'تأكيد ومتابعة' }).click();
  await expect(page).toHaveURL(/\/$/);
  await page.goto('/user/choes-variant?product_id=1');
  const variants = page.locator('select[name=variant_id]');
  await expect(variants).toBeVisible();
  const option = variants.locator('option:not([disabled]):not([value=""])').first();
  await variants.selectOption(await option.getAttribute('value'));
  await page.getByRole('button', { name: 'إضافة للسلة' }).click();
  await expect(page).toHaveURL(/\/user\/cart$/);
  await page.goto('/profile/edit');
  await page.getByRole('button', { name: 'حذف الحساب' }).click();
  const deletion = page.locator('form[action$="/profile/delete"]');
  await deletion.locator('[name=password]').fill(password);
  await deletion.getByRole('button', { name: 'تأكيد حذف الحساب' }).click();
  await expect(page).toHaveURL(/\/$/);
  await page.goto('/profile/edit');
  await expect(page).toHaveURL(/\/login$/);
});

function totp(secret) {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  const bits = [...secret.toUpperCase().replace(/=+$/, '')]
    .map(character => alphabet.indexOf(character).toString(2).padStart(5, '0')).join('');
  const key = Buffer.from((bits.match(/.{8}/g) || []).map(bit => parseInt(bit, 2)));
  const counter = Buffer.alloc(8);
  counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
  const hash = createHmac('sha1', key).update(counter).digest();
  return ((hash.readUInt32BE(hash[19] & 15) & 0x7fffffff) % 1_000_000).toString().padStart(6, '0');
}

test('staff creates an inventoried product and a customer completes and cancels checkout', async ({ page }) => {
  const staffReady = process.env.E2E_ADMIN_AUDIT === '1'
    && process.env.E2E_AUDIT_OWNER_EMAIL && process.env.E2E_AUDIT_OWNER_PASSWORD
    && process.env.E2E_AUDIT_OWNER_TOTP;
  test.skip(!localAudit || !staffReady, 'Requires the enrolled disposable owner on the isolated audit stack.');
  test.setTimeout(90_000);

  const productName = 'Synthetic Storefront '+randomBytes(6).toString('hex');
  await page.goto('/login');
  await page.locator('[name=email]').fill(process.env.E2E_AUDIT_OWNER_EMAIL);
  await page.locator('[name=password]').fill(process.env.E2E_AUDIT_OWNER_PASSWORD);
  await page.locator('button[type=submit]').click();
  await page.goto('/admin/dashboard');
  await expect(page).toHaveURL(/\/admin\/mfa\/challenge$/);
  await page.locator('[name=code]').fill(totp(process.env.E2E_AUDIT_OWNER_TOTP));
  await page.locator('button[type=submit]').click();
  await page.goto('/admin/products/create');
  await expect(page.locator('[name=variant_stock]')).toBeVisible();

  const category = await page.locator('[name=category_id] option').evaluateAll(options =>
    options.map(option => option.value).find(value => value !== ''));
  expect(category).toBeTruthy();
  const fields = {
    name: productName,
    price: '25',
    description: 'Synthetic product created for local checkout audit.',
    short_description: 'Synthetic audit product',
    category_id: category,
    variant_option_name: 'Size',
    variant_option_value: 'Audit M',
    variant_stock: '3',
  };
  for (const [name, value] of Object.entries(fields)) {
    const field = page.locator('form[action$="/admin/products"]').locator(`[name=${name}]`);
    if (name === 'category_id') await field.selectOption(value);
    else await field.fill(value);
  }
  await page.locator('form[action$="/admin/products"]').getByRole('button', { name: 'إضافة المنتج' }).click();
  await expect(page).toHaveURL(/\/admin\/products$/);
  const row = page.locator('tr').filter({ hasText: productName });
  await expect(row).toBeVisible();
  const showPath = await row.locator('a[href*="/admin/products/"]').first().getAttribute('href');
  expect(showPath).toBeTruthy();
  await page.goto(showPath);
  await expect(page.getByText(/Audit M/)).toBeVisible();
  await expect(page.getByText('تعديل المخزون الحالي: 3')).toBeVisible();

  const addVariant = page.locator('form[action$="/variants"]').last();
  await addVariant.locator('[name=option_name]').fill('Size');
  await addVariant.locator('[name=option_value]').fill('Audit XL');
  await addVariant.locator('[name=sku]').fill('');
  await addVariant.locator('[name=price_modifier]').fill('5');
  await addVariant.locator('[name=stock]').fill('2');
  await addVariant.locator('[name=reason]').fill('Synthetic opening variant');
  await addVariant.getByRole('button', { name: 'إضافة المتغير' }).click();
  await expect(page.getByText(/Audit XL/i)).toBeVisible();
  const editVariant = page.locator('form[action*="/variants/"]').filter({ has: page.locator('[name=option_value]') }).last();
  await editVariant.locator('[name=option_value]').fill('Audit XXL');
  await editVariant.getByRole('button', { name: 'حفظ المتغير' }).click();
  await expect(page.getByText(/Audit XXL/i)).toBeVisible();

  const originalVariant = page.locator('article').filter({ hasText: 'Audit M' }).first();
  const stockForm = originalVariant.locator('form[action$="/stock"]');
  await stockForm.locator('[name=delta]').fill('1');
  await stockForm.locator('[name=reason]').fill('Synthetic audit receipt');
  await stockForm.locator('button[type=submit]').click();
  await expect(page.getByText('تعديل المخزون الحالي: 4')).toBeVisible();

  const customerContext = await page.context().browser().newContext();
  const customer = await customerContext.newPage();
  const email = `buyer-${randomBytes(6).toString('hex')}@khalo.test`;
  const password = randomBytes(18).toString('hex');
  await customer.goto('/register');
  await customer.locator('[name=name]').fill('Synthetic Product Buyer');
  await customer.locator('[name=email]').fill(email);
  await customer.locator('[name=password]').fill(password);
  await customer.locator('[name=password_confirmation]').fill(password);
  await Promise.all([customer.waitForURL('**/'), customer.locator('button[type=submit]').click()]);
  const productPath = new URL(showPath, base).pathname.replace('/admin/products/', '/products/');
  await customer.goto(productPath);
  await expect(customer.locator('h1')).toContainText(/Synthetic Storefront/i);
  const availableOptions = customer.locator('[name=variant_id] option:not([disabled])');
  const optionTexts = (await availableOptions.allTextContents()).join(' ');
  expect(optionTexts).toContain('Audit M');
  expect(optionTexts).toMatch(/Audit XXL/i);
  await expect(customer.locator('[name=variant_id]')).toHaveValue(await availableOptions.first().getAttribute('value'));
  await customer.getByRole('button', { name: 'أضف إلى السلة' }).click();
  await expect(customer).toHaveURL(/\/user\/cart$/);
  await Promise.all([
    customer.waitForURL(/\/user\/checkout\/\d+$/),
    customer.locator('form').filter({ has: customer.locator('input[type=number]') }).getByRole('button', { name: 'المتابعة لإتمام الطلب' }).click(),
  ]);
  for (const [name, value] of Object.entries({
    name: 'Synthetic Product Buyer', email, phone: '01012345678',
    governorate: 'القاهرة', city: 'مدينة نصر', street: 'Synthetic Street',
    building_number: '15',
  })) {
    await customer.locator(`[name=${name}]`).fill(value);
  }
  await customer.getByRole('button', { name: 'إرسال الطلب للمراجعة' }).click();
  await expect(customer).toHaveURL(/\/user\/order-details\/\d+$/);
  await expect(customer.getByText('في انتظار الموافقة').first()).toBeVisible();
  await customer.locator('[name=reason]').fill('Synthetic audit cancellation');
  await customer.getByRole('button', { name: 'إلغاء الطلب' }).click();
  await expect(customer.getByText('تم الإلغاء').first()).toBeVisible();
  await customerContext.close();
});
