import { expect, test } from '@playwright/test';

test.describe('Christmas theme (active Rome season)', () => {
  const parts = new Intl.DateTimeFormat('en', { timeZone: 'Europe/Rome', month: 'numeric', day: 'numeric' }).formatToParts(new Date());
  const month = Number(parts.find(part => part.type === 'month')?.value);
  const day = Number(parts.find(part => part.type === 'day')?.value);
  test.skip(month !== 12 && !(month === 1 && day <= 6), 'Active-season browser checks; boundary behavior is covered by the PHP tests.');
  test.beforeEach(async ({ page }) => {
    // Preserve Local isolation, including in a browser without the local CSP.
    await page.route('**/*', route => new URL(route.request().url()).hostname === 'rentacar-venezia-local.local' ? route.continue() : route.abort());
    // Successful enquiry persistence is outside this presentation test's scope.
    await page.route('**/wp-admin/admin-post.php', route => route.abort());
  });

  test('keeps seasonal decorations, navigation and crop correct across widths and languages', async ({ page }) => {
    let heroRequests: string[] = [];
    page.on('request', request => { if (/hero-christmas-|hero-airport-background|airport-festive-lights/.test(request.url())) heroRequests.push(request.url()); });
    const greetings = [
      ['/', 'Buone feste e buon viaggio!'],
      ['/en/', 'Happy holidays and safe travels!'],
      ['/ro/', 'Sărbători fericite și drum bun!'],
      ['/ru/', 'С праздниками и счастливого пути!'],
    ];
    for (const width of [1440, 1024, 768, 390, 320]) {
      await page.setViewportSize({ width, height: 1000 });
      for (const [path, greeting] of greetings) {
        heroRequests = [];
        await page.goto(path);
        const expectedImage = width < 768 ? 'hero-christmas-mobile.webp' : 'hero-christmas-desktop.webp';
        expect(heroRequests).toHaveLength(1);
        expect(heroRequests[0]).toContain(expectedImage);
        const image = page.locator('.hero__background-image');
        expect(await image.evaluate(element => (element as HTMLImageElement).currentSrc)).toContain(expectedImage);
        expect(await image.evaluate(element => (element as HTMLImageElement).complete && (element as HTMLImageElement).naturalWidth > 0)).toBe(true);
        await expect(page.locator('.christmas-airport-lights')).toHaveCount(0);
        await expect(page.locator('.hero .christmas-greeting')).toContainText(greeting);
        await expect(page.locator('.site-footer .christmas-greeting')).toHaveText(greeting);
        await expect(page.locator('#rentacar-christmas-css')).toHaveCount(1);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        expect(await page.locator('.christmas-decoration').evaluateAll(elements => elements.every(element => element.getAttribute('aria-hidden') === 'true' && getComputedStyle(element).pointerEvents === 'none'))).toBe(true);
        expect(await image.evaluate(element => getComputedStyle(element).objectFit)).toBe('cover');
        await expect(page.locator('.hero__background-image')).toHaveAttribute('fetchpriority', 'high');
        await expect(page.locator('.hero__background-image')).not.toHaveAttribute('loading', 'lazy');
        const toggle = page.locator('[data-menu-toggle]');
        if (await toggle.isVisible()) {
          await toggle.click();
          await expect(toggle).toHaveAttribute('aria-expanded', 'true');
          await page.keyboard.press('Escape');
          await expect(toggle).toHaveAttribute('aria-expanded', 'false');
        }
        await page.locator('.language-switcher__trigger').click();
        await expect(page.locator('.language-switcher a').first()).toBeVisible();
        await page.keyboard.press('Escape');
      }
    }
  });

  test('runs gentle snowfall with responsive density, pause and reduced-motion controls', async ({ page }) => {
    for (const width of [1440, 390]) {
      await page.setViewportSize({ width, height: 1000 });
      await page.goto('/');
      const flakes = page.locator('.christmas-snow > span');
      await expect(flakes).toHaveCount(30);
      expect(await flakes.evaluateAll(elements => elements.filter(element => getComputedStyle(element).display !== 'none').length)).toBe(width < 768 ? 15 : 30);
      expect(await flakes.first().evaluate(element => getComputedStyle(element).animationIterationCount)).toBe('infinite');
      const start = await flakes.first().evaluate(element => getComputedStyle(element).transform);
      await page.waitForTimeout(300);
      expect(await flakes.first().evaluate(element => getComputedStyle(element).transform)).not.toBe(start);
      await page.locator('#christmas-snow-off').focus();
      await page.keyboard.press('Space');
      await expect(page.locator('#christmas-snow-off')).toBeChecked();
      expect(await flakes.first().evaluate(element => getComputedStyle(element).animationPlayState)).toBe('paused');
      await expect(page.locator('.christmas-snow')).toBeHidden();
      await page.keyboard.press('Space');
      await expect(page.locator('.christmas-snow')).toBeVisible();
      await page.emulateMedia({ reducedMotion: 'reduce' });
      await expect(page.locator('.christmas-snow')).toBeHidden();
      await expect(page.locator('#christmas-snow-off')).toBeHidden();
      expect(await flakes.first().evaluate(element => getComputedStyle(element).animationName)).toBe('none');
      await page.emulateMedia({ reducedMotion: 'no-preference' });
    }
  });

  test('retains date selection, vehicle search, reservation controls and contact validation', async ({ page }) => {
    await page.goto('/en/');
    const trip = page.locator('[data-trip-form]');
    const pickup = new Date(); pickup.setDate(pickup.getDate() + 7);
    const dropoff = new Date(pickup); dropoff.setDate(dropoff.getDate() + 4);
    await trip.locator('[name="pickup_date"]').fill(pickup.toISOString().slice(0, 10));
    await trip.locator('[name="return_date"]').fill(dropoff.toISOString().slice(0, 10));
    await trip.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/pickup_date=/);
    await expect(page.locator('.vehicle-card').first()).toBeVisible();
    await page.locator('[data-reservation-trigger]').first().click();
    await expect(page.locator('[data-reservation-form]')).toBeVisible();
    await expect(page.locator('[data-reservation-form] [name="pickup_date"]')).not.toHaveValue('');
    await page.keyboard.press('Escape');
    await page.goto('/en/contact/');
    const form = page.locator('.contact-form form');
    await form.locator('button[type="submit"]').click();
    expect(await form.evaluate(element => (element as HTMLFormElement).checkValidity())).toBe(false);
    await expect(form.locator('[name="name"]')).toBeVisible();
    await expect(form.locator('[name="privacy"]')).toBeVisible();
    await form.locator('[name="name"]').fill('Seasonal UI Test');
    await form.locator('[name="phone"]').fill('+393331234567');
    await form.locator('[name="email"]').fill('seasonal-ui@example.invalid');
    await form.locator('[name="topic"]').selectOption('general');
    await form.locator('[name="message"]').fill('Synthetic local interface validation only.');
    await form.locator('[name="privacy"]').check();
    await page.route('**/wp-admin/admin-post.php', async route => {
      expect(route.request().postData()).toContain('rentacar_contact_nonce=');
      await route.fulfill({ status: 303, headers: { location: 'http://rentacar-venezia-local.local/en/contact/?contact_status=sent' }, body: '' });
    });
    await form.locator('button[type="submit"]').click();
    await expect(page.locator('.contact-form__status')).toBeVisible();
    await expect(page.locator('.christmas-hat')).toBeVisible();
    expect(await page.locator('.site-header').evaluate(element => getComputedStyle(element).position)).not.toBe('absolute');
  });
});
