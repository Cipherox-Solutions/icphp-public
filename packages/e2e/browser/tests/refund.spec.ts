import { expect, test, type BrowserContext, type Page } from '@playwright/test';

const CSRF = 'playwright-csrf';

async function signIn(context: BrowserContext, baseURL: string | undefined, user: 'admin' | 'viewer'): Promise<void> {
  if (baseURL === undefined) {
    throw new Error('baseURL is not set.');
  }
  await context.addCookies([
    { name: 'icphp_session', value: user, url: baseURL },
    { name: 'XSRF-TOKEN', value: CSRF, url: baseURL },
  ]);
}

async function refund(page: Page, paymentId: string, amountCents: string): Promise<void> {
  await page.getByLabel('Payment').fill(paymentId);
  await page.getByLabel('Amount in cents').fill(amountCents);
  await page.getByRole('button', { name: 'Refund' }).click();
}

test.describe('refund form', () => {
  test('shows the server field error next to the field', async ({ page, context, baseURL }) => {
    await signIn(context, baseURL, 'admin');
    await page.goto('/');

    await refund(page, '1', '');

    const amount = page.getByLabel('Amount in cents');
    await expect(amount).toHaveAttribute('aria-invalid', 'true');
    await expect(amount).toHaveAccessibleDescription(/not a valid integer/);
    // Settled state reaches the DOM: catches a second Vue copy in the bundle.
    await expect(page.locator('form')).toHaveAttribute('aria-busy', 'false');
    await expect(page.getByText('No refunds yet.')).toBeVisible();
  });

  test('shows the refund at once, then the server toast effect', async ({ page, context, baseURL }) => {
    await signIn(context, baseURL, 'admin');
    let release: () => void = () => undefined;
    const held = new Promise<void>((resolve) => {
      release = resolve;
    });
    await page.route('**/rest/billing/refund-payment', async (route) => {
      await held;
      await route.continue();
    });
    await page.goto('/');

    await refund(page, '1', '500');

    const row = page.getByTestId('refunds').getByRole('listitem');
    await expect(row).toContainText('Sending…');
    release();
    await expect(page.getByRole('status')).toContainText('Refunded.');
    await expect(row).toContainText('Refunded');
    await expect(row).toHaveAttribute('data-state', 'done');
    await expect(row).toContainText('€5.00');
  });

  test('sends the CSRF header with the session cookie', async ({ page, context, baseURL }) => {
    await signIn(context, baseURL, 'admin');
    await page.goto('/');

    const request = page.waitForRequest('**/rest/billing/refund-payment');
    await refund(page, '2', '100');

    const sent = await request;
    expect(sent.headers()['x-csrf-token']).toBe(CSRF);
    expect(JSON.parse(sent.postData() ?? '')).toEqual({ paymentId: 2, amountCents: 100, reason: '' });
  });

  test('rolls back and toasts a refused permission', async ({ page, context, baseURL }) => {
    await signIn(context, baseURL, 'viewer');
    await page.goto('/');

    const reply = page.waitForResponse('**/rest/billing/refund-payment');
    await refund(page, '1', '500');

    expect((await reply).status()).toBe(403);
    await expect(page.getByRole('alert').filter({ hasText: 'You do not have permission to do that.' }).first()).toBeVisible();
    await expect(page.getByText('No refunds yet.')).toBeVisible();
  });

  test('shows an action error from the error enum', async ({ page, context, baseURL }) => {
    await signIn(context, baseURL, 'admin');
    await page.goto('/');

    await refund(page, '2', '999999');

    await expect(page.locator('form').getByRole('alert')).toHaveText('Exceeds payment.');
    await expect(page.getByText('No refunds yet.')).toBeVisible();
  });

  test('fits the screen and keeps targets and text readable', async ({ page }) => {
    await page.goto('/');

    const layout = await page.evaluate(() => {
      const small = [...document.querySelectorAll<HTMLElement>('button, input')].filter((element) => {
        const box = element.getBoundingClientRect();

        return box.height < 44;
      });
      const fonts = [...document.querySelectorAll<HTMLElement>('body *')]
        .filter((element) => element.childNodes.length > 0 && element.innerText.trim() !== '')
        .map((element) => parseFloat(getComputedStyle(element).fontSize));

      return { overflow: document.documentElement.scrollWidth - window.innerWidth, small: small.length, minFont: Math.min(...fonts) };
    });
    expect(layout.overflow).toBe(0);
    expect(layout.small).toBe(0);
    expect(layout.minFont).toBeGreaterThanOrEqual(12);
  });
});

test('the build-time data is in the static HTML', async ({ request }) => {
  // No browser JavaScript runs on a raw request: the ids were read from the billing.list-payments action during `astro build`.
  const html = await (await request.get('/')).text();

  expect(html).toContain('<span>1, 2</span>');
});
