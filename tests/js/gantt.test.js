import {
  arrowPath, formatDate, fromDay, initGantt, moveTask, toDay,
} from '../../resources/js/gantt.js';
import { readOptions } from '../../resources/js/core.js';
import { loadFixture } from './helpers.js';

const flush = async () => {
  for (let i = 0; i < 3; i += 1) {
    await new Promise((resolve) => { setTimeout(resolve, 0); });
  }
};
const reply = (status, body = {}) => ({
  ok: status >= 200 && status < 300,
  status,
  headers: { get: () => 'application/json' },
  json: async () => body,
});

describe('gantt dates', () => {
  test('days count from 1970 in UTC, both ways', () => {
    expect(toDay('1970-01-02')).toBe(1);
    expect(fromDay(toDay('2026-03-29'))).toBe('2026-03-29');
    expect(toDay('2026-11-03') - toDay('2026-11-02')).toBe(1);
  });

  test('dates are written as PHP date() writes them', () => {
    expect(formatDate('2026-11-02', 'M j, Y')).toBe('Nov 2, 2026');
    expect(formatDate('2026-11-02', 'D j')).toBe('Mon 2');
    expect(formatDate('2026-11-21', 'l jS F y')).toBe('Saturday 21st November 26');
    expect(formatDate('2026-11-12', 'jS')).toBe('12th');
    expect(formatDate('2026-01-05', 'd/m/Y N w n')).toBe('05/01/2026 1 1 1');
    expect(formatDate('2026-11-02', '\\Y\\e\\a\\r: Y')).toBe('Year: 2026');
  });

  test('a moved task keeps its length; an end never passes the other; all stay in the chart', () => {
    const task = { start: 5, end: 9 };
    expect(moveTask('move', task, 3, 30)).toEqual({ start: 8, end: 12 });
    expect(moveTask('move', task, -10, 30)).toEqual({ start: 0, end: 4 });
    expect(moveTask('move', task, 40, 30)).toEqual({ start: 25, end: 29 });
    expect(moveTask('start', task, -2, 30)).toEqual({ start: 3, end: 9 });
    expect(moveTask('start', task, 8, 30)).toEqual({ start: 9, end: 9 });
    expect(moveTask('end', task, -8, 30)).toEqual({ start: 5, end: 5 });
    expect(moveTask('end', task, 50, 30)).toEqual({ start: 5, end: 29 });
  });
});

describe('gantt changes', () => {
  let element;
  let fetch;
  let confirm;
  let api;

  const row = (id) => element.querySelector(`tbody tr[data-task="${id}"]`);
  const cells = (id) => [...row(id).querySelectorAll('td')].slice(0, 3).map((cell) => cell.textContent);
  const shape = (id, selector) => row(id).querySelector(selector);
  const said = async () => {
    await new Promise((resolve) => { setTimeout(resolve, 60); });
    return element.querySelector('[data-caelrik-gantt-status]').textContent;
  };
  // jsdom draws nothing: each row's SVG is as wide on screen as its width attribute.
  const pointer = (type, target, clientX) => {
    const event = new MouseEvent(type, { bubbles: true, cancelable: true, clientX, button: 0 });
    target.dispatchEvent(event);
  };
  const dragBy = (target, dx) => {
    pointer('pointerdown', target, 100);
    pointer('pointermove', document, 100 + dx);
    pointer('pointerup', document, 100 + dx);
  };

  beforeEach(() => {
    element = loadFixture('gantt-edit');
    element.querySelectorAll('.caelrik-gantt-row').forEach((svg) => {
      svg.getBoundingClientRect = () => ({
        left: 0, right: Number(svg.getAttribute('width')), width: Number(svg.getAttribute('width')), top: 0, height: 28,
      });
    });
    fetch = jest.fn(async () => reply(200));
    confirm = jest.fn(async () => true);
    api = initGantt(element, readOptions(element), { fetch, confirm });
  });

  afterEach(() => api.destroy());

  test('dragging a bar moves its task by whole days, and sends the change', async () => {
    dragBy(shape('design', '.caelrik-gantt-bar'), 33);
    expect(cells('design')).toEqual(['Nov 5, 2026', 'Nov 16, 2026', '50%']);
    expect(shape('design', '.caelrik-gantt-bar').getAttribute('x')).toBe('31');
    await flush();
    expect(fetch).toHaveBeenCalledTimes(1);
    const [url, request] = fetch.mock.calls[0];
    expect(url).toMatch(/\/tasks\/design$/);
    expect(request.method).toBe('POST');
    expect(request.headers['X-CSRF-TOKEN']).toBe('token-1');
    expect(Object.fromEntries(request.body)).toEqual({
      start: '2026-11-05', end: '2026-11-16', progress: '50', _method: 'PATCH', _token: 'token-1',
    });
    expect(await said()).toBe('Design: Nov 5, 2026 to Nov 16, 2026, 50% done.');
    expect(row('design').querySelector('form').elements.start.value).toBe('2026-11-05');

    // The done part is drawn over the bar: it is dragged as the bar.
    await flush();
    dragBy(shape('design', '.caelrik-gantt-done'), 10);
    expect(cells('design')[0]).toBe('Nov 6, 2026');
  });

  test('its ends change one date; the triangle changes the progress; a task without one gets one', async () => {
    dragBy(shape('build', '[data-edge="end"]'), 20);
    expect(cells('build')).toEqual(['Nov 16, 2026', 'Nov 29, 2026', '']);
    // A task being saved is not dragged again.
    expect(row('build').getAttribute('aria-busy')).toBe('true');
    await flush();
    dragBy(shape('build', '[data-edge="start"]'), -10);
    expect(cells('build')).toEqual(['Nov 15, 2026', 'Nov 29, 2026', '']);
    await flush();
    expect(await said()).toBe('Build <api>: Nov 15, 2026 to Nov 29, 2026.');

    // Design: days 0 to 11, so its bar runs from x 1 to 119; 60 is half of it.
    const triangle = shape('design', '[data-edge="progress"]');
    pointer('pointerdown', triangle, 60);
    pointer('pointermove', document, 31);
    pointer('pointerup', document, 31);
    expect(cells('design')[2]).toBe('25%');
    expect(Number(shape('design', '.caelrik-gantt-done').getAttribute('width'))).toBeCloseTo(29.5, 1);
    await flush();
    expect(Object.fromEntries(fetch.mock.calls.at(-1)[1].body).progress).toBe('25');
  });

  test('a milestone moves; Escape cancels a drag; a click without a move sends nothing', async () => {
    const diamond = shape('release', '.caelrik-gantt-milestone');
    dragBy(diamond, -40);
    expect(cells('release').slice(0, 2)).toEqual(['Nov 26, 2026', 'Nov 26, 2026']);
    await flush();
    expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toEqual({
      start: '2026-11-26', _method: 'PATCH', _token: 'token-1',
    });
    expect(await said()).toBe('Release: Nov 26, 2026.');

    const bar = shape('design', '.caelrik-gantt-bar');
    pointer('pointerdown', bar, 100);
    pointer('pointermove', document, 150);
    expect(cells('design')[0]).toBe('Nov 2, 2026');
    expect(bar.getAttribute('x')).toBe('51');
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    pointer('pointerup', document, 150);
    expect(bar.getAttribute('x')).toBe('1');
    dragBy(bar, 2);
    await flush();
    expect(fetch).toHaveBeenCalledTimes(1);
  });

  test('a refused change puts the task back, and says why', async () => {
    fetch.mockResolvedValueOnce(reply(422, { message: 'Design cannot start before research ends.' }));
    const changes = [];
    element.addEventListener('caelrik:taskchange', (event) => changes.push(event.detail));
    dragBy(shape('design', '.caelrik-gantt-bar'), 10);
    expect(cells('design')[0]).toBe('Nov 3, 2026');
    await flush();
    expect(cells('design')).toEqual(['Nov 2, 2026', 'Nov 13, 2026', '50%']);
    expect(shape('design', '.caelrik-gantt-bar').getAttribute('x')).toBe('1');
    expect(await said()).toBe('Design cannot start before research ends. Design could not be changed. It is back as it was.');
    expect(changes).toEqual([{
      id: 'design', name: 'Design', start: '2026-11-02', end: '2026-11-13', progress: 50, ok: false,
    }]);

    fetch.mockRejectedValueOnce(new Error('offline'));
    dragBy(shape('build', '.caelrik-gantt-bar'), 10);
    await flush();
    expect(cells('build')[0]).toBe('Nov 16, 2026');
    expect(row('build').hasAttribute('aria-busy')).toBe(false);
  });

  const submit = (form) => form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
  const names = () => [...element.querySelectorAll('tbody th')].map((cell) => cell.textContent);
  const depends = (id) => row(id).querySelectorAll('td')[3].textContent;

  test('the Change form renames a task, everywhere its name is written', async () => {
    const form = row('design').querySelector('form[data-task]');
    form.elements.name.value = '  Design v2 ';
    submit(form);
    expect(names()[0]).toBe('Design v2');
    expect(row('design').dataset.name).toBe('Design v2');
    expect(depends('build')).toBe('Design v2');
    expect(row('design').querySelector('.caelrik-gantt-change').textContent).toBe('Change Design v2');
    expect(row('design').querySelector('.caelrik-gantt-form-title').textContent).toBe('Change Design v2');
    await flush();
    expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toMatchObject({ name: 'Design v2', start: '2026-11-02' });
    expect(await said()).toBe('Design v2: Nov 2, 2026 to Nov 13, 2026, 50% done.');

    // A refused name comes back.
    fetch.mockResolvedValueOnce(reply(422, { message: 'That name is taken.' }));
    form.elements.name.value = 'Build';
    submit(form);
    await flush();
    expect(names()[0]).toBe('Design v2');
    expect(form.elements.name.value).toBe('Design v2');

    // An empty name is not sent.
    form.elements.name.value = ' ';
    submit(form);
    expect(fetch).toHaveBeenCalledTimes(2);
  });

  test('Delete asks first; the row goes, and the tasks that waited for it no longer do', async () => {
    const remove = row('design').querySelector('.caelrik-gantt-delete');
    confirm.mockResolvedValueOnce(false);
    submit(remove);
    await flush();
    expect(confirm).toHaveBeenCalledWith(expect.objectContaining({
      question: 'Delete Design? The tasks that wait for it will no longer depend on it.', danger: true,
    }));
    expect(fetch).not.toHaveBeenCalled();
    expect(row('design')).not.toBeNull();

    const deleted = [];
    element.addEventListener('caelrik:taskdelete', (event) => deleted.push(event.detail.id));
    submit(remove);
    await flush();
    const [url, request] = fetch.mock.calls[0];
    expect(url).toMatch(/\/tasks\/design$/);
    expect(Object.fromEntries(request.body)).toEqual({ _method: 'DELETE', _token: 'token-1' });
    expect(request.headers['X-CSRF-TOKEN']).toBe('token-1');
    expect(row('design')).toBeNull();
    expect(names()).toEqual(['Build <api>', 'Release']);
    expect(row('build').dataset.depends).toBeUndefined();
    expect(depends('build')).toBe('');
    expect(element.querySelector('.caelrik-gantt-link[data-from="design"]')).toBeNull();
    expect(document.activeElement).toBe(row('build').querySelector('.caelrik-gantt-change'));
    expect(await said()).toBe('Design deleted.');
    expect(deleted).toEqual(['design']);

    // A refused deletion keeps the task.
    fetch.mockResolvedValueOnce(reply(422, { message: 'Build has started.' }));
    submit(row('build').querySelector('.caelrik-gantt-delete'));
    await flush();
    expect(row('build')).not.toBeNull();
    expect(await said()).toBe('Build has started. Build <api> could not be deleted.');
  });

  test('Add a task adds the row the server names, made as PHP draws the others', async () => {
    fetch.mockResolvedValueOnce(reply(201, { id: 'qa' }));
    const form = element.querySelector('form[data-caelrik-gantt-add]');
    form.elements.name.value = 'Testing';
    form.elements.start.value = '2026-11-23';
    form.elements.end.value = '2026-11-27';
    form.elements.progress.value = '10';
    submit(form);
    await flush();
    const [url, request] = fetch.mock.calls[0];
    expect(url).toMatch(/\/tasks$/);
    expect(Object.fromEntries(request.body)).toEqual({
      _token: 'token-1', name: 'Testing', start: '2026-11-23', end: '2026-11-27', progress: '10',
    });
    expect(names()).toEqual(['Design', 'Build <api>', 'Release', 'Testing']);
    expect(cells('qa')).toEqual(['Nov 23, 2026', 'Nov 27, 2026', '10%']);
    expect(row('qa').querySelector('form[data-task="qa"]').getAttribute('action')).toBe('/tasks/qa');
    expect(row('qa').querySelector('[popover]').id).toBe('plan-change-qa');
    expect(row('qa').querySelector('.caelrik-gantt-change').getAttribute('popovertarget')).toBe('plan-change-qa');
    expect([row('qa'), ...row('qa').querySelectorAll('*')]
      .flatMap((node) => [...node.attributes].map((attribute) => attribute.value))
      .filter((value) => value.includes('__new__'))).toEqual([]);
    expect(shape('qa', '.caelrik-gantt-bar').getAttribute('x')).toBe('211');
    expect(document.activeElement).toBe(row('qa').querySelector('.caelrik-gantt-change'));
    expect(await said()).toBe('Testing added.');
    expect(form.elements.name.value).toBe('');

    // The new task changes as the others do.
    row('qa').querySelector('.caelrik-gantt-row').getBoundingClientRect = () => ({ left: 0, width: 350 });
    dragBy(shape('qa', '.caelrik-gantt-bar'), 10);
    expect(cells('qa')[0]).toBe('Nov 24, 2026');

    // A milestone; then an answer without an id adds nothing.
    await flush();
    fetch.mockResolvedValueOnce(reply(201, { id: 'go' }));
    form.elements.name.value = 'Go live';
    form.elements.start.value = '2026-12-02';
    form.elements.milestone.checked = true;
    submit(form);
    await flush();
    expect(row('go').classList.contains('is-milestone')).toBe(true);
    expect(cells('go')).toEqual(['Dec 2, 2026', 'Dec 2, 2026', 'Milestone']);

    fetch.mockResolvedValueOnce(reply(200, {}));
    form.elements.name.value = 'Nothing';
    submit(form);
    await flush();
    expect(names()).toHaveLength(5);
    expect(await said()).toBe('The task could not be added.');
  });

  test('a link is drawn from the circle after a bar onto another task, which then depends on it', async () => {
    const circle = shape('design', '[data-edge="link"]');
    pointer('pointerdown', circle, 100);
    pointer('pointermove', document, 300);
    expect(element.querySelector('.caelrik-gantt-arrows .caelrik-gantt-link-draft')).not.toBeNull();
    pointer('pointerup', shape('release', '.caelrik-gantt-milestone'), 300);
    expect(element.querySelector('.caelrik-gantt-link-draft')).toBeNull();
    expect(row('release').dataset.depends).toBe('build design');
    expect(depends('release')).toBe('Build <api>, Design');
    expect(element.querySelector('.caelrik-gantt-link[data-from="design"][data-to="release"]')).not.toBeNull();
    await flush();
    expect([...fetch.mock.calls[0][1].body.entries()].filter(([key]) => key === 'depends[]').map(([, value]) => value))
      .toEqual(['', 'build', 'design']);
    expect(await said()).toBe('Release now depends on Build <api>, Design.');

    // A loop is refused: Design would wait for Release, which waits for Design.
    pointer('pointerdown', shape('release', '[data-edge="link"]'), 100);
    pointer('pointerup', shape('design', '.caelrik-gantt-bar'), 50);
    expect(row('design').dataset.depends).toBeUndefined();
    expect(await said()).toBe('Design cannot depend on Release.');
    expect(fetch).toHaveBeenCalledTimes(1);
  });

  test("the Change form's Depends on adds and removes links without dragging", async () => {
    const form = row('build').querySelector('form[data-task]');
    form.querySelector('input[value="design"]').checked = false;
    submit(form);
    expect(row('build').dataset.depends).toBeUndefined();
    expect(depends('build')).toBe('');
    expect(element.querySelector('.caelrik-gantt-link[data-to="build"]')).toBeNull();
    await flush();
    expect([...fetch.mock.calls[0][1].body.entries()].filter(([key]) => key === 'depends[]').map(([, value]) => value))
      .toEqual(['']);
    expect(await said()).toBe('Build <api> depends on no task.');

    // A loop is refused here too: Design would wait for Release, which waits for Build.
    form.querySelector('input[value="design"]').checked = true;
    submit(form);
    await flush();
    const design = row('design').querySelector('form[data-task]');
    design.querySelector('input[value="release"]').checked = true;
    submit(design);
    expect(await said()).toBe('Design cannot depend on Release.');
    expect(fetch).toHaveBeenCalledTimes(2);
  });

  test('when a form opens it lists the tasks there are now', async () => {
    fetch.mockResolvedValueOnce(reply(201, { id: 'qa' }));
    const add = element.querySelector('form[data-caelrik-gantt-add]');
    add.elements.name.value = 'Testing';
    add.elements.start.value = '2026-11-23';
    add.elements.end.value = '2026-11-27';
    submit(add);
    await flush();
    const popover = row('design').querySelector('[popover]');
    popover.dispatchEvent(new Event('toggle'));
    expect([...popover.querySelectorAll('.caelrik-gantt-depends-list label')].map((label) => label.textContent))
      .toEqual(['Build <api>', 'Release', 'Testing']);
    expect(popover.querySelector('input[value="qa"]').id).toBe('plan-change-design-depends-qa');
  });

  test('the Change form sends the same change without dragging, and checks it first', async () => {
    const form = row('design').querySelector('form');
    form.elements.start.value = '2026-11-09';
    form.elements.end.value = '2026-11-20';
    form.elements.progress.value = '75';
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    expect(cells('design')).toEqual(['Nov 9, 2026', 'Nov 20, 2026', '75%']);
    expect(document.activeElement).toBe(row('design').querySelector('.caelrik-gantt-change'));
    await flush();
    expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toMatchObject({ start: '2026-11-09', end: '2026-11-20', progress: '75' });

    form.elements.end.value = '2026-11-01';
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    expect(await said()).toMatch(/^Enter a name, a start date/);
    expect(fetch).toHaveBeenCalledTimes(1);
  });
});

describe('gantt arrows', () => {
  test('a path goes right, then down, then right into the next bar', () => {
    const from = { left: 10, right: 100, top: 0, height: 20 };
    const to = { left: 140, right: 200, top: 40, height: 20 };
    expect(arrowPath(from, to)).toBe('M100 10H108V50H140');
  });

  test('when the next task starts before this one ends, the path goes around between the rows', () => {
    const from = { left: 10, right: 100, top: 0, height: 20 };
    const to = { left: 60, right: 200, top: 40, height: 20 };
    expect(arrowPath(from, to)).toBe('M100 10H108V30H52V50H60');
  });

  test('one decorative arrow per dependency, from the task to the task that waits for it', () => {
    const gantt = loadFixture('gantt');
    const api = initGantt(gantt);
    const overlay = gantt.querySelector('.caelrik-gantt-arrows');
    expect(overlay.getAttribute('aria-hidden')).toBe('true');
    expect(overlay.querySelector('marker').id).toBe('launch-arrow');
    const links = [...overlay.querySelectorAll('.caelrik-gantt-link')]
      .map((path) => `${path.dataset.from}>${path.dataset.to}`);
    expect(links).toEqual(['design>build', 'design>docs', 'build>release', 'docs>release']);
    expect(overlay.querySelector('.caelrik-gantt-link').getAttribute('marker-end')).toBe('url(#launch-arrow)');

    // Redrawing replaces the arrows.
    api.draw();
    expect(overlay.querySelectorAll('.caelrik-gantt-link')).toHaveLength(4);
    api.destroy();
  });

  test('nothing to do without a timeline', () => {
    document.body.innerHTML = '<div id="g"></div>';
    expect(initGantt(document.getElementById('g'))).toBeNull();
  });
});

describe('gantt summary tasks', () => {
  let element;
  let fetch;
  let api;

  const row = (id) => element.querySelector(`tbody tr[data-task="${id}"]`);
  const toggle = (id) => row(id).querySelector('.caelrik-gantt-toggle');
  const visible = () => [...element.querySelectorAll('tbody tr[data-task]')].filter((node) => !node.hidden)
    .map((node) => node.dataset.task);
  const cells = (id) => [...row(id).querySelectorAll('td')].slice(0, 3).map((cell) => cell.textContent);
  const submit = (form) => form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

  beforeEach(() => {
    element = loadFixture('gantt-summary');
    element.querySelectorAll('.caelrik-gantt-row').forEach((svg) => {
      svg.getBoundingClientRect = () => ({ left: 0, width: Number(svg.getAttribute('width')) });
    });
    fetch = jest.fn(async () => reply(200));
    api = initGantt(element, readOptions(element), { fetch, confirm: async () => true });
  });

  afterEach(() => api.destroy());

  test('summaries open and close their rows; a closed one inside an open one stays closed', () => {
    expect(toggle('p1').hidden).toBe(false);
    // The name is in the button, which it names.
    expect(toggle('build').textContent).toBe('Build');
    expect(row('build').querySelector('th').textContent).toBe('Build in Phase 1');
    expect(visible()).toEqual(['p1', 'design', 'build', 'release']);
    toggle('build').click();
    expect(toggle('build').getAttribute('aria-expanded')).toBe('true');
    expect(visible()).toEqual(['p1', 'design', 'build', 'api', 'ui', 'release']);
    toggle('build').click();
    toggle('p1').click();
    expect(visible()).toEqual(['p1', 'release']);
    toggle('p1').click();
    expect(visible()).toEqual(['p1', 'design', 'build', 'release']);
    // No arrow to or from a hidden row.
    expect(element.querySelector('.caelrik-gantt-link[data-from="api"]')).toBeNull();
    expect(element.querySelector('.caelrik-gantt-link[data-from="p1"][data-to="release"]')).not.toBeNull();
  });

  test('a changed task changes its summaries: their days and their progress', async () => {
    toggle('build').click();
    const form = row('api').querySelector('form[data-task]');
    form.elements.end.value = '2026-11-28';
    form.elements.progress.value = '100';
    submit(form);
    await flush();
    // Build: API (17 days, 100%) and UI (10 days, 0%): 63%, to Nov 28. Phase 1: with Design's 10 days at 100%.
    expect(cells('build')).toEqual(['Nov 12, 2026', 'Nov 28, 2026', '63%']);
    expect(cells('p1')).toEqual(['Nov 2, 2026', 'Nov 28, 2026', '73%']);
    expect(row('p1').querySelector('.caelrik-gantt-summary').getAttribute('width')).toBe('268');
  });

  test('a new task goes under its summary, which opens; a deleted one leaves it', async () => {
    fetch.mockResolvedValueOnce(reply(201, { id: 'tests' }));
    const add = element.querySelector('form[data-caelrik-gantt-add]');
    add.elements.name.value = 'Tests';
    add.elements.start.value = '2026-11-23';
    add.elements.end.value = '2026-12-04';
    add.elements.parent.value = 'build';
    submit(add);
    await flush();
    expect(visible()).toEqual(['p1', 'design', 'build', 'api', 'ui', 'tests', 'release']);
    expect(row('tests').dataset).toMatchObject({ parent: 'build', level: '3' });
    expect(row('tests').id).toBe('tree-row-tests');
    expect(row('tests').querySelector('th').textContent).toBe('Tests in Build');
    expect(toggle('build').getAttribute('aria-controls')).toBe('tree-row-api tree-row-ui tree-row-tests');
    expect(cells('build')[1]).toBe('Dec 4, 2026');
    expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toMatchObject({ name: 'Tests', parent: 'build' });

    submit(row('tests').querySelector('.caelrik-gantt-delete'));
    await flush();
    expect(row('tests')).toBeNull();
    expect(toggle('build').getAttribute('aria-controls')).toBe('tree-row-api tree-row-ui');
    expect(cells('build')[1]).toBe('Nov 25, 2026');
  });
});

describe('gantt views', () => {
  // An SVG as a list of shapes: name, class and attributes, numbers to 2 decimals (as PHP
  // writes them), in the order they are drawn.
  const shapes = (svg) => [svg, ...svg.querySelectorAll('*')].map((node) => [
    node.tagName.toLowerCase(),
    ...[...node.attributes].map((attribute) => `${attribute.name}=${attribute.value
      .replace(/-?\d+(\.\d+)?/g, (number) => String(Math.round(Number(number) * 100) / 100))}`).sort(),
    node.children.length === 0 ? node.textContent : '',
  ].join(' '));
  const drawing = (element) => [
    shapes(element.querySelector('.caelrik-gantt-scale')),
    ...[...element.querySelectorAll('tbody tr')].map((row) => shapes(row.querySelector('.caelrik-gantt-row'))),
  ];
  const php = (scale) => {
    const element = loadFixture(`gantt-views-${scale}`);
    const result = drawing(element);
    return result;
  };

  test.each(['day', 'month', 'year', 'week'])('the %s view is drawn as PHP draws it', (scale) => {
    const expected = php(scale);
    const element = loadFixture('gantt-views');
    const api = initGantt(element, readOptions(element));
    const group = element.querySelector('.caelrik-gantt-views');
    expect(group.hidden).toBe(false);
    const changes = [];
    element.addEventListener('caelrik:viewchange', (event) => changes.push(event.detail.scale));
    // From week, through another view, so the week view is drawn by the script too.
    group.querySelector(`[data-scale="${scale === 'week' ? 'year' : scale}"]`).click();
    if (scale === 'week') {
      group.querySelector('[data-scale="week"]').click();
    }
    expect(drawing(element)).toEqual(expected);
    expect(element.classList.contains(`caelrik-gantt-${scale}`)).toBe(true);
    expect(group.querySelector('[aria-pressed="true"]').dataset.scale).toBe(scale);
    expect(changes.at(-1)).toBe(scale);
    api.destroy();
  });

  test('the cells say the same in every view, and a view already shown is not drawn again', () => {
    const element = loadFixture('gantt-views');
    const api = initGantt(element, readOptions(element));
    const cells = () => [...element.querySelectorAll('tbody td')].map((cell) => cell.textContent);
    const before = cells();
    const changes = [];
    element.addEventListener('caelrik:viewchange', (event) => changes.push(event.detail.scale));
    element.querySelector('[data-scale="week"]').click();
    expect(changes).toEqual([]);
    element.querySelector('[data-scale="month"]').click();
    expect(cells()).toEqual(before);
    api.destroy();
  });
});

describe('gantt resources', () => {
  test('who works on a task changes in its form: its cell and the names after its bar follow', async () => {
    const element = loadFixture('gantt-people');
    element.querySelectorAll('.caelrik-gantt-row').forEach((svg) => {
      svg.getBoundingClientRect = () => ({ left: 0, width: Number(svg.getAttribute('width')) });
    });
    const fetch = jest.fn(async () => reply(200));
    const api = initGantt(element, readOptions(element), { fetch });
    const row = (id) => element.querySelector(`tbody tr[data-task="${id}"]`);
    const names = (id) => row(id).querySelector('.caelrik-gantt-resources');

    const form = row('build').querySelector('form[data-task]');
    form.elements.resources.value = 'Linus, , Ada, Linus';
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    expect(row('build').querySelector('.caelrik-gantt-resources-cell').textContent).toBe('Linus, Ada');
    // Build: days 14 to 25, its bar from x 141, 118 wide; its names 16 px after (its link circle).
    expect(names('build').textContent).toBe('Linus, Ada');
    expect(names('build').getAttribute('x')).toBe('275');
    expect(form.elements.resources.value).toBe('Linus, Ada');
    await flush();
    expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toMatchObject({ resources: 'Linus, Ada' });

    // The names follow a moved bar.
    const bar = row('design').querySelector('.caelrik-gantt-bar');
    bar.dispatchEvent(new MouseEvent('pointerdown', { bubbles: true, button: 0, clientX: 100 }));
    document.dispatchEvent(new MouseEvent('pointermove', { bubbles: true, clientX: 120 }));
    document.dispatchEvent(new MouseEvent('pointerup', { bubbles: true, clientX: 120 }));
    expect(names('design').getAttribute('x')).toBe('155');
    await flush();
    expect(Object.fromEntries(fetch.mock.calls[1][1].body).resources).toBeUndefined();

    // Its planned days stay; how late it is follows: planned to Nov 12, it now ends Nov 15.
    const late = row('design').querySelector('.caelrik-gantt-late');
    expect(late.textContent).toBe(', 3 days late');
    expect(row('design').querySelector('.caelrik-gantt-planned').getAttribute('x')).toBe('1');
    bar.dispatchEvent(new MouseEvent('pointerdown', { bubbles: true, button: 0, clientX: 100 }));
    document.dispatchEvent(new MouseEvent('pointermove', { bubbles: true, clientX: 70 }));
    document.dispatchEvent(new MouseEvent('pointerup', { bubbles: true, clientX: 70 }));
    // Back to the chart's first day, Nov 2 to Nov 13: one day after its plan.
    expect(late.textContent).toBe(', 1 day late');
    api.destroy();
  });
});
