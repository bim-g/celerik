// Gantt chart (PHP: Components\Gantt). The table and its bars are drawn by PHP; this adds:
// - arrows from each task to the tasks that depend on it (data-depends on a row), in an SVG
//   laid over the timeline, sized by attributes (no inline styles) and redrawn when the chart
//   changes size. They are decorative: the "Depends on" column says the same.
// - a first scroll that brings today's line into view when it is beyond the right edge.
// - with Gantt::updateUrl() (options.dayWidth): changing tasks. A bar is dragged by whole
//   days to move its task, its ends to change its dates, the triangle under it to change its
//   progress (Escape cancels); each task's Change form does the same without dragging. The
//   row's cells, its bar and the arrows follow, the change is sent to the task's form action,
//   and the result is announced; a refused change puts the task back.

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
        if (source && target) {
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
      stopEditing();
    },
  };
}

function initEditing(element, canvas, options, deps, draw) {
  const send = deps.fetch ?? ((...args) => fetch(...args));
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

  // A task's state: its first and last days (from the chart's first day), its progress.
  const read = (row) => {
    const [start, end] = [...row.querySelectorAll('td time')].map((time) => toDay(time.dateTime) - first);
    return {
      start,
      end,
      progress: row.dataset.progress === undefined ? null : Number(row.dataset.progress),
      milestone: row.classList.contains('is-milestone'),
    };
  };

  // The bar, its done part and its handles (or the milestone's diamond), as PHP draws them.
  const paint = (row, state) => {
    const svg = row.querySelector('.caelrik-gantt-row');
    const x = state.start * dayWidth;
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
  const show = (row, state) => {
    paint(row, state);
    const [start, end] = row.querySelectorAll('td time');
    start.dateTime = fromDay(first + state.start);
    start.textContent = write(state.start);
    end.dateTime = fromDay(first + state.end);
    end.textContent = write(state.end);
    if (!state.milestone) {
      // The third cell: start, end, progress.
      row.querySelectorAll('td')[2].textContent = state.progress === null ? '' : `${state.progress}%`;
      if (state.progress === null) {
        delete row.dataset.progress;
      } else {
        row.dataset.progress = String(state.progress);
      }
    }
    const form = row.querySelector('.caelrik-gantt-form form');
    if (form) {
      form.elements.start.value = fromDay(first + state.start);
      if (form.elements.end) {
        form.elements.end.value = fromDay(first + state.end);
      }
      if (form.elements.progress) {
        form.elements.progress.value = state.progress === null ? '' : String(state.progress);
      }
    }
    draw();
  };

  const describe = (row, state) => {
    const values = {
      task: row.dataset.name ?? row.dataset.task,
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
    const form = row.querySelector('.caelrik-gantt-form form');
    show(row, after);
    const body = new FormData();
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
        task: row.dataset.name ?? row.dataset.task,
      });
      announce(message ? `${message} ${failed}` : failed);
    }
    element.dispatchEvent(new CustomEvent('caelrik:taskchange', {
      bubbles: true,
      detail: {
        id: row.dataset.task,
        start: fromDay(first + (ok ? after : before).start),
        end: fromDay(first + (ok ? after : before).end),
        progress: (ok ? after : before).progress,
        ok,
      },
    }));
    return ok;
  };

  const same = (a, b) => a.start === b.start && a.end === b.end && a.progress === b.progress;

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

  // The Change form: the same change, typed.
  const onSubmit = (event) => {
    const form = event.target.closest?.('.caelrik-gantt-form form');
    if (!form || !element.contains(form)) {
      return;
    }
    event.preventDefault();
    const row = rowOf(form.dataset.task);
    if (!row) {
      return;
    }
    const before = read(row);
    const date = /^\d{4}-\d{2}-\d{2}$/;
    const start = form.elements.start.value;
    const end = form.elements.end ? form.elements.end.value : start;
    const progress = form.elements.progress ? form.elements.progress.value.trim() : '';
    const valid = date.test(start) && date.test(end) && end >= start
      && (progress === '' || (/^\d{1,3}$/.test(progress) && Number(progress) <= 100));
    if (!valid) {
      announce(labels.invalid ?? 'Enter a start and an end date, the end on or after the start, and a progress from 0 to 100.');
      return;
    }
    const after = {
      ...before,
      start: toDay(start) - first,
      end: toDay(end) - first,
      progress: before.milestone || progress === '' ? before.progress : Number(progress),
    };
    const popover = form.closest('[popover]');
    if (popover?.matches?.(':popover-open')) {
      popover.hidePopover();
    }
    row.querySelector('.caelrik-gantt-change')?.focus();
    if (!same(before, after)) {
      save(row, before, after);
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
