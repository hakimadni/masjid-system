import { test, expect, Page } from '@playwright/test';

// Edit per project: key routes to snapshot.
const PAGES: { name: string; path: string; auth?: boolean }[] = [
  { name: 'login', path: '/login' },
  { name: 'landing', path: '/' },
  { name: 'dashboard', path: '/dashboard', auth: true },
  { name: 'keuangan', path: '/keuangan', auth: true },
  { name: 'aset', path: '/aset', auth: true },
  { name: 'jamaah', path: '/admin/jamaah', auth: true },
  { name: 'qurban', path: '/qurban', auth: true },
];

// Selectors of dynamic parts (dates, clocks, live charts) to mask.
const MASKS: string[] = [
  '[data-vrt-mask]',
  'canvas',
  '[data-tour="theme-toggle"]',
];

test.beforeEach(async ({ context }) => {
  await context.addInitScript(() => {
    try {
      window.localStorage.setItem('masjidos_onboarding_completed', 'true');
      window.localStorage.setItem('masjidos_theme', 'light');
    } catch (e) {}
  });
});

async function login(page: Page) {
  const user = process.env.VRT_USER;
  const pass = process.env.VRT_PASS;
  if (!user || !pass) throw new Error('Set VRT_USER and VRT_PASS');
  await page.goto('/login');
  await page.waitForLoadState('networkidle');
  await page.locator('input[type="email"], input[name="email"], input[name="username"]').first().fill(user);
  await page.locator('input[type="password"]').first().fill(pass);
  await page.locator('button[type="submit"], form button').first().click();
  await page.waitForURL((url) => !url.pathname.includes('/login'), { timeout: 15_000 });
  await page.waitForLoadState('networkidle');
}

for (const p of PAGES) {
  test(`vrt: ${p.name}`, async ({ page }) => {
    if (p.auth) await login(page);
    await page.goto(p.path);
    await page.waitForLoadState('networkidle');
    await page.evaluate(() => document.fonts.ready);
    await expect(page).toHaveScreenshot(`${p.name}.png`, {
      fullPage: true,
      mask: MASKS.map((s) => page.locator(s)),
    });
  });
}
