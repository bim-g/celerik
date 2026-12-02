import { expect, test } from '@playwright/test';
import { axeViolations, MODES, openComponents } from './helpers.mjs';

const open = (page, options = {}) => openComponents(page, { path: '/live-chart', ...options });
const value = (page, id) => page.locator(`#${id} .caelrik-chart__data td`).first();

test.describe('live charts', () => {
  test('a gauge with refresh() loads its value again: the dial and its data table follow', async ({ page }) => {
    // No animation: the dial writes each value at once (it counts up to it otherwise, and a
    // new value may come before it gets there).
    await page.emulateMedia({ reducedMotion: 'reduce' });
    expect(await open(page)).toEqual([]);
    const first = await value(page, 'cpu').textContent();
    // A new value within a few seconds (once a second), different from the one before.
    await expect.poll(() => value(page, 'cpu').textContent(), { timeout: 6000 }).not.toBe(first);
    // The dial writes the table's value, with the dataset's format from PHP (both read at once).
    await expect.poll(() => page.evaluate(() => {
      const shown = document.querySelector('#cpu .caelrik-chart__data td')?.textContent;
      return [...document.querySelectorAll('#cpu svg text')].some((text) => text.textContent === `${shown}%`);
    }), { timeout: 5000 }).toBe(true);
  });

  test('Caelrik.updateChart() gives a chart new data; its options from PHP stay', async ({ page }) => {
    await open(page);
    await expect(page.locator('#latency svg text', { hasText: '120 ms' })).toHaveCount(1);
    await page.evaluate(() => window.Caelrik.updateChart('latency', {
      labels: ['API'], datasets: [{ label: 'Latency', data: [340] }],
    }));
    await expect(value(page, 'latency')).toHaveText('340');
    await expect(page.locator('#latency svg text', { hasText: '340 ms' })).toHaveCount(1);
    // Its scale stays at 0 to 500 (the dataset's max from PHP).
    await expect(page.locator('#latency svg text', { hasText: /^500$/ })).toHaveCount(1);
  });

  for (const mode of MODES) {
    test(`no axe-core violations (${mode})`, async ({ page }) => {
      await open(page, { mode });
      expect(await axeViolations(page)).toEqual([]);
    });
  }
});
