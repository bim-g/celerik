import { expect, test } from '@playwright/test';
import { axeViolations, MODES, openComponents } from './helpers.mjs';

const open = (page, options = {}) => openComponents(page, { path: '/diagram', ...options });

test.describe('diagram', () => {
  test('an image named by its caption, and its steps as linked text', async ({ page }) => {
    const errors = await open(page);
    expect(errors).toEqual([]);
    await expect(page.getByRole('img', { name: 'Sign-up. The steps are written as text below.' })).toBeVisible();
    await expect(page.getByRole('figure', { name: 'Sign-up' })).toBeVisible();

    const summary = page.locator('#signup > details > summary');
    await expect(summary).toHaveText('Steps as text');
    await summary.focus();
    await page.keyboard.press('Enter');
    const steps = page.locator('#signup .caelrik-diagram-steps > li');
    await expect(steps).toHaveCount(5);
    await expect(steps.nth(2)).toContainText('Yes: Send a confirmation e-mail · No: Fill in the sign-up form');

    // A link leads to the step it names.
    await steps.nth(2).getByRole('link', { name: 'Fill in the sign-up form' }).click();
    await expect(page).toHaveURL(/#signup-step-form$/);
  });

  test('every step fits its text, and steps do not overlap', async ({ page }) => {
    await open(page);
    for (const id of ['signup', 'order']) {
      const boxes = await page.locator(`#${id} .caelrik-diagram-node`).evaluateAll((nodes) => nodes.map((node) => {
        const shape = node.firstElementChild.getBoundingClientRect();
        const text = node.querySelector('text').getBoundingClientRect();
        return {
          shape: {
            left: shape.left, right: shape.right, top: shape.top, bottom: shape.bottom,
          },
          text: {
            left: text.left, right: text.right, top: text.top, bottom: text.bottom,
          },
        };
      }));
      for (const [index, { shape, text }] of boxes.entries()) {
        expect(text.left).toBeGreaterThanOrEqual(shape.left);
        expect(text.right).toBeLessThanOrEqual(shape.right);
        expect(text.top).toBeGreaterThanOrEqual(shape.top);
        expect(text.bottom).toBeLessThanOrEqual(shape.bottom);
        for (const other of boxes.slice(index + 1)) {
          const apart = shape.right <= other.shape.left || other.shape.right <= shape.left
            || shape.bottom <= other.shape.top || other.shape.bottom <= shape.top;
          expect(apart).toBe(true);
        }
      }
    }
  });

  test('on a phone the drawing shrinks to the screen, and the text stays', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 800 });
    await open(page);
    const width = await page.evaluate(() => document.documentElement.scrollWidth);
    expect(width).toBeLessThanOrEqual(390);
    await expect(page.locator('#order > details > summary')).toBeVisible();
  });

  test('hovering a step highlights its arrows and neighbours; the rest fades', async ({ page }) => {
    await open(page);
    await page.locator('#live .caelrik-diagram-node[data-step="stock"]').hover();
    await expect(page.locator('#live')).toHaveClass(/is-tracing/);
    await expect(page.locator('#live .caelrik-diagram-node[data-step="end"]')).toHaveCSS('opacity', '0.5');
    await expect(page.locator('#live .caelrik-diagram-node[data-step="ship"]')).toHaveCSS('opacity', '1');
    await page.mouse.move(0, 0);
    await expect(page.locator('#live')).not.toHaveClass(/is-tracing/);
  });

  test('the keyboard reaches each step in the text: focusing it highlights it in the drawing', async ({ page }) => {
    await open(page);
    await page.locator('#live > details > summary').click();
    const wait = page.locator('#live .caelrik-diagram-steps').getByRole('button', { name: 'Order from the supplier' });
    await wait.focus();
    await expect(page.locator('#live .caelrik-diagram-node[data-step="wait"]')).toHaveClass(/is-lit/);
    await page.keyboard.press('Enter');
    await expect(page.locator('#chosen')).toHaveText('Chosen: Order from the supplier');
  });

  test('clicking a step chooses it, or opens its link', async ({ page }) => {
    await open(page);
    await page.locator('#live .caelrik-diagram-node[data-step="ship"]').click();
    await expect(page.locator('#chosen')).toHaveText('Chosen: Ship it');
    await expect(page.locator('#live .caelrik-diagram-steps a', { hasText: 'Order paid' })).toHaveAttribute('href', '/orders/12');
    await page.locator('#live .caelrik-diagram-node[data-step="paid"]').click();
    await expect(page).toHaveURL(/\/orders\/12$/);
  });

  test('the state comes from the endpoint and from Caelrik.updateDiagram()', async ({ page }) => {
    await open(page);
    const name = (step) => `Order 12. The steps are written as text below. Current step: ${step}.`;
    // The endpoint answers {"current": "stock", "done": ["paid"]}, as PHP drew it.
    await expect(page.getByRole('img', { name: name('In stock?') })).toBeVisible();
    await expect(page.locator('#live .caelrik-diagram-node[data-step="paid"] .caelrik-diagram-mark')).toBeVisible();

    await page.evaluate(() => window.Caelrik.updateDiagram('live', { current: 'end', done: ['paid', 'stock', 'ship'] }));
    await expect(page.getByRole('img', { name: name('Delivered') })).toBeVisible();
    await expect(page.locator('#live .caelrik-diagram-mark')).toHaveCount(3);
    await expect(page.locator('#live li[aria-current="step"]')).toContainText('Delivered (End) (Current step)');
  });

  test('an endpoint answering HTML draws the diagram again, with its new steps', async ({ page }) => {
    await open(page);
    await expect(page.locator('#returns .caelrik-diagram-caption')).toHaveText('Delivery, with returns');
    await expect(page.locator('#returns .caelrik-diagram-node')).toHaveCount(3);
    await expect(page.getByRole('img', { name: 'Delivery, with returns. The steps are written as text below.' })).toBeVisible();
  });

  for (const mode of MODES) {
    test(`no axe-core violations (${mode}), with the steps open`, async ({ page }) => {
      await open(page, { mode });
      await page.locator('#signup > details > summary').click();
      await page.locator('#live > details > summary').click();
      expect(await axeViolations(page)).toEqual([]);
    });
  }
});
