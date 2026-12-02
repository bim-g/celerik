// Gantt chart (PHP: Components\Gantt). The table and its bars are drawn by PHP; this adds:
// - arrows from each task to the tasks that depend on it (data-depends on a row), in an SVG
//   laid over the timeline, sized by attributes (no inline styles) and redrawn when the chart
//   changes size. They are decorative: the "Depends on" column says the same.
// - a first scroll that brings today's line into view when it is beyond the right edge.
// - summary tasks' buttons (aria-expanded, aria-controls: their rows), which close and open
//   their rows; a summary closed inside an open one keeps its own rows closed.
// - with Gantt::updateUrl() (options.dayWidth): changing tasks. A bar is dragged by whole
//   days to move its task, its ends to change its dates, the triangle under it to change its
//   progress (Escape cancels); each task's Change form does the same without dragging. The
//   row's cells, its bar and the arrows follow, the change is sent to the task's form action,
//   and the result is announced; a refused change puts the task back. The form also renames
//   the task; with Gantt::deleteUrl() it deletes it (after a confirmation), and with
//   Gantt::createUrl() the Add a task form adds one: the server answers with its id, and the
//   row is made from the <template> PHP drew.

import { confirmAction } from './action.js';

const SVG = 'http://www.w3.org/2000/svg';
const GAP = 8;
const DAY = 86_400_000;
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October',
  'November', 'December'];
const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// "2026-11-02" <-> a number of days since 1970-01-01 (UTC: no daylight saving surprises).
export const toDay = (value) => {
  const [year, month, day] = value.split('-').map(Number);
  return Math.round(Date.UTC(year, month - 1, day) / DAY);
};
export const fromDay = (day) => new Date(day * DAY).toISOString().slice(0, 10);

// A Y-m-d date written as PHP's date() writes it, for the letters of a date: d j D l N w S
// F M m n Y y (in English, as PHP). A backslash keeps the next character; others are kept.
export function formatDate(value, format) {
  const date = new Date(toDay(value) * DAY);
  const day = date.getUTCDate();
  const weekday = date.getUTCDay();
  const month = date.getUTCMonth();
  const year = date.getUTCFullYear();
  const pad = (number) => String(number).padStart(2, '0');
  const suffix = day % 100 >= 11 && day % 100 <= 13 ? 'th' : ({ 1: 'st', 2: 'nd', 3: 'rd' }[day % 10] ?? 'th');
  const letters = {
    d: pad(day),
    j: String(day),
    D: WEEKDAYS[weekday].slice(0, 3),
    l: WEEKDAYS[weekday],
    N: String(weekday === 0 ? 7 : weekday),
    w: String(weekday),
    S: suffix,
    F: MONTHS[month],
    M: MONTHS[month].slice(0, 3),
    m: pad(month + 1),
    n: String(month + 1),
    Y: String(year),
    y: pad(year % 100),
  };
  let text = '';
  for (let index = 0; index < format.length; index += 1) {
    const letter = format[index];
    if (letter === '\\') {
      index += 1;
      text += format[index] ?? '';
    } else {
      text += letters[letter] ?? letter;
    }
  }
  return text;
}

// A task's days after a drag of `delta` days: moved (same length), or one end changed; always
// within the chart's days (0 to days - 1), the end never before the start.
export function moveTask(mode, task, delta, days) {
  let { start, end } = task;
  if (mode === 'move') {
    const length = end - start;
    start = Math.min(Math.max(start + delta, 0), days - 1 - length);
    end = start + length;
  } else if (mode === 'start') {
    start = Math.min(Math.max(start + delta, 0), end);
  } else if (mode === 'end') {
    end = Math.max(Math.min(end + delta, days - 1), start);
  }
  return { start, end };
}

const fill = (template, values) => template.replace(/\{(\w+)\}/g, (match, key) => values[key] ?? match);

const svgElement = (name, attributes = {}) => {
  const element = document.createElementNS(SVG, name);
  Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, String(value)));
  return element;
};

// The path from the end of one bar to the start of another: right, down (or up), right.
export function arrowPath(from, to) {
  const startX = from.right;
  const startY = from.top + from.height / 2;
  const endX = to.left;
  const endY = to.top + to.height / 2;
  if (endX - startX >= GAP * 2) {
    const turn = startX + GAP;
    return `M${startX} ${startY}H${turn}V${endY}H${endX}`;
  }
  // The next task starts before this one ends: go around, between the two rows.
  const middle = startY + (endY - startY) / 2;
  return `M${startX} ${startY}H${startX + GAP}V${middle}H${endX - GAP}V${endY}H${endX}`;
}

// deps.fetch: for tests.
export function initGantt(element, options = {}, deps = {}) {
  const canvas = element.querySelector('.caelrik-gantt-canvas');
  const scroll = element.querySelector('.caelrik-gantt-scroll');
  if (!canvas || !scroll) {
    return null;
  }
  const overlay = svgElement('svg', { class: 'caelrik-gantt-arrows', 'aria-hidden': 'true', focusable: 'false' });
  const markerId = `${element.id}-arrow`;
  const defs = svgElement('defs');
  const marker = svgElement('marker', {
    id: markerId, viewBox: '0 0 8 8', refX: 7, refY: 4, markerWidth: 8, markerHeight: 8, orient: 'auto-start-reverse',
  });
  marker.append(svgElement('path', { d: 'M0 0L8 4L0 8z', class: 'caelrik-gantt-arrowhead' }));
  defs.append(marker);
  overlay.append(defs);
  canvas.append(overlay);

  const draw = () => {
    const shapes = new Map([...canvas.querySelectorAll('.caelrik-gantt-row [data-task]')]
      .map((shape) => [shape.dataset.task, shape]));
    const shapeOf = (id) => shapes.get(id);
    const box = canvas.getBoundingClientRect();
    overlay.setAttribute('width', String(Math.round(box.width)));
    overlay.setAttribute('height', String(Math.round(box.height)));
    overlay.setAttribute('viewBox', `0 0 ${Math.round(box.width)} ${Math.round(box.height)}`);
    overlay.querySelectorAll('.caelrik-gantt-link').forEach((path) => path.remove());
    const relative = (rect) => ({
      left: rect.left - box.left,
      right: rect.right - box.left,
      top: rect.top - box.top,
      height: rect.height,
    });
    for (const row of canvas.querySelectorAll('tr[data-depends]')) {
      const target = shapeOf(row.dataset.task);
      for (const id of row.dataset.depends.split(' ')) {
        const source = shapeOf(id);
        // A task in a closed summary has no arrow.
        if (source && target && !row.hidden && !source.closest('tr').hidden) {
          overlay.append(svgElement('path', {
            class: 'caelrik-gantt-link',
            d: arrowPath(relative(source.getBoundingClientRect()), relative(target.getBoundingClientRect())),
            'marker-end': `url(#${markerId})`,
            'data-from': id,
            'data-to': row.dataset.task,
          }));
        }
      }
    }
  };

  // Today's line out of view on the right: scroll it to a little after the task names.
  const today = canvas.querySelector('.caelrik-gantt-scale .caelrik-gantt-today');
  if (today) {
    const view = scroll.getBoundingClientRect();
    const line = today.getBoundingClientRect().left;
    if (line > view.left + scroll.clientWidth - GAP) {
      const names = canvas.querySelector('tbody .caelrik-gantt-name')?.getBoundingClientRect().width ?? 0;
      scroll.scrollLeft += line - view.left - names - 48;
    }
  }

  const stopToggles = initToggles(canvas, draw);
  draw();
  let observer = null;
  if (typeof ResizeObserver === 'function') {
    observer = new ResizeObserver(() => draw());
    observer.observe(canvas);
  }
  const stopEditing = options.dayWidth && element.classList.contains('caelrik-gantt-editable')
    ? initEditing(element, canvas, options, deps, draw)
    : () => {};
  return {
    draw,
    destroy: () => {
      observer?.disconnect();
      stopToggles();
      stopEditing();
    },
  };
}

// The rows under a summary, at any level.
const descendants = (canvas, id) => {
  const rows = [...canvas.querySelectorAll('tbody tr[data-task]')];
  const found = [];
  const visit = (parent) => {
    for (const row of rows) {
      if (row.dataset.parent === parent) {
        found.push(row);
        visit(row.dataset.task);
      }
    }
  };
  visit(id);
  return found;
};

// Shows a summary's rows when it and every summary above them is open.
export function showRows(canvas) {
  const rows = new Map([...canvas.querySelectorAll('tbody tr[data-task]')].map((row) => [row.dataset.task, row]));
  const open = (row) => row.querySelector('.caelrik-gantt-toggle')?.getAttribute('aria-expanded') !== 'false';
  for (const row of rows.values()) {
    let parent = rows.get(row.dataset.parent);
    let hidden = false;
    while (parent && !hidden) {
      hidden = !open(parent);
      parent = rows.get(parent.dataset.parent);
    }
    row.hidden = hidden;
  }
}

function initToggles(canvas, draw) {
  const toggles = [...canvas.querySelectorAll('.caelrik-gantt-toggle')];
  if (toggles.length === 0) {
    return () => {};
  }
  // The name goes in its button, which it names ("Phase 1, expanded").
  toggles.forEach((toggle) => {
    const name = toggle.parentElement.querySelector(':scope > .caelrik-gantt-name-text');
    if (name) {
      toggle.append(name);
    }
    toggle.removeAttribute('hidden');
  });
  showRows(canvas);
  const onClick = (event) => {
    const toggle = event.target.closest?.('.caelrik-gantt-toggle');
    if (!toggle || !canvas.contains(toggle)) {
      return;
    }
    toggle.setAttribute('aria-expanded', toggle.getAttribute('aria-expanded') === 'false' ? 'true' : 'false');
    showRows(canvas);
    draw();
  };
  canvas.addEventListener('click', onClick);
  return () => canvas.removeEventListener('click', onClick);
}

// The Change form of a task (its popover also holds the Delete form).
const CHANGE_FORM = '.caelrik-gantt-form form[data-task]:not(.caelrik-gantt-delete)';

function initEditing(element, canvas, options, deps, draw) {
  const send = deps.fetch ?? ((...args) => fetch(...args));
  const ask = deps.confirm ?? confirmAction;
  const labels = options.labels ?? {};
  const dayWidth = options.dayWidth;
  const first = toDay(options.from);
  const days = options.days;
  const status = element.querySelector('[data-caelrik-gantt-status]');
  const rowOf = (id) => [...canvas.querySelectorAll('tbody tr[data-task]')].find((row) => row.dataset.task === id);
  const write = (day) => formatDate(fromDay(first + day), options.dateFormat ?? 'M j, Y');

  // Clears first, so the same words said twice are read twice.
  const announce = (text) => {
    if (status) {
      status.textContent = '';
      setTimeout(() => {
        status.textContent = text;
      }, 50);
    }
  };

  // A task's state: its name, its first and last days (from the chart's first day), its progress.
  const read = (row) => {
    const [start, end] = [...row.querySelectorAll('td time')].map((time) => toDay(time.dateTime) - first);
    return {
      name: row.dataset.name ?? row.dataset.task,
      start,
      end,
      progress: row.dataset.progress === undefined ? null : Number(row.dataset.progress),
      milestone: row.classList.contains('is-milestone'),
      summary: row.classList.contains('is-summary'),
    };
  };

  // The "Depends on" cells (the fifth) name the tasks each row waits for.
  const showDepends = () => {
    for (const row of canvas.querySelectorAll('tbody tr[data-task]')) {
      const names = (row.dataset.depends ?? '').split(' ').filter(Boolean)
        .map((id) => rowOf(id)?.dataset.name ?? id);
      row.querySelectorAll('td')[3].textContent = names.join(', ');
    }
  };

  // A task's name, everywhere it is written.
  const rename = (row, name) => {
    const was = row.dataset.name;
    row.dataset.name = name;
    // In a chart with summaries the name has its own span, beside the button and "in ...".
    const text = row.querySelector('th .caelrik-gantt-name-text');
    if (text) {
      text.textContent = name;
    } else {
      row.querySelector('th').textContent = name;
    }
    const title = fill(labels.change ?? 'Change {task}', { task: name });
    const button = row.querySelector('.caelrik-gantt-change .visually-hidden');
    if (button) {
      button.textContent = title;
    }
    const heading = row.querySelector('.caelrik-gantt-form-title');
    if (heading) {
      heading.textContent = title;
    }
    const form = row.querySelector(CHANGE_FORM);
    if (form?.elements.name) {
      form.elements.name.value = name;
    }
    const remove = row.querySelector('.caelrik-gantt-delete .visually-hidden');
    if (remove) {
      remove.textContent = ` ${fill(labels.deleteTask ?? 'Delete {task}', { task: name })}`;
    }
    if (was !== name) {
      showDepends();
    }
  };

  // The bar, its done part and its handles (or the milestone's diamond), as PHP draws them.
  const paint = (row, state) => {
    const svg = row.querySelector('.caelrik-gantt-row');
    const x = state.start * dayWidth;
    if (state.summary) {
      const left = x + 1;
      const right = x + Math.max(2, (state.end - state.start + 1) * dayWidth - 2) + 1;
      svg.querySelector('.caelrik-gantt-summary')?.setAttribute('x', String(left));
      svg.querySelector('.caelrik-gantt-summary')?.setAttribute('width', String(right - left));
      svg.querySelector('.caelrik-gantt-summary-start')?.setAttribute('points', `${left},8 ${left + 7},8 ${left},20`);
      svg.querySelector('.caelrik-gantt-summary-end')?.setAttribute('points', `${right - 7},8 ${right},8 ${right},20`);
      return;
    }
    if (state.milestone) {
      const middle = x + dayWidth / 2;
      svg.querySelector('.caelrik-gantt-milestone')
        ?.setAttribute('points', `${middle},6 ${middle + 8},14 ${middle},22 ${middle - 8},14`);
      return;
    }
    const width = Math.max(2, (state.end - state.start + 1) * dayWidth - 2);
    const done = width * (state.progress ?? 0) / 100;
    const set = (selector, attributes) => {
      const shape = svg.querySelector(selector);
      Object.entries(attributes).forEach(([key, value]) => shape?.setAttribute(key, String(value)));
    };
    set('.caelrik-gantt-bar', { x: x + 1, width });
    set('.caelrik-gantt-done', { x: x + 1, width: done });
    set('[data-edge="start"]', { x: x - 1 });
    set('[data-edge="end"]', { x: x + 1 + width - 4 });
    const tip = x + 1 + done;
    set('[data-edge="progress"]', { points: `${tip},21 ${tip + 5},27 ${tip - 5},27` });
  };

  // The row's cells and its form say the same as the bar.
  const show = (row, state, summaries = true) => {
    paint(row, state);
    if (state.name !== undefined && !state.summary) {
      rename(row, state.name);
    }
    const [start, end] = row.querySelectorAll('td time');
    start.dateTime = fromDay(first + state.start);
    start.textContent = write(state.start);
    end.dateTime = fromDay(first + state.end);
    end.textContent = write(state.end);
    if (!state.milestone) {
      // The third cell: start, end, progress.
      row.querySelectorAll('td')[2].textContent = state.progress === null ? '' : `${state.progress}%`;
      if (state.progress === null || state.summary) {
        delete row.dataset.progress;
      } else {
        row.dataset.progress = String(state.progress);
      }
    }
    const form = row.querySelector(CHANGE_FORM);
    if (form) {
      form.elements.start.value = fromDay(first + state.start);
      if (form.elements.end) {
        form.elements.end.value = fromDay(first + state.end);
      }
      if (form.elements.progress) {
        form.elements.progress.value = state.progress === null ? '' : String(state.progress);
      }
    }
    if (summaries) {
      summarize();
    }
    draw();
  };

  // Each summary from its tasks, the deepest first: its days span theirs, its progress is
  // its tasks' (at any level, milestones aside), weighted by their days.
  const summarize = () => {
    const summaries = [...canvas.querySelectorAll('tbody tr.is-summary')].reverse();
    for (const row of summaries) {
      const children = [...canvas.querySelectorAll('tbody tr[data-task]')]
        .filter((child) => child.dataset.parent === row.dataset.task);
      if (children.length === 0) {
        continue;
      }
      const states = children.map(read);
      let weight = 0;
      let done = 0;
      for (const leaf of descendants(canvas, row.dataset.task).map(read)) {
        if (!leaf.milestone && !leaf.summary) {
          const length = leaf.end - leaf.start + 1;
          weight += length;
          done += length * (leaf.progress ?? 0);
        }
      }
      show(row, {
        ...read(row),
        start: Math.min(...states.map((state) => state.start)),
        end: Math.max(...states.map((state) => state.end)),
        progress: weight === 0 ? null : Math.round(done / weight),
      }, false);
    }
  };

  const describe = (row, state) => {
    const values = {
      task: state.name ?? row.dataset.name ?? row.dataset.task,
      start: write(state.start),
      end: write(state.end),
      progress: state.progress === null ? '' : `${state.progress}%`,
    };
    if (state.milestone) {
      return fill(labels.changedMilestone ?? '{task}: {start}.', values);
    }
    return state.progress === null
      ? fill(labels.changedDates ?? '{task}: {start} to {end}.', values)
      : fill(labels.changed ?? '{task}: {start} to {end}, {progress} done.', values);
  };

  // Sends a change to the task's form action; a refused one puts the task back.
  const save = async (row, before, after) => {
    const form = row.querySelector(CHANGE_FORM);
    show(row, after);
    const body = new FormData();
    if (after.name !== before.name) {
      body.append('name', after.name);
    }
    body.append('start', fromDay(first + after.start));
    if (!after.milestone) {
      body.append('end', fromDay(first + after.end));
      if (after.progress !== null) {
        body.append('progress', String(after.progress));
      }
    }
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (options.method && options.method !== 'POST') {
      body.append('_method', options.method);
    }
    if (options.csrf) {
      body.append(options.csrf.field, options.csrf.token);
      headers[options.csrf.header] = options.csrf.token;
    }
    row.setAttribute('aria-busy', 'true');
    let ok;
    let message = null;
    try {
      const response = await send(form.action, { method: 'POST', headers, body, credentials: 'same-origin' });
      ok = response.ok;
      if (!ok && (response.headers?.get('Content-Type') ?? '').includes('json')) {
        const answer = await response.json().catch(() => null);
        message = typeof answer?.message === 'string' ? answer.message : null;
      }
    } catch {
      ok = false;
    } finally {
      row.removeAttribute('aria-busy');
    }
    if (ok) {
      announce(describe(row, after));
    } else {
      show(row, before);
      const failed = fill(labels.failed ?? '{task} could not be changed. It is back as it was.', {
        task: before.name,
      });
      announce(message ? `${message} ${failed}` : failed);
    }
    element.dispatchEvent(new CustomEvent('caelrik:taskchange', {
      bubbles: true,
      detail: {
        id: row.dataset.task,
        name: (ok ? after : before).name,
        start: fromDay(first + (ok ? after : before).start),
        end: fromDay(first + (ok ? after : before).end),
        progress: (ok ? after : before).progress,
        ok,
      },
    }));
    return ok;
  };

  const same = (a, b) => a.name === b.name && a.start === b.start && a.end === b.end && a.progress === b.progress;

  // Dragging a bar, one of its ends, its progress triangle, or a milestone.
  let drag = null;
  const finish = (cancel) => {
    if (!drag) {
      return;
    }
    const { row, before, after } = drag;
    drag = null;
    element.classList.remove('is-dragging');
    if (cancel || same(before, after)) {
      paint(row, before);
      draw();
      return;
    }
    save(row, before, after);
  };
  const onMove = (event) => {
    if (!drag) {
      return;
    }
    const { row, before, mode, origin, svg } = drag;
    const box = svg.getBoundingClientRect();
    const scale = box.width / Number(svg.getAttribute('width')) || 1;
    if (mode === 'progress') {
      const left = before.start * dayWidth + 1;
      const width = Math.max(2, (before.end - before.start + 1) * dayWidth - 2);
      const x = (event.clientX - box.left) / scale;
      drag.after = { ...before, progress: Math.min(100, Math.max(0, Math.round(((x - left) / width) * 100))) };
    } else {
      const delta = Math.round((event.clientX - origin) / scale / dayWidth);
      drag.after = { ...before, ...moveTask(mode, before, delta, days) };
    }
    paint(row, drag.after);
    draw();
  };
  const onUp = () => finish(false);
  const onKey = (event) => {
    if (event.key === 'Escape' && drag) {
      event.preventDefault();
      finish(true);
    }
  };
  const onDown = (event) => {
    // The bar, its done part (drawn over it), a milestone, or a handle.
    const shape = event.target.closest?.('.caelrik-gantt-row [data-task], .caelrik-gantt-row .caelrik-gantt-done, '
      + '.caelrik-gantt-row [data-edge]');
    const row = shape?.closest('tr[data-task]');
    if (event.button !== 0 || !row || row.getAttribute('aria-busy') === 'true') {
      return;
    }
    event.preventDefault();
    const before = read(row);
    drag = {
      row,
      before,
      after: before,
      mode: shape.dataset.edge ?? 'move',
      origin: event.clientX,
      svg: shape.closest('svg'),
    };
    element.classList.add('is-dragging');
  };
  canvas.addEventListener('pointerdown', onDown);
  document.addEventListener('pointermove', onMove);
  document.addEventListener('pointerup', onUp);
  document.addEventListener('pointercancel', onUp);
  document.addEventListener('keydown', onKey);

  // A form's fields, checked as taskChange() and newTask() check them; null when wrong.
  const typed = (form, milestone) => {
    const date = /^\d{4}-\d{2}-\d{2}$/;
    const name = form.elements.name ? form.elements.name.value.trim() : null;
    const start = form.elements.start.value;
    const end = milestone || !form.elements.end || form.elements.end.value === '' ? start : form.elements.end.value;
    const progress = milestone || !form.elements.progress ? '' : form.elements.progress.value.trim();
    const valid = name !== '' && (name === null || name.length <= 200) && date.test(start) && date.test(end)
      && end >= start && (progress === '' || (/^\d{1,3}$/.test(progress) && Number(progress) <= 100));
    if (!valid) {
      announce(labels.invalid ?? 'Enter a name, a start date, an end date on or after it, and a progress from 0 to 100.');
      return null;
    }
    return {
      name, start, end, progress: progress === '' ? null : Number(progress),
    };
  };
  const close = (form) => {
    const popover = form.closest('[popover]');
    if (popover?.matches?.(':popover-open')) {
      popover.hidePopover();
    }
  };

  // Sends a form as it is (its own _method and CSRF token); the answer's JSON, or why not.
  const post = async (form) => {
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (options.csrf) {
      headers[options.csrf.header] = options.csrf.token;
    }
    try {
      const response = await send(form.action, {
        method: 'POST', headers, body: new FormData(form), credentials: 'same-origin',
      });
      const json = (response.headers?.get('Content-Type') ?? '').includes('json');
      const answer = json ? await response.json().catch(() => null) : null;
      return { ok: response.ok, answer };
    } catch {
      return { ok: false, answer: null };
    }
  };

  // The Change form: the same change, typed, and the name.
  const change = (form) => {
    const row = rowOf(form.dataset.task);
    const before = row ? read(row) : null;
    const values = before ? typed(form, before.milestone) : null;
    if (!values) {
      return;
    }
    const after = {
      ...before,
      name: values.name ?? before.name,
      start: toDay(values.start) - first,
      end: toDay(values.end) - first,
      progress: before.milestone || values.progress === null ? before.progress : values.progress,
    };
    close(form);
    row.querySelector('.caelrik-gantt-change')?.focus();
    if (!same(before, after)) {
      save(row, before, after);
    }
  };

  // The Delete form: asked first; the row goes, and the tasks that waited for it no longer do.
  const remove = async (form) => {
    const row = rowOf(form.dataset.task);
    if (!row) {
      return;
    }
    const name = row.dataset.name ?? row.dataset.task;
    close(form);
    const confirmed = await ask({
      question: fill(labels.confirmDelete ?? 'Delete {task}?', { task: name }),
      confirmLabel: labels.delete ?? 'Delete',
      cancelLabel: labels.cancel ?? 'Cancel',
      danger: true,
    });
    if (!confirmed) {
      row.querySelector('.caelrik-gantt-change')?.focus();
      return;
    }
    row.setAttribute('aria-busy', 'true');
    const { ok, answer } = await post(form);
    row.removeAttribute('aria-busy');
    if (!ok) {
      const failed = fill(labels.deleteFailed ?? '{task} could not be deleted.', { task: name });
      announce(typeof answer?.message === 'string' ? `${answer.message} ${failed}` : failed);
      row.querySelector('.caelrik-gantt-change')?.focus();
      return;
    }
    const rows = [...canvas.querySelectorAll('tbody tr[data-task]')];
    const next = rows[rows.indexOf(row) + 1] ?? rows[rows.indexOf(row) - 1] ?? null;
    const id = row.dataset.task;
    const controls = row.id ? canvas.querySelector(`.caelrik-gantt-toggle[aria-controls~="${row.id}"]`) : null;
    controls?.setAttribute('aria-controls', controls.getAttribute('aria-controls').split(' ')
      .filter((value) => value !== row.id).join(' '));
    row.remove();
    summarize();
    for (const other of canvas.querySelectorAll('tbody tr[data-depends]')) {
      const depends = other.dataset.depends.split(' ').filter((depend) => depend !== id);
      if (depends.length > 0) {
        other.dataset.depends = depends.join(' ');
      } else {
        delete other.dataset.depends;
      }
    }
    showDepends();
    draw();
    announce(fill(labels.deleted ?? '{task} deleted.', { task: name }));
    (next?.querySelector('.caelrik-gantt-change') ?? element.querySelector('.caelrik-gantt-add')
      ?? element.querySelector('.caelrik-gantt-scroll'))?.focus();
    element.dispatchEvent(new CustomEvent('caelrik:taskdelete', { bubbles: true, detail: { id } }));
  };

  // The Add a task form: the server answers with the new task's id; its row is made from the
  // template PHP drew, with that id in its ids, its form and its URLs.
  const add = async (form) => {
    const milestone = Boolean(form.elements.milestone?.checked);
    const values = typed(form, milestone);
    if (!values) {
      return;
    }
    const { ok, answer } = await post(form);
    const id = typeof answer?.id === 'string' || typeof answer?.id === 'number' ? String(answer.id) : '';
    const template = element.querySelector(`template[data-caelrik-gantt-template="${milestone ? 'milestone' : 'task'}"]`);
    if (!ok || id === '' || rowOf(id) || !template) {
      const failed = labels.addFailed ?? 'The task could not be added.';
      announce(typeof answer?.message === 'string' ? `${answer.message} ${failed}` : failed);
      return;
    }
    const row = template.content.firstElementChild.cloneNode(true);
    for (const node of [row, ...row.querySelectorAll('*')]) {
      for (const attribute of [...node.attributes]) {
        if (attribute.value.includes('__new__')) {
          const value = attribute.name === 'action' ? encodeURIComponent(id) : id;
          node.setAttribute(attribute.name, attribute.value.replaceAll('__new__', value));
        }
      }
    }
    // Under its summary, after its last row (the summary opens, so the row can be seen).
    const parent = form.elements.parent?.value ? rowOf(form.elements.parent.value) : null;
    if (parent) {
      const rows = descendants(canvas, parent.dataset.task);
      (rows.at(-1) ?? parent).after(row);
      row.dataset.parent = parent.dataset.task;
      row.dataset.level = String(Number(parent.dataset.level ?? 1) + 1);
      const inSummary = document.createElement('span');
      inSummary.className = 'visually-hidden caelrik-gantt-in';
      inSummary.textContent = ` ${fill(labels.inSummary ?? 'in {task}', { task: parent.dataset.name ?? parent.dataset.task })}`;
      row.querySelector('th').append(inSummary);
      const toggle = parent.querySelector('.caelrik-gantt-toggle');
      toggle?.setAttribute('aria-controls', `${toggle.getAttribute('aria-controls')} ${row.id}`.trim());
      for (let above = parent; above; above = rowOf(above.dataset.parent)) {
        above.querySelector('.caelrik-gantt-toggle')?.setAttribute('aria-expanded', 'true');
      }
      showRows(canvas);
    } else {
      canvas.querySelector('tbody').append(row);
    }
    show(row, {
      name: values.name,
      start: toDay(values.start) - first,
      end: toDay(values.end) - first,
      progress: milestone ? null : values.progress,
      milestone,
    });
    close(form);
    form.reset();
    announce(fill(labels.added ?? '{task} added.', { task: values.name }));
    row.querySelector('.caelrik-gantt-change')?.focus();
    element.dispatchEvent(new CustomEvent('caelrik:taskadd', {
      bubbles: true,
      detail: {
        id, name: values.name, start: values.start, end: values.end, progress: milestone ? null : values.progress, milestone,
      },
    }));
  };

  const onSubmit = (event) => {
    const form = event.target.closest?.('form');
    if (!form || !element.contains(form)) {
      return;
    }
    if (form.matches('[data-caelrik-gantt-add]')) {
      event.preventDefault();
      add(form);
    } else if (form.matches('.caelrik-gantt-delete')) {
      event.preventDefault();
      remove(form);
    } else if (form.matches(CHANGE_FORM)) {
      event.preventDefault();
      change(form);
    }
  };
  element.addEventListener('submit', onSubmit);

  return () => {
    canvas.removeEventListener('pointerdown', onDown);
    document.removeEventListener('pointermove', onMove);
    document.removeEventListener('pointerup', onUp);
    document.removeEventListener('pointercancel', onUp);
    document.removeEventListener('keydown', onKey);
    element.removeEventListener('submit', onSubmit);
  };
}
