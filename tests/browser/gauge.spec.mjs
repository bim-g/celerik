import { expect, test } from '@playwright/test';
import { axeViolations, MODES, openComponents } from './helpers.mjs';

const open = async (page, options = {}) => {
  await page.emulateMedia({ reducedMotion: 'reduce' });
  const errors = await openComponents(page, { path: '/gauges', ...options });
  await expect(page.locator('#cpu.is-drawn svg')).toBeVisible();
  return errors;
};

test.describe('gauges and sparklines', () => {
  test('a gauge is a meter named by its label, with its band and target in its value text', async ({ page }) => {
    const errors = await open(page);
    expect(errors).toEqual([]);
    const cpu = page.getByRole('meter', { name: 'CPU' });
    await expect(cpu).toHaveAttribute('aria-valuenow', '72');
    await expect(cpu).toHaveAttribute('aria-valuetext', '72%, High, target 90%');
    await expect(page.getByRole('meter', { name: 'Storage used' })).toHaveAttribute('aria-valuetext', '1,250 GB, OK, target 1,500 GB');
  });

  test('ECharts draws the dial: its value and band written in it, the written reading hidden', async ({ page }) => {
    await open(page);
    const dial = page.locator('#cpu .caelrik-gauge-chart');
    await expect(dial.locator('svg')).toContainText('72%');
    await expect(dial.locator('svg')).toContainText('High');
    await expect(page.locator('#cpu .caelrik-gauge-reading')).toBeHidden();
    const box = await dial.boundingBox();
    expect(box.width / box.height).toBeCloseTo(10 / 7, 1);
  });

  test('a bar keeps its written reading above the drawing', async ({ page }) => {
    await open(page);
    await expect(page.locator('#quota .caelrik-gauge-value')).toHaveText('1,250 GB');
    await expect(page.locator('#quota .caelrik-gauge-band')).toHaveText('OK');
    await expect(page.locator('#quota .caelrik-gauge-chart svg')).toBeVisible();
  });

  test('a gauge takes its value from its endpoint, and from Caelrik.updateChart()', async ({ page }) => {
    await open(page);
    const load = page.getByRole('meter', { name: 'Load' });
    await expect(load).toHaveAttribute('aria-valuetext', '95%, Critical');
    await expect(page.locator('#load .caelrik-gauge-chart svg')).toContainText('95%');

    await page.evaluate(() => window.Caelrik.updateChart('cpu', { value: 40 }));
    const cpu = page.getByRole('meter', { name: 'CPU' });
    await expect(cpu).toHaveAttribute('aria-valuenow', '40');
    await expect(cpu).toHaveAttribute('aria-valuetext', '40%, Normal, target 90%');
    await expect(page.locator('#cpu .caelrik-gauge-chart svg')).toContainText('Normal');
  });

  test('sparklines are images named by their range, or hidden next to their values', async ({ page }) => {
    await open(page);
    await expect(page.getByRole('img', { name: 'Revenue, last 7 values: from 8 to 16, lowest 8, highest 16.' })).toBeVisible();
    await expect(page.getByRole('img', { name: /^Profit, last 7 values/ })).toBeVisible();
    await expect(page.getByRole('img')).toHaveCount(3);
    await expect(page.locator('#spark-revenue svg')).toBeVisible();
    const box = await page.locator('#spark-revenue').boundingBox();
    expect(box.width / box.height).toBeCloseTo(4, 1);

    await page.evaluate(() => window.Caelrik.updateChart('spark-revenue', [5, 6, 30]));
    await expect(page.getByRole('img', { name: 'Revenue, last 3 values: from 5 to 30, lowest 5, highest 30.' })).toBeVisible();
  });

  test('a sparkline shows each value on hover', async ({ page }) => {
    await open(page);
    const box = await page.locator('#spark-revenue').boundingBox();
    await page.mouse.move(box.x + box.width - 3, box.y + box.height / 2);
    await expect(page.locator('body > div').filter({ hasText: 'Revenue: 16' })).toBeVisible();
  });

  for (const mode of MODES) {
    test(`no axe-core violations (${mode})`, async ({ page }) => {
      await open(page, { mode });
      expect(await axeViolations(page)).toEqual([]);
    });
  }
});
