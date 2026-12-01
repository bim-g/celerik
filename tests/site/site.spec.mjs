import { readFileSync } from 'node:fs';
import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { settled } from '../browser/helpers.mjs';
import { demoNames, sitePages, WCAG_TAGS } from './helpers.mjs';

// The built documentation site: npm run docs:build && npm run test:site.
const pages = sitePages();
const demos = demoNames();

// The map demo's OpenStreetMap tiles are answered with a local picture: no network in tests.
const tile = readFileSync(new URL('../browser/map-tile.svg', import.meta.url));
const localTiles = (page) => page.route('https://tile.openstreetmap.org/**', (route) => route.fulfill({
  contentType: 'image/svg+xml',
  body: tile,
}));

async function setMode(page, mode) {
  await page.addInitScript((dark) => {
    window.localStorage.setItem('vitepress-theme-appearance', dark ? 'dark' : 'light');
  }, mode === 'dark');
}

async function axeViolations(page, build = (axe) => axe) {
  const results = await build(new AxeBuilder({ page }).withTags(WCAG_TAGS)).analyze();
  return results.violations.flatMap((violation) => violation.nodes.map(
    (node) => `${violation.id}: ${node.target.join(' ')} (${node.failureSummary?.split('\n').slice(1).join(' ').trim()})`,
  ));
}

for (const mode of ['light', 'dark']) {
  test.describe(`pages, ${mode} mode`, () => {
    test.beforeEach(async ({ page }) => setMode(page, mode));

    for (const path of pages) {
      test(`/${path} has no axe-core violations`, async ({ page }) => {
        await page.goto(path);
        await expect(page.locator('.VPContent')).toBeVisible();
        // VitePress names the appearance switch once the page is hydrated: on a long page,
        // axe could otherwise run first and find a button without a name.
        await expect(page.locator('.VPNavBarAppearance .VPSwitchAppearance')).toHaveAttribute('title', /\S/);
        // Demos are checked on their own pages below, in both modes.
        expect(await axeViolations(page, (axe) => axe.exclude('.caelrik-demo iframe'))).toEqual([]);
      });
    }
  });
}

// Each demo alone (demos/, in the documentation's frames), and in the example app (example/,
// the admin layout around it, opened from the documentation), with the app's overview.
const demoPages = [
  ...demos.map((name) => ({ label: `demo ${name}`, path: `demos/${name}.html` })),
  ...[...demos, 'index'].map((name) => ({ label: `example app ${name}`, path: `example/${name}.html` })),
];

for (const { label, path } of demoPages) {
  for (const mode of ['light', 'dark']) {
    test(`${label} (${mode}) starts with no errors or axe-core violations`, async ({ page }) => {
      const errors = [];
      page.on('pageerror', (error) => errors.push(error.message));
      page.on('console', (message) => message.type() === 'error' && errors.push(message.text()));
      // The Scheduler demo shows November 2026: a fixed date keeps its tinted today
      // cell in view, so the result does not depend on the day the tests run.
      await page.clock.setFixedTime(new Date('2026-11-11T10:00:00Z'));
      await page.addInitScript(() => {
        window.caelrikReady = 0;
        document.addEventListener('caelrik:ready', () => {
          window.caelrikReady += 1;
        });
      });

      await localTiles(page);
      await page.goto(`${path}?mode=${mode}`);
      await page.waitForFunction(() => window.caelrikReady === document.querySelectorAll('[data-caelrik]').length, null, { timeout: 30_000 });
      await settled(page);

      expect(errors).toEqual([]);
      expect(await page.evaluate(() => document.documentElement.dataset.bsTheme)).toBe(mode);
      // The example app's layout and the demo in it have ids of their own.
      expect(await page.evaluate(() => {
        const seen = {};
        document.querySelectorAll('[id]').forEach((element) => { seen[element.id] = (seen[element.id] ?? 0) + 1; });
        return Object.keys(seen).filter((id) => seen[id] > 1);
      })).toEqual([]);
      // The whole page: a layout demo (AdminLayout) has its app bar and sidebar outside <main>.
      expect(await axeViolations(page, (axe) => axe.include('body'))).toEqual([]);
    });
  }
}

test('internal links and anchors lead somewhere', async ({ page, request }) => {
  test.setTimeout(300_000);
  const targets = new Map();
  for (const path of pages) {
    await page.goto(path);
    const hrefs = await page.locator('.VPContent a[href], .VPSidebar a[href], .VPNav a[href]').evaluateAll(
      (links) => links.map((link) => link.href),
    );
    for (const href of hrefs) {
      const url = new URL(href);
      if (url.origin === new URL(page.url()).origin && !targets.has(url.href)) {
        targets.set(url.href, `/${path}`);
      }
    }
  }

  const broken = [];
  const anchors = new Map();
  for (const [href, from] of targets) {
    const url = new URL(href);
    url.hash = '';
    if (!anchors.has(url.href)) {
      const response = await request.get(url.href);
      if (!response.ok()) {
        broken.push(`${href} (from ${from}): HTTP ${response.status()}`);
        anchors.set(url.href, null);
        continue;
      }
      const html = await response.text();
      anchors.set(url.href, new Set([...html.matchAll(/\sid="([^"]+)"/g)].map((match) => match[1])));
    }
    const hash = decodeURIComponent(new URL(href).hash.slice(1));
    const ids = anchors.get(url.href);
    if (hash && ids && !ids.has(hash)) {
      broken.push(`${href} (from ${from}): no #${hash}`);
    }
  }
  expect(broken).toEqual([]);
  expect(targets.size).toBeGreaterThan(50);
});

test.describe('keyboard', () => {
  test('the skip link moves focus to the content', async ({ page }) => {
    await page.goto('guide/getting-started');
    await page.keyboard.press('Tab');
    const skip = page.getByRole('link', { name: 'Skip to content' });
    await expect(skip).toBeFocused();
    await page.keyboard.press('Enter');
    await page.keyboard.press('Tab');
    expect(await page.evaluate(() => document.activeElement.closest('#VPContent, .VPContent') !== null)).toBe(true);
  });

  test('search opens from the keyboard and finds a component', async ({ page }) => {
    await page.goto('');
    await expect(page.locator('.DocSearch-Button')).toBeVisible();
    await page.keyboard.press('Control+k'); // lowercase: VitePress listens for "k"
    const input = page.getByRole('searchbox').or(page.getByPlaceholder(/search/i)).first();
    await expect(input).toBeFocused();
    await page.keyboard.type('scheduler');
    // The search index is loaded on first use.
    await expect(page.locator('.VPLocalSearchBox .result').first()).toBeVisible({ timeout: 15000 });
    await page.keyboard.press('Escape');
    await expect(page.locator('.VPLocalSearchBox')).toHaveCount(0);
  });

  test('a demo follows the site in light mode, without a look picker', async ({ page }) => {
    await page.goto('components/tabs');
    await expect(page.getByLabel('Look')).toHaveCount(0);
    await expect(page.locator('.caelrik-demo iframe')).toHaveAttribute('src', /tabs\.html\?mode=(light|dark)$/);
    await expect(page.locator('.caelrik-demo iframe')).toHaveAttribute('title', 'Demo: Tabs');
  });
});

test('the Admin layout demo stops growing, and the page below it stays in reach', async ({ page }) => {
  await page.goto('components/admin-layout');
  const frame = page.locator('.caelrik-demo iframe');
  await frame.scrollIntoViewIfNeeded();
  await expect(page.frameLocator('.caelrik-demo iframe').locator('.caelrik-admin')).toBeVisible();
  // The layout is as tall as the window (min-height: 100vh): with anything around it, its
  // page would be taller than the frame, the frame would grow with it, and so on forever.
  const height = async () => (await frame.boundingBox()).height;
  const before = await height();
  await page.waitForTimeout(1500);
  expect(await height()).toBe(before);
  expect(before).toBeLessThan(1000);
  const last = page.getByRole('heading', { name: 'Accessibility', level: 2 });
  await last.scrollIntoViewIfNeeded();
  await expect(last).toBeInViewport();
});
