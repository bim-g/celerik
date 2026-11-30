import { expect, test } from '@playwright/test';
import { axeViolations, MODES, openComponents } from './helpers.mjs';

const open = (page, options = {}) => openComponents(page, { path: '/charts', ...options });
const option = (page, id) => page.evaluate((chartId) => {
  const { series, aria, backgroundColor } = document.getElementById(chartId).caelrik.getOption();
  return { series, aria, backgroundColor };
}, id);

test.describe('charts on ECharts', () => {
  test('every chart is drawn as SVG, named by its title, under a strict CSP', async ({ page }) => {
    const errors = await open(page);
    expect(errors).toEqual([]);
    for (const name of ['Revenue by region', 'Orders', 'Share by channel', 'With an ECharts theme', 'Daily visits', 'Busy hours']) {
      const chart = page.getByRole('img', { name, exact: true });
      await expect(chart).toBeVisible();
      await expect(chart.locator('svg').first()).toBeVisible();
    }
    // The text alternative of embedded data.
    await expect(page.getByRole('table', { name: 'Orders' })).toBeAttached();
  });

  test('line series have distinct symbols and dashes (WCAG 1.4.1)', async ({ page }) => {
    await open(page);
    const { series } = await option(page, 'lines');
    expect(new Set(series.map((item) => item.symbol)).size).toBe(3);
    expect(new Set(series.map((item) => JSON.stringify(item.lineStyle.type))).size).toBe(3);
  });

  test('bars with patterns get decals; a doughnut has a slice per label', async ({ page }) => {
    await open(page);
    expect((await option(page, 'bars')).aria.decal.show).toBe(true);
    const { series } = await option(page, 'share');
    expect(series[0].type).toBe('pie');
    expect(series[0].data.map((slice) => slice.name)).toEqual(['Web', 'Shop', 'Phone']);
  });

  test('an ECharts theme, and its dark counterpart in dark mode', async ({ page }) => {
    await open(page);
    const light = await page.locator('#vintage svg').first().evaluate((svg) => svg.style.backgroundColor
      || svg.querySelector('rect')?.getAttribute('fill'));
    expect(light).toMatch(/fef8ef|254, 248, 239/i);

    await open(page, { mode: 'dark' });
    const dark = await page.locator('#vintage svg').first().evaluate((svg) => svg.style.backgroundColor
      || svg.querySelector('rect')?.getAttribute('fill'));
    expect(dark).not.toMatch(/fef8ef|254, 248, 239/i);
  });

  test('a chart loaded from its URL gets its series and its data table', async ({ page }) => {
    await open(page);
    const table = page.getByRole('table', { name: 'Sign-ups' });
    await expect(table).toBeAttached();
    await expect(table.locator('tbody tr').nth(1)).toHaveText('Tue5');
    await expect.poll(async () => (await option(page, 'signups')).series[0]?.data).toEqual([3, 5, 4]);
  });

  test('the tooltip shows the values on hover, without HTML', async ({ page }) => {
    const errors = await open(page);
    const box = await page.locator('#bars .caelrik-chart__surface').boundingBox();
    await page.mouse.move(box.x + box.width * 0.4, box.y + box.height * 0.6);
    await expect.poll(() => page.locator('#bars svg text').allTextContents())
      .toEqual(expect.arrayContaining([expect.stringMatching(/Web/)]));
    expect(await page.locator('#bars .caelrik-chart__surface > div:not(:first-child)').count()).toBe(0);
    expect(errors).toEqual([]);
  });

  test('a chart grows with its container', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await open(page);
    const svg = page.locator('#lines svg').first();
    const before = (await svg.boundingBox()).width;
    await page.setViewportSize({ width: 1600, height: 900 });
    await expect.poll(async () => (await svg.boundingBox()).width).toBeGreaterThan(before * 1.1);
  });

  for (const mode of MODES) {
    test(`no axe-core violations (${mode})`, async ({ page }) => {
      await open(page, { mode });
      expect(await axeViolations(page)).toEqual([]);
    });
  }
});

test('the extras chunk is loaded only by charts that use it', async ({ page }) => {
  const chunks = [];
  page.on('request', (request) => chunks.push(new URL(request.url()).pathname));

  await openComponents(page);
  expect(chunks.some((path) => /\/chunks\/chart-[\w-]+\.js$/.test(path) && !path.includes('extras'))).toBe(true);
  expect(chunks.some((path) => path.includes('chart-extras'))).toBe(false);

  await open(page);
  expect(chunks.some((path) => path.includes('chart-extras'))).toBe(true);
  expect(chunks.some((path) => /\/chunks\/vintage-[\w-]+\.js$/.test(path))).toBe(true);
});
