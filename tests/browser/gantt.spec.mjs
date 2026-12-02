import { expect, test } from '@playwright/test';
import { axeViolations, MODES, openComponents } from './helpers.mjs';

const open = (page, options = {}) => openComponents(page, { path: '/gantt', ...options });

test.describe('gantt', () => {
  test('a table named by its label, whose rows say what the bars show', async ({ page }) => {
    const errors = await open(page);
    expect(errors).toEqual([]);
    const table = page.getByRole('table', { name: 'Product launch' });
    await expect(page.getByRole('region', { name: 'Product launch' })).toBeVisible();
    const build = table.getByRole('row', { name: /^Build <api>/ });
    await expect(build.getByRole('cell')).toHaveText(['Nov 16, 2026', 'Dec 11, 2026', '40%', 'Design', '']);
    await expect(table.getByRole('row', { name: /^Release/ }).getByRole('cell').nth(2)).toHaveText('Milestone');
  });

  test('each bar lines up with its row and spans its days', async ({ page }) => {
    await open(page);
    for (const id of ['research', 'design', 'build', 'release']) {
      const row = await page.locator(`#launch tr[data-task="${id}"]`).boundingBox();
      const shape = await page.locator(`#launch .caelrik-gantt-row [data-task="${id}"]`).boundingBox();
      expect(shape.y).toBeGreaterThanOrEqual(row.y);
      expect(shape.y + shape.height).toBeLessThanOrEqual(row.y + row.height);
    }
    // Design: 12 days at 10 px a day, less its 1 px margins (and give or take its border).
    const width = (await page.locator('#launch .caelrik-gantt-bar[data-task="design"]').boundingBox()).width;
    expect(Math.abs(width - 118)).toBeLessThanOrEqual(2);
  });

  test('arrows go from the end of a task to the start of the tasks that wait for it', async ({ page }) => {
    await open(page);
    const links = page.locator('#launch .caelrik-gantt-link');
    await expect(links).toHaveCount(6);
    // The DOM's boxes: Playwright's own add strokes and markers differently for SVG shapes.
    const box = (selector) => page.locator(selector).evaluate((element) => {
      const { left, right } = element.getBoundingClientRect();
      return { left, right };
    });
    const link = await box('#launch .caelrik-gantt-link[data-from="design"][data-to="build"]');
    const design = await box('#launch .caelrik-gantt-bar[data-task="design"]');
    const build = await box('#launch .caelrik-gantt-bar[data-task="build"]');
    expect(link.left).toBeCloseTo(design.right, 0);
    expect(link.right).toBeCloseTo(build.left, 0);
  });

  test('on a phone the timeline scrolls sideways, the task names stay, and today is brought into view', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 800 });
    await open(page);
    const scroll = page.locator('#launch .caelrik-gantt-scroll');
    expect(await scroll.evaluate((element) => element.scrollLeft)).toBeGreaterThan(0);
    const box = await scroll.boundingBox();
    const today = await page.locator('#launch .caelrik-gantt-scale .caelrik-gantt-today').boundingBox();
    expect(today.x).toBeGreaterThan(box.x);
    expect(today.x).toBeLessThan(box.x + box.width);
    const name = await page.locator('#launch tbody .caelrik-gantt-name').first().boundingBox();
    expect(Math.round(name.x)).toBe(Math.round(box.x + 1));

    // The region scrolls from the keyboard.
    await scroll.focus();
    const before = await scroll.evaluate((element) => element.scrollLeft);
    await page.keyboard.press('ArrowLeft');
    await expect.poll(() => scroll.evaluate((element) => element.scrollLeft)).toBeLessThan(before);
  });

  for (const mode of MODES) {
    test(`no axe-core violations (${mode})`, async ({ page }) => {
      await open(page, { mode });
      expect(await axeViolations(page)).toEqual([]);
    });
  }
});

test.describe('gantt changes', () => {
  const table = (page) => page.getByRole('table', { name: 'Release plan' });
  const dates = (page, task) => table(page).getByRole('row', { name: new RegExp(`^${task}`) }).getByRole('cell');
  const status = (page) => page.locator('#plan [data-caelrik-gantt-status]');
  // Drags from the middle of a shape (or its left edge plus `at`) by dx pixels.
  const drag = async (page, selector, dx, at = null) => {
    // The mouse works in the window: the chart is further down the page.
    await page.locator(selector).scrollIntoViewIfNeeded();
    const box = await page.locator(selector).boundingBox();
    const x = at === null ? box.x + box.width / 2 : box.x + at;
    const y = box.y + box.height / 2;
    await page.mouse.move(x, y);
    await page.mouse.down();
    await page.mouse.move(x + dx / 2, y, { steps: 3 });
    await page.mouse.move(x + dx, y, { steps: 3 });
    await page.mouse.up();
  };

  test('dragging a bar moves its task by whole days, sends it, and the arrows follow', async ({ page }) => {
    expect(await open(page)).toEqual([]);
    await expect(page.locator('#plan .caelrik-gantt-help')).toContainText('Drag a bar to move its task');
    const link = page.locator('#plan .caelrik-gantt-link[data-from="design"][data-to="build"]');
    const before = await link.getAttribute('d');
    const saved = page.waitForResponse((response) => response.url().endsWith('/gantt/tasks/design'));

    // Week scale: 10 px a day; 31 px is 3 days.
    await drag(page, '#plan .caelrik-gantt-bar[data-task="design"]', 31);
    expect((await saved).status()).toBe(200);
    await expect(dates(page, 'Design').nth(0)).toHaveText('Nov 5, 2026');
    await expect(dates(page, 'Design').nth(1)).toHaveText('Nov 16, 2026');
    await expect(status(page)).toHaveText('Design: Nov 5, 2026 to Nov 16, 2026, 50% done.');
    expect(await link.getAttribute('d')).not.toBe(before);
  });

  test('an end changes one date, the triangle the progress', async ({ page }) => {
    await open(page);
    await drag(page, '#plan .caelrik-gantt-row:has([data-task="build"]) [data-edge="end"]', 20);
    await expect(dates(page, 'Build').nth(1)).toHaveText('Nov 29, 2026');
    await expect(status(page)).toHaveText('Build: Nov 16, 2026 to Nov 29, 2026.');

    // Design's bar is 118 px: from its start to a quarter of it.
    await drag(page, '#plan .caelrik-gantt-row:has([data-task="design"]) [data-edge="progress"]', -30);
    await expect(dates(page, 'Design').nth(2)).toHaveText('25%');
  });

  test('the Change form does the same from the keyboard, and gives the focus back', async ({ page }) => {
    await open(page);
    const button = page.getByRole('button', { name: 'Change Build' });
    await button.focus();
    await page.keyboard.press('Enter');
    const dialog = page.getByRole('dialog', { name: 'Change Build' });
    await expect(dialog).toBeVisible();
    await dialog.getByLabel('Start').fill('2026-11-18');
    await dialog.getByLabel('End').fill('2026-11-30');
    await dialog.getByLabel('Progress').fill('20');
    await dialog.getByLabel('Progress').press('Enter');
    await expect(dialog).toBeHidden();
    await expect(button).toBeFocused();
    await expect(dates(page, 'Build').nth(0)).toHaveText('Nov 18, 2026');
    await expect(dates(page, 'Build').nth(1)).toHaveText('Nov 30, 2026');
    await expect(dates(page, 'Build').nth(2)).toHaveText('20%');
    await expect(status(page)).toHaveText('Build: Nov 18, 2026 to Nov 30, 2026, 20% done.');
  });

  test('a refused change puts the task back, and says why', async ({ page }) => {
    await open(page);
    await page.getByRole('button', { name: 'Change Testing' }).click();
    const dialog = page.getByRole('dialog', { name: 'Change Testing' });
    await dialog.getByLabel('Start').fill('2026-11-30');
    await dialog.getByRole('button', { name: 'Save' }).click();
    await expect(status(page)).toHaveText(
      'Testing cannot start before December. Testing could not be changed. It is back as it was.',
    );
    await expect(dates(page, 'Testing').nth(0)).toHaveText('Dec 7, 2026');
  });

  test('without JavaScript the Change form is sent as a page', async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto('/gantt');
    await page.getByRole('button', { name: 'Change Design' }).click();
    const dialog = page.getByRole('dialog', { name: 'Change Design' });
    await dialog.getByLabel('Start').fill('2026-11-09');
    await dialog.getByLabel('End').fill('2026-11-20');
    await dialog.getByRole('button', { name: 'Save' }).click();
    await expect(page).toHaveURL(/\/gantt\?changed=design-2026-11-09$/);
    await context.close();
  });

  test('Add a task adds a row from the keyboard, which then changes as the others', async ({ page }) => {
    await open(page);
    const add = page.getByRole('button', { name: 'Add a task' });
    await add.focus();
    await page.keyboard.press('Enter');
    const dialog = page.getByRole('dialog', { name: 'Add a task' });
    await dialog.getByLabel('Name').fill('Write the docs');
    await dialog.getByLabel('Start').fill('2026-11-23');
    await dialog.getByLabel('End').fill('2026-11-27');
    await dialog.getByLabel('Name').press('Enter');
    await expect(dialog).toBeHidden();
    const row = table(page).getByRole('row', { name: /^Write the docs/ });
    await expect(row.getByRole('cell').nth(0)).toHaveText('Nov 23, 2026');
    await expect(page.getByRole('button', { name: 'Change Write the docs' })).toBeFocused();
    await expect(status(page)).toHaveText('Write the docs added.');

    await drag(page, '#plan .caelrik-gantt-bar[data-task="write-the-docs"]', 21);
    await expect(row.getByRole('cell').nth(0)).toHaveText('Nov 25, 2026');
    await expect(status(page)).toHaveText('Write the docs: Nov 25, 2026 to Nov 29, 2026.');

    // A refused new task is not added, and its form stays open.
    await add.click();
    await dialog.getByLabel('Name').fill('Nope');
    await dialog.getByRole('button', { name: 'Add', exact: true }).click();
    await expect(status(page)).toHaveText('There is already a task named Nope. The task could not be added.');
    await expect(dialog).toBeVisible();
  });

  test('the Change form renames a task, and the tasks that wait for it say so', async ({ page }) => {
    await open(page);
    await page.getByRole('button', { name: 'Change Build' }).click();
    const dialog = page.getByRole('dialog', { name: 'Change Build' });
    await dialog.getByLabel('Name').fill('Build the API');
    await dialog.getByRole('button', { name: 'Save' }).click();
    await expect(table(page).getByRole('rowheader', { name: 'Build the API' })).toBeVisible();
    await expect(dates(page, 'Testing').nth(3)).toHaveText('Build the API');
    await expect(page.getByRole('button', { name: 'Change Build the API' })).toBeFocused();
  });

  test('Delete asks first, then the row goes and Release no longer waits for it', async ({ page }) => {
    await open(page);
    await page.getByRole('button', { name: 'Change Testing' }).click();
    await page.getByRole('button', { name: 'Delete Delete Testing' }).click();
    const confirm = page.getByRole('alertdialog');
    await expect(confirm).toContainText('Delete Testing? The tasks that wait for it will no longer depend on it.');
    await confirm.getByRole('button', { name: 'Delete' }).click();
    await expect(table(page).getByRole('row', { name: /^Testing/ })).toHaveCount(0);
    await expect(dates(page, 'Release').nth(3)).toHaveText('');
    await expect(page.getByRole('button', { name: 'Change Release' })).toBeFocused();
    await expect(status(page)).toHaveText('Testing deleted.');

    // A refused deletion keeps the task.
    await page.getByRole('button', { name: 'Change Release' }).click();
    await page.getByRole('button', { name: 'Delete Delete Release' }).click();
    await page.getByRole('alertdialog').getByRole('button', { name: 'Delete' }).click();
    await expect(status(page)).toHaveText('The release date is fixed. Release could not be deleted.');
    await expect(table(page).getByRole('row', { name: /^Release/ })).toHaveCount(1);
  });

  test('without JavaScript a task is added and deleted as a page', async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto('/gantt');
    await page.getByRole('button', { name: 'Add a task' }).click();
    const dialog = page.getByRole('dialog', { name: 'Add a task' });
    await dialog.getByLabel('Name').fill('Launch party');
    await dialog.getByLabel('Milestone').check();
    await dialog.getByRole('button', { name: 'Add', exact: true }).click();
    await expect(page).toHaveURL(/\/gantt\?added=launch-party$/);

    await page.getByRole('button', { name: 'Change Testing' }).click();
    await page.getByRole('button', { name: 'Delete Delete Testing' }).click();
    await expect(page).toHaveURL(/\/gantt\?deleted=qa$/);
    await context.close();
  });

  for (const mode of MODES) {
    test(`no axe-core violations with the Add form, then the confirmation, open (${mode})`, async ({ page }) => {
      await open(page, { mode });
      await page.getByRole('button', { name: 'Add a task' }).click();
      await expect(page.getByRole('dialog', { name: 'Add a task' })).toBeVisible();
      expect(await axeViolations(page, { include: 'body' })).toEqual([]);
      await page.keyboard.press('Escape');
      await page.getByRole('button', { name: 'Change Design' }).click();
      await page.getByRole('button', { name: 'Delete Delete Design' }).click();
      await expect(page.getByRole('alertdialog')).toBeVisible();
      expect(await axeViolations(page, { include: 'body' })).toEqual([]);
    });
  }

  for (const mode of MODES) {
    test(`no axe-core violations with the Change form open (${mode})`, async ({ page }) => {
      await open(page, { mode });
      await page.getByRole('button', { name: 'Change Design' }).click();
      await expect(page.getByRole('dialog', { name: 'Change Design' })).toBeVisible();
      expect(await axeViolations(page, { include: 'body' })).toEqual([]);
    });
  }
});

test.describe('gantt summary tasks', () => {
  test('a summary opens and closes its rows from the keyboard, and the arrows follow', async ({ page }) => {
    expect(await open(page)).toEqual([]);
    const table = page.getByRole('table', { name: 'Phases' });
    // The summary's name is its button's.
    const building = table.getByRole('button', { name: 'Building' });
    await expect(table.getByRole('rowheader', { name: 'Building in Phase 1' })).toBeVisible();
    await expect(building).toHaveAttribute('aria-expanded', 'false');
    await expect(table.getByRole('row', { name: /^Endpoints/ })).toBeHidden();
    // A task says which summary it is in; a summary's dates and progress are its tasks'.
    await expect(table.getByRole('rowheader', { name: 'Wireframes in Phase 1' })).toBeVisible();
    await expect(page.locator('#phases tr[data-task="p1"] td').nth(2)).toHaveText('50%');

    await building.focus();
    await page.keyboard.press('Enter');
    await expect(building).toHaveAttribute('aria-expanded', 'true');
    await expect(table.getByRole('rowheader', { name: 'Endpoints in Building' })).toBeVisible();
    await expect(page.locator('#phases .caelrik-gantt-link[data-from="p1-api"]')).toHaveCount(1);

    await table.getByRole('button', { name: 'Phase 1', exact: true }).click();
    await expect(table.getByRole('row', { name: /^Wireframes/ })).toBeHidden();
    await expect(table.getByRole('row', { name: /^Endpoints/ })).toBeHidden();
    await expect(page.locator('#phases .caelrik-gantt-link[data-from="p1-api"]')).toHaveCount(0);
    await expect(page.locator('#phases .caelrik-gantt-link[data-from="p1"]')).toHaveCount(1);
  });

  test('without JavaScript every row is shown, without buttons', async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto('/gantt');
    await expect(page.getByRole('table', { name: 'Phases' }).getByRole('row', { name: /^Endpoints/ })).toBeVisible();
    await expect(page.getByRole('table', { name: 'Phases' }).getByRole('button')).toHaveCount(0);
    await context.close();
  });

  for (const mode of MODES) {
    test(`no axe-core violations with the summaries open (${mode})`, async ({ page }) => {
      await open(page, { mode });
      await page.getByRole('table', { name: 'Phases' }).getByRole('button', { name: 'Building' }).click();
      expect(await axeViolations(page, { include: '#phases' })).toEqual([]);
    });
  }
});

test.describe('gantt views', () => {
  const width = (page, selector) => page.locator(selector).evaluate((element) => element.getBoundingClientRect().width);

  test('a view draws the timeline again: the bars, the scale and the arrows', async ({ page }) => {
    expect(await open(page)).toEqual([]);
    const views = page.getByRole('group', { name: 'View' });
    await expect(views.getByRole('button', { name: 'Week' })).toHaveAttribute('aria-pressed', 'true');

    await views.getByRole('button', { name: 'Month' }).click();
    await expect(views.getByRole('button', { name: 'Month' })).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('#plan')).toHaveClass(/caelrik-gantt-month/);
    // Design: 12 days at 3 px a day, less its margins.
    expect(Math.round(await width(page, '#plan .caelrik-gantt-bar[data-task="design"]'))).toBe(34);
    await expect(page.locator('#plan .caelrik-gantt-scale text', { hasText: 'Dec' })).toHaveCount(1);
    await expect(page.locator('#plan .caelrik-gantt-link')).toHaveCount(3);
    const link = await page.locator('#plan .caelrik-gantt-link[data-from="design"]').evaluate((path) => path.getBoundingClientRect().left);
    const design = await page.locator('#plan .caelrik-gantt-bar[data-task="design"]').evaluate((bar) => bar.getBoundingClientRect().right);
    expect(link).toBeCloseTo(design, 0);
  });

  test('in the day view a bar moves by 28 px a day', async ({ page }) => {
    await open(page);
    await page.getByRole('group', { name: 'View' }).getByRole('button', { name: 'Day' }).click();
    const bar = page.locator('#plan .caelrik-gantt-bar[data-task="build"]');
    await bar.scrollIntoViewIfNeeded();
    const box = await bar.boundingBox();
    await page.mouse.move(box.x + 30, box.y + box.height / 2);
    await page.mouse.down();
    await page.mouse.move(box.x + 30 + 57, box.y + box.height / 2, { steps: 4 });
    await page.mouse.up();
    await expect(page.locator('#plan tr[data-task="build"] td').nth(0)).toHaveText('Nov 18, 2026');
  });

  for (const mode of MODES) {
    test(`no axe-core violations in the year view (${mode})`, async ({ page }) => {
      await open(page, { mode });
      await page.getByRole('group', { name: 'View' }).getByRole('button', { name: 'Year' }).click();
      expect(await axeViolations(page, { include: '#plan' })).toEqual([]);
    });
  }
});

test.describe('gantt dependencies', () => {
  const status = (page) => page.locator('#plan [data-caelrik-gantt-status]');

  test('a link is drawn from the circle after a bar onto another task', async ({ page }) => {
    expect(await open(page)).toEqual([]);
    const circle = page.locator('#plan tr[data-task="design"] [data-edge="link"]');
    await circle.scrollIntoViewIfNeeded();
    const from = await circle.boundingBox();
    const to = await page.locator('#plan .caelrik-gantt-bar[data-task="qa"]').boundingBox();
    await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
    await page.mouse.down();
    await page.mouse.move(to.x + 10, to.y + to.height / 2, { steps: 6 });
    await expect(page.locator('#plan .caelrik-gantt-link-draft')).toHaveCount(1);
    await page.mouse.up();
    await expect(page.locator('#plan .caelrik-gantt-link-draft')).toHaveCount(0);
    await expect(page.locator('#plan .caelrik-gantt-link[data-from="design"][data-to="qa"]')).toHaveCount(1);
    await expect(page.locator('#plan tr[data-task="qa"] td').nth(3)).toHaveText('Build, Design');
    await expect(status(page)).toHaveText('Testing now depends on Build, Design.');
  });

  test("the Change form's Depends on removes a link from the keyboard", async ({ page }) => {
    await open(page);
    await page.getByRole('button', { name: 'Change Release' }).click();
    const dialog = page.getByRole('dialog', { name: 'Change Release' });
    const group = dialog.getByRole('group', { name: 'Depends on' });
    await expect(group.getByRole('checkbox', { name: 'Testing' })).toBeChecked();
    // Every task it may depend on is shown, under the legend, at its width (not squeezed).
    for (const name of ['Design', 'Build', 'Testing']) {
      await expect(group.getByRole('checkbox', { name })).toBeVisible();
      await expect(group.getByText(name, { exact: true })).toBeVisible();
    }
    const list = await dialog.locator('.caelrik-gantt-depends-list').boundingBox();
    const legend = await dialog.locator('.caelrik-gantt-depends legend').boundingBox();
    expect(list.width).toBeGreaterThan(legend.width - 2);
    expect(list.y).toBeGreaterThanOrEqual(legend.y + legend.height);
    await group.getByRole('checkbox', { name: 'Testing' }).focus();
    await page.keyboard.press('Space');
    await dialog.getByRole('button', { name: 'Save' }).click();
    await expect(page.locator('#plan .caelrik-gantt-link[data-to="release"]')).toHaveCount(0);
    await expect(status(page)).toHaveText('Release depends on no task.');
  });
});

test.describe('gantt resources and planned days', () => {
  test('who works on a task and its planned days are in its row, and drawn', async ({ page }) => {
    expect(await open(page)).toEqual([]);
    const table = page.getByRole('table', { name: 'Phases' });
    await expect(table.getByRole('columnheader', { name: 'Resources' })).toBeVisible();
    await expect(table.getByRole('columnheader', { name: 'Planned' })).toBeVisible();
    const row = page.locator('#phases tr[data-task="p1-design"]');
    await expect(row.locator('.caelrik-gantt-resources-cell')).toHaveText('Ada, Grace');
    await expect(row.locator('.caelrik-gantt-planned-cell')).toHaveText('Nov 2, 2026 to Nov 9, 2026, 2 days late');
    await expect(row.locator('text.caelrik-gantt-resources')).toHaveText('Ada, Grace');
    // The planned bar is under the task's own, and ends 2 days before it.
    const box = (selector) => row.locator(selector).evaluate((shape) => {
      const { left, right, top } = shape.getBoundingClientRect();
      return { left, right, top };
    });
    const bar = await box('.caelrik-gantt-bar');
    const planned = await box('.caelrik-gantt-planned');
    expect(planned.left).toBeCloseTo(bar.left, 0);
    expect(bar.right - planned.right).toBeCloseTo(20, 0);
    expect(planned.top).toBeGreaterThan(bar.top);
  });
});
