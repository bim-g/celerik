import { enableAddRows, rowNode } from '../../resources/js/grid-add.js';
import { initGrid } from '../../resources/js/grid.js';
import { readOptions } from '../../resources/js/core.js';
import { loadFixture } from './helpers.js';

const flush = () => new Promise((resolve) => { setTimeout(resolve, 0); });

function answer(status, body) {
  return {
    ok: status >= 200 && status < 300,
    status,
    headers: { get: () => 'application/json' },
    json: async () => body,
  };
}

describe('grid new rows', () => {
  let table;
  let grid;

  beforeEach(() => {
    table = loadFixture('grid-add');
    grid = initGrid(table, readOptions(table));
    global.fetch = jest.fn();
  });

  afterEach(() => {
    grid.destroy();
    delete global.fetch;
  });

  const addButton = () => document.querySelector('[data-caelrik-grid-add="staff"]');
  const draft = () => table.querySelector('tr.caelrik-grid-new');
  const field = (name) => draft()?.querySelector(`[aria-label="${name} of the new row"]`);
  const button = (text) => [...draft().querySelectorAll('button')].find((candidate) => candidate.textContent === text);
  const message = (control) => document.getElementById(control.getAttribute('aria-describedby')).textContent;
  const key = (target, name) => target.dispatchEvent(new KeyboardEvent('keydown', { key: name, bubbles: true }));
  const names = () => [...table.tBodies[0].rows].map((row) => row.cells[1]?.textContent.trim());

  test('the Add row button shows once the grid runs', () => {
    expect(addButton().closest('.caelrik-grid-add-bar').hidden).toBe(false);
    expect(addButton().textContent).toBe('+ Add row');
  });

  test('it opens a row at the top, with a labelled field per editable column', () => {
    addButton().click();

    expect(table.tBodies[0].rows[0]).toBe(draft());
    expect(field('Name').tagName).toBe('INPUT');
    expect(field('Name').required).toBe(true);
    expect(field('Role').tagName).toBe('SELECT');
    expect(field('Salary').type).toBe('number');
    expect(field('Team')).toBeNull();
    expect(document.activeElement).toBe(field('Name'));
    // Save and Cancel go in the actions cell; the selection cell stays empty.
    expect(button('Save').closest('td')).toBe(draft().cells[draft().cells.length - 1]);
    expect(draft().cells[0].textContent).toBe('');
    expect(draft().cells).toHaveLength(table.tHead.rows[0].cells.length);

    addButton().click();
    expect(table.querySelectorAll('tr.caelrik-grid-new')).toHaveLength(1);
  });

  test('Escape and Cancel remove the row and return focus to the button', () => {
    addButton().click();
    key(field('Name'), 'Escape');
    expect(draft()).toBeNull();
    expect(document.activeElement).toBe(addButton());

    addButton().click();
    button('Cancel').click();
    expect(draft()).toBeNull();
    expect(fetch).not.toHaveBeenCalled();
  });

  test('values the editors refuse are not sent: each message is linked to its field', () => {
    addButton().click();
    field('Salary').value = '-5';
    key(field('Salary'), 'Enter');

    expect(fetch).not.toHaveBeenCalled();
    expect(field('Name').getAttribute('aria-invalid')).toBe('true');
    expect(message(field('Name'))).toBe('Enter a value.');
    expect(message(field('Salary'))).toBe('Enter 0 or more.');
    expect(document.activeElement).toBe(field('Name'));
  });

  test('Enter saves: the request, the new row with its buttons, the totals, the focus and the event', async () => {
    fetch.mockResolvedValue(answer(201, { data: { id: 9, name: 'Grace', role: 'dir', salary: 250, team: 'Labs' } }));
    const events = [];
    table.addEventListener('caelrik:add', (event) => events.push(event.detail));

    addButton().click();
    field('Name').value = '  Grace ';
    field('Role').value = 'dir';
    field('Salary').value = '250';
    key(field('Salary'), 'Enter');
    await flush();

    const [url, request] = fetch.mock.calls[0];
    expect(url).toBe(new URL('/staff', document.baseURI).href);
    expect(request.method).toBe('POST');
    expect(request.headers['X-CSRF-TOKEN']).toBe('t0k3n');
    expect(Object.fromEntries(request.body.entries())).toEqual({
      'values[name]': 'Grace', 'values[role]': 'dir', 'values[salary]': '250', _token: 't0k3n',
    });

    expect(draft()).toBeNull();
    expect(names()).toEqual(['Ada', 'Grace']);
    const row = table.tBodies[0].rows[1];
    expect(row.querySelector('[aria-label="Edit Role of Grace"]').closest('td').textContent).toBe('Director');
    expect(row.querySelector('[aria-label="Delete Grace"]')).not.toBeNull();
    expect(row.querySelector('input[data-caelrik-select]').value).toBe('9');
    expect(row.textContent).toContain('Labs');
    expect(table.tFoot.textContent.replace(/\s+/g, ' ').trim()).toBe('Total 350');
    expect(document.activeElement).toBe(addButton());
    expect(events).toEqual([expect.objectContaining({ ok: true, status: 201 })]);
    expect(grid.search('Grace').rows({ search: 'applied' }).count()).toBe(1);
  });

  test('without data in the answer, the row shows the values sent', async () => {
    fetch.mockResolvedValue(answer(200, {}));
    addButton().click();
    field('Name').value = 'Linus';
    button('Save').click();
    await flush();

    // Sorted by the hidden id, which this answer does not give: the new row comes first.
    expect(names()).toEqual(['Linus', 'Ada']);
  });

  test('refusals from the endpoint stay in the row, under their fields', async () => {
    fetch.mockResolvedValue(answer(422, {
      message: 'Taken.', errors: { name: ['This name is taken.'], 'values.salary': ['Too much.'] },
    }));
    const events = [];
    table.addEventListener('caelrik:add', (event) => events.push(event.detail));

    addButton().click();
    field('Name').value = 'Ada';
    field('Salary').value = '9000';
    button('Save').click();
    await flush();

    expect(draft()).not.toBeNull();
    expect(message(field('Name'))).toBe('This name is taken.');
    expect(message(field('Salary'))).toBe('Too much.');
    expect(document.activeElement).toBe(field('Name'));
    expect(events).toEqual([expect.objectContaining({ ok: false, status: 422 })]);
  });

  test('a failed request keeps the row, with a message', async () => {
    fetch.mockRejectedValue(new TypeError('offline'));
    addButton().click();
    field('Name').value = 'Linus';
    button('Save').click();
    await flush();

    expect(message(field('Name'))).toBe('The row was not added. Try again.');
    expect(field('Name').value).toBe('Linus');
    expect(table.tBodies[0].rows).toHaveLength(2);
  });

  test('the row stays at the top, with its values, when the table is sorted or searched', () => {
    addButton().click();
    field('Name').value = 'Typed';
    grid.order([2, 'desc']).draw();
    grid.search('nothing matches').draw();

    expect(table.tBodies[0].rows[0]).toBe(draft());
    expect(field('Name').value).toBe('Typed');
  });

  test('a hidden column has no cell in the new row', () => {
    addButton().click();
    grid.column('role:name').visible(false);

    expect(field('Role')).toBeNull();
    expect(draft().cells).toHaveLength(table.tHead.rows[0].cells.length);
  });
});

describe('grid new rows, server-side', () => {
  test('a server-side grid reloads its page after a save', async () => {
    const table = loadFixture('grid-add');
    const { add, ...options } = readOptions(table);
    const grid = initGrid(table, options);
    grid.ajax = { reload: jest.fn() };
    const send = jest.fn().mockResolvedValue(answer(201, { data: { id: 9 } }));
    enableAddRows(grid, table, { ...options, add, url: '/staff/data' }, { fetch: send });

    document.querySelector('[data-caelrik-grid-add="staff"]').click();
    table.querySelector('[aria-label="Name of the new row"]').value = 'Grace';
    table.querySelector('tr.caelrik-grid-new button').click();
    await flush();

    expect(send).toHaveBeenCalledTimes(1);
    expect(grid.ajax.reload).toHaveBeenCalledWith(null, false);
    expect(table.querySelector('tr.caelrik-grid-new')).toBeNull();
  });
});

test('rowNode writes the cells PHP writes, escaped', () => {
  const options = {
    columns: [
      { field: 'name', title: 'Name', editor: { type: 'text' } },
      { field: 'paid', title: 'Paid', filter: { type: 'boolean' } },
      { field: 'note', title: 'Note' },
    ],
    edit: { labels: { edit: 'Edit {column} of {row}', yes: 'Yes', no: 'No' } },
  };
  const row = rowNode({ name: '<b>Ada</b>', paid: true, note: '<i>x</i>' }, options);

  expect(row.cells[0].dataset.value).toBe('<b>Ada</b>');
  expect(row.cells[0].querySelector('.caelrik-grid-value').textContent).toBe('<b>Ada</b>');
  expect(row.cells[1].dataset.value).toBe('1');
  expect(row.cells[2].innerHTML).toBe('&lt;i&gt;x&lt;/i&gt;');
});
