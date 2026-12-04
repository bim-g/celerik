import { expect, test } from '@playwright/test';
import { axeViolations, MODES, openComponents } from './helpers.mjs';

// Each test edits a flow of its own, started again.
const open = async (page, flow, options = {}) => {
  await page.request.get(`/diagram-edit/${flow}/reset`);
  return openComponents(page, { path: `/diagram-edit/${flow}`, ...options });
};

const steps = (page) => page.locator('#flow .caelrik-diagram-steps > li');
const status = (page) => page.locator('#flow [data-caelrik-diagram-status]');

test.describe('diagram editing', () => {
  test('clicking a step opens its form; a change is saved, drawn again and said', async ({ page }) => {
    const errors = await open(page, 'change');
    await page.locator('#flow .caelrik-diagram-node[data-step="valid"]').click();
    const dialog = page.getByRole('dialog', { name: 'Change Is it valid?' });
    await expect(dialog).toBeVisible();
    await expect(dialog.getByLabel('Text')).toBeFocused();
    await dialog.getByLabel('Text').fill('Is the form valid?');
    await dialog.getByLabel('Label of the arrow to Account created').fill('Valid');
    await dialog.getByRole('button', { name: 'Save' }).click();

    await expect(status(page)).toHaveText('Is the form valid? changed.');
    await expect(dialog).toBeHidden();
    await expect(page.locator('#flow .caelrik-diagram-node[data-step="valid"]')).toContainText('Is the form valid?');
    await expect(page.locator('#flow .caelrik-diagram-edge-label', { hasText: 'Valid' })).toHaveCount(1);
    await expect(steps(page).filter({ hasText: 'Is the form valid?' })
      .getByRole('button', { name: 'Change Is the form valid?' })).toBeFocused();
    expect(errors).toEqual([]);
  });

  test('from the keyboard: a step is added after another, and linked', async ({ page }) => {
    await open(page, 'add');
    await page.getByRole('button', { name: 'Add a step' }).focus();
    await page.keyboard.press('Enter');
    const dialog = page.getByRole('dialog', { name: 'Add a step' });
    await dialog.getByLabel('Text').fill('Send an e-mail');
    await dialog.getByLabel('Comes after').selectOption({ label: 'Is it valid?' });
    await dialog.getByLabel('Label of that arrow').fill('Yes');
    await dialog.getByRole('checkbox', { name: 'Account created' }).check();
    await dialog.getByLabel('Text').press('Enter');

    await expect(status(page)).toHaveText('Send an e-mail added.');
    await expect(page.locator('#flow .caelrik-diagram-node')).toHaveCount(4);
    await expect(page.locator('#flow li[data-step="valid"]')).toContainText('Yes: Send an e-mail');
    await expect(page.locator('#flow li[data-step="step1"]')).toContainText('Next: Account created');
    await expect(page.getByRole('button', { name: 'Add a step' })).toBeFocused();
  });

  test('a refused change keeps its form open and says why', async ({ page }) => {
    await open(page, 'refused');
    await steps(page).filter({ hasText: 'Fill in the form' }).getByRole('button', { name: 'Change Fill in the form' }).click();
    const dialog = page.getByRole('dialog', { name: 'Change Fill in the form' });
    await dialog.getByLabel('Text').fill('Locked');
    await dialog.getByRole('button', { name: 'Save' }).click();
    await expect(status(page)).toHaveText('That step is locked. The diagram could not be changed.');
    await expect(dialog).toBeVisible();
  });

  test('a step is deleted after a confirmation, with its arrows', async ({ page }) => {
    await open(page, 'delete');
    await steps(page).filter({ hasText: 'Account created' }).getByRole('button', { name: 'Change Account created' }).click();
    await page.getByRole('dialog', { name: 'Change Account created' }).getByRole('button', { name: 'Delete Delete Account created' }).click();
    const confirm = page.getByRole('alertdialog', { name: 'Delete Account created? Its arrows are deleted too.' });
    await confirm.getByRole('button', { name: 'Cancel' }).click();
    await expect(page.locator('#flow .caelrik-diagram-node')).toHaveCount(3);

    await steps(page).filter({ hasText: 'Account created' }).getByRole('button', { name: 'Change Account created' }).click();
    await page.getByRole('dialog', { name: 'Change Account created' }).getByRole('button', { name: 'Delete Delete Account created' }).click();
    await page.getByRole('alertdialog').getByRole('button', { name: 'Delete' }).click();
    await expect(status(page)).toHaveText('Account created deleted.');
    await expect(page.locator('#flow .caelrik-diagram-node')).toHaveCount(2);
    await expect(page.locator('#flow .caelrik-diagram-edge-label', { hasText: 'Yes' })).toHaveCount(0);
  });

  test.describe('without JavaScript', () => {
    test.use({ javaScriptEnabled: false });

    test('the forms open and are sent as pages', async ({ page }) => {
      await page.request.get('/diagram-edit/nojs/reset');
      await page.goto('/diagram-edit/nojs');
      await steps(page).filter({ hasText: 'Fill in the form' }).getByRole('button', { name: 'Change Fill in the form' }).click();
      const dialog = page.getByRole('dialog', { name: 'Change Fill in the form' });
      await dialog.getByLabel('Text').fill('Fill in the sign-up form');
      await dialog.getByRole('button', { name: 'Save' }).click();
      await expect(page).toHaveURL(/\/diagram-edit\/nojs$/);
      await expect(page.locator('#flow .caelrik-diagram-node[data-step="form"]')).toContainText('Fill in the sign-up');
    });
  });

  for (const mode of MODES) {
    test(`no axe-core violations (${mode}), with a form open`, async ({ page }) => {
      await open(page, `axe-${mode}`, { mode });
      expect(await axeViolations(page)).toEqual([]);
      await page.locator('#flow .caelrik-diagram-node[data-step="valid"]').click();
      await expect(page.getByRole('dialog', { name: 'Change Is it valid?' })).toBeVisible();
      expect(await axeViolations(page)).toEqual([]);
    });
  }
});
