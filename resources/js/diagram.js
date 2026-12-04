// Diagrams (Components\Diagram): PHP draws and lays them out; this script makes them respond.
// - Hovering a step, or hovering or focusing it in "Steps as text", highlights it, its arrows
//   and the steps they join.
// - A step with a url opens it when clicked; with selectable(), a click (or the step's button in
//   the text) sends caelrik:select ({id, text}).
// - The state (the current step, the steps done) follows Caelrik.updateDiagram(id, {current,
//   done}) and url(): its endpoint answers a state, or the diagram rendered again (HTML).
// - Editing (createUrl(), updateUrl(), deleteUrl()): clicking a step opens its Change form; the
//   forms are sent in the page (a Delete after a confirmation), the server answers with the
//   diagram rendered again (or redirects to its page), and the result is announced.
import { confirmAction } from './action.js';

const SVG = 'http://www.w3.org/2000/svg';

// Where the check mark of a step done goes: as Diagram::mark() puts it in PHP.
function markCenter(shape) {
  if (shape.tagName.toLowerCase() === 'polygon') {
    const [top, right] = shape.getAttribute('points').trim().split(/\s+/)
      .map((point) => point.split(',').map(Number));
    return [(top[0] + right[0]) / 2, (top[1] + right[1]) / 2];
  }
  const x = Number(shape.getAttribute('x'));
  const y = Number(shape.getAttribute('y'));
  return [x + Number(shape.getAttribute('width')) - 2, y + 2];
}

function createMark(shape) {
  const [cx, cy] = markCenter(shape);
  const mark = document.createElementNS(SVG, 'g');
  mark.setAttribute('class', 'caelrik-diagram-mark');
  const circle = document.createElementNS(SVG, 'circle');
  circle.setAttribute('cx', String(cx));
  circle.setAttribute('cy', String(cy));
  circle.setAttribute('r', '8');
  const tick = document.createElementNS(SVG, 'path');
  tick.setAttribute('d', `M${cx - 4} ${cy}l3 3l5-6`);
  mark.append(circle, tick);
  return mark;
}

const byStep = (elements, step) => [...elements].find((element) => element.dataset.step === step);

const fill = (text, step) => text.replaceAll('{step}', step);

// Popovers open and close natively; where the browser lacks them, the form stays where it is.
const hide = (popover) => {
  try {
    popover?.hidePopover?.();
  } catch {
    // Already closed.
  }
};

export function initDiagram(element, options = {}, deps = {}) {
  const send = deps.fetch ?? ((...args) => fetch(...args));
  const ask = deps.confirm ?? confirmAction;
  let labels = options.labels ?? {};

  const nodes = () => element.querySelectorAll('.caelrik-diagram-node');
  const items = () => element.querySelectorAll('.caelrik-diagram-steps > li');
  const stepText = (step) => byStep(items(), step)?.querySelector('.caelrik-diagram-step')?.textContent ?? step;

  // The steps without a url become buttons in the text, so a keyboard can choose them too.
  const makeButtons = () => {
    if (!options.selectable) {
      return;
    }
    element.querySelectorAll('.caelrik-diagram-steps span.caelrik-diagram-step').forEach((span) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'caelrik-diagram-step caelrik-diagram-select';
      button.textContent = span.textContent;
      span.replaceWith(button);
    });
  };

  const select = (step) => {
    element.dispatchEvent(new CustomEvent('caelrik:select', {
      bubbles: true,
      detail: { id: step, text: stepText(step) },
    }));
  };

  // The step, its arrows (in and out) and the steps at their other ends.
  const highlight = (step) => {
    const lit = new Set([step]);
    element.querySelectorAll('.caelrik-diagram-edge, .caelrik-diagram-edge-label').forEach((edge) => {
      const joined = edge.dataset.from === step || edge.dataset.to === step;
      edge.classList.toggle('is-lit', joined);
      if (joined) {
        lit.add(edge.dataset.from);
        lit.add(edge.dataset.to);
      }
    });
    nodes().forEach((node) => {
      node.classList.toggle('is-lit', lit.has(node.dataset.step));
      node.classList.toggle('is-source', node.dataset.step === step);
    });
    items().forEach((item) => item.classList.toggle('is-lit', item.dataset.step === step));
    element.classList.add('is-tracing');
  };

  const clear = () => {
    element.classList.remove('is-tracing');
    element.querySelectorAll('.is-lit, .is-source').forEach((lit) => lit.classList.remove('is-lit', 'is-source'));
  };

  const applyState = (state) => {
    if (state === null || typeof state !== 'object') {
      return;
    }
    const known = new Set([...nodes()].map((node) => node.dataset.step));
    const current = known.has(state.current) ? state.current : null;
    const done = new Set((Array.isArray(state.done) ? state.done : []).map(String).filter((step) => known.has(step)));

    nodes().forEach((node) => {
      const step = node.dataset.step;
      node.classList.toggle('is-current', step === current);
      node.classList.toggle('is-done', done.has(step));
      const mark = node.querySelector('.caelrik-diagram-mark');
      if (done.has(step) && !mark) {
        node.append(createMark(node.firstElementChild));
      } else if (!done.has(step) && mark) {
        mark.remove();
      }
    });
    items().forEach((item) => {
      const step = item.dataset.step;
      if (step === current) {
        item.setAttribute('aria-current', 'step');
      } else {
        item.removeAttribute('aria-current');
      }
      const said = step === current ? labels.current : (done.has(step) ? labels.done : null);
      let span = item.querySelector('.caelrik-diagram-state');
      if (!said) {
        if (span?.previousSibling?.nodeType === Node.TEXT_NODE) {
          span.previousSibling.remove();
        }
        span?.remove();
        return;
      }
      if (!span) {
        span = document.createElement('span');
        span.className = 'caelrik-diagram-state';
        const after = item.querySelector('.caelrik-diagram-tag') ?? item.querySelector('.caelrik-diagram-step');
        after.after(' ', span);
      }
      span.textContent = `(${said})`;
    });
    const svg = element.querySelector('.caelrik-diagram-svg');
    if (svg && labels.image) {
      const now = current && labels.now ? ` ${labels.now.replaceAll('{step}', stepText(current))}` : '';
      svg.setAttribute('aria-label', labels.image + now);
    }
  };

  // The diagram rendered again by PHP (alone, or in its page): its drawing, caption, steps and
  // forms; the text stays open or closed.
  const replace = (html) => {
    const next = new DOMParser().parseFromString(html, 'text/html');
    const figure = next.getElementById(element.id) ?? next.querySelector('.caelrik-diagram');
    if (!figure) {
      return false;
    }
    clear();
    element.querySelectorAll('[popover]').forEach(hide);
    for (const selector of [
      '.caelrik-diagram-scroll', '.caelrik-diagram-caption', '.caelrik-diagram-steps',
      '.caelrik-diagram-tools', '.caelrik-diagram-forms',
    ]) {
      const fresh = figure.querySelector(selector);
      const old = element.querySelector(selector);
      if (fresh && old) {
        old.replaceWith(document.importNode(fresh, true));
      }
    }
    try {
      labels = JSON.parse(figure.getAttribute('data-caelrik-options') ?? '{}').labels ?? labels;
    } catch {
      // The labels stay as they were.
    }
    makeButtons();
    return true;
  };

  const status = () => element.querySelector('[data-caelrik-diagram-status]');
  // Cleared first, so the same words said twice are read twice.
  const announce = (text) => {
    const region = status();
    if (region) {
      region.textContent = '';
      setTimeout(() => {
        region.textContent = text;
      }, 50);
    }
  };

  const formOf = (step) => [...element.querySelectorAll('.caelrik-diagram-change-form')]
    .find((form) => form.dataset.step === step);

  // A form sent in the page; a refused one keeps its form open and says why.
  const post = async (form) => {
    const headers = { Accept: 'text/html, application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (options.csrf) {
      headers[options.csrf.header] = options.csrf.token;
    }
    try {
      const response = await send(form.action, {
        method: 'POST', headers, body: new FormData(form), credentials: 'same-origin',
      });
      const type = response.headers?.get('Content-Type') ?? '';
      if (!response.ok) {
        const answer = type.includes('json') ? await response.json().catch(() => null) : null;
        return { ok: false, message: typeof answer?.message === 'string' ? answer.message : null };
      }
      return { ok: true, html: type.includes('html') ? await response.text() : '' };
    } catch {
      return { ok: false, message: null };
    }
  };

  // After a change: the diagram as the server drew it, else loaded again from url(), else the page.
  const redraw = async (html) => {
    if (replace(html)) {
      return;
    }
    if (options.url) {
      const response = await send(options.url, { headers: { Accept: 'text/html' } }).catch(() => null);
      if (response?.ok && replace(await response.text())) {
        return;
      }
    }
    window.location.reload();
  };

  const submit = async (form) => {
    const popover = form.closest('[popover]');
    const remove = form.matches('.caelrik-diagram-delete');
    const step = form.dataset.step;
    const name = remove
      ? stepText(step)
      : (form.elements.text?.value.trim() || stepText(step));
    if (remove) {
      hide(popover);
      const confirmed = await ask({
        question: fill(labels.confirmDelete ?? 'Delete {step}? Its arrows are deleted too.', name),
        confirmLabel: labels.delete ?? 'Delete',
        cancelLabel: labels.cancel ?? 'Cancel',
        danger: true,
      });
      if (!confirmed) {
        byStep(items(), step)?.querySelector('.caelrik-diagram-change')?.focus();
        return;
      }
    }
    element.setAttribute('aria-busy', 'true');
    const answer = await post(form);
    element.removeAttribute('aria-busy');
    if (!answer.ok) {
      const failed = labels.failed ?? 'The diagram could not be changed.';
      announce(answer.message ? `${answer.message} ${failed}` : failed);
      return;
    }
    hide(popover);
    await redraw(answer.html);
    const added = form.matches('[data-caelrik-diagram-add]');
    announce(fill(
      added ? labels.added ?? '{step} added.' : (remove ? labels.deleted ?? '{step} deleted.' : labels.changed ?? '{step} changed.'),
      name,
    ));
    const again = !added && !remove ? byStep(items(), step)?.querySelector('.caelrik-diagram-change') : null;
    (again ?? element.querySelector('.caelrik-diagram-add') ?? element.querySelector('.caelrik-diagram-details > summary'))?.focus();
    element.dispatchEvent(new CustomEvent('caelrik:diagramchange', {
      bubbles: true,
      detail: { action: added ? 'add' : (remove ? 'delete' : 'change'), id: added ? null : step, text: name },
    }));
  };

  if (options.editable) {
    element.addEventListener('submit', (event) => {
      const form = event.target.closest('.caelrik-diagram-change-form, .caelrik-diagram-delete, [data-caelrik-diagram-add]');
      if (form) {
        event.preventDefault();
        submit(form);
      }
    });
  }

  makeButtons();

  element.addEventListener('pointerover', (event) => {
    const node = event.target.closest?.('.caelrik-diagram-node');
    const item = event.target.closest?.('.caelrik-diagram-steps > li');
    const step = (node ?? item)?.dataset.step;
    if (step !== undefined) {
      highlight(step);
    }
  });
  element.addEventListener('pointerout', (event) => {
    if (!event.relatedTarget?.closest?.('.caelrik-diagram-node, .caelrik-diagram-steps > li')) {
      clear();
    }
  });
  element.addEventListener('focusin', (event) => {
    const item = event.target.closest('.caelrik-diagram-steps > li');
    if (item) {
      highlight(item.dataset.step);
    }
  });
  element.addEventListener('focusout', (event) => {
    if (!element.contains(event.relatedTarget)) {
      clear();
    }
  });
  element.addEventListener('click', (event) => {
    const button = event.target.closest('.caelrik-diagram-select');
    if (button) {
      select(button.closest('li').dataset.step);
      return;
    }
    const node = event.target.closest('.caelrik-diagram-node.is-link');
    if (!node) {
      return;
    }
    const popover = options.editable ? formOf(node.dataset.step)?.closest('[popover]') : null;
    if (popover) {
      popover.showPopover?.();
      popover.querySelector('input[name="text"]')?.focus();
    } else if (node.dataset.url) {
      window.location.assign(node.dataset.url);
    } else if (options.selectable) {
      select(node.dataset.step);
    }
  });

  // Caelrik.updateDiagram(id, {current, done}).
  element.addEventListener('caelrik:data', (event) => applyState(event.detail));

  if (options.url) {
    const load = () => fetch(options.url, { headers: { Accept: 'application/json, text/html' } })
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }
        return (response.headers.get('Content-Type') ?? '').includes('json')
          ? response.json().then(applyState)
          : response.text().then(replace);
      })
      .catch((error) => console.error(`Caelrik: failed to load diagram #${element.id}`, error));
    load();
    if (options.refresh) {
      setInterval(() => {
        if (!document.hidden && element.isConnected) {
          load();
        }
      }, options.refresh * 1000);
    }
  }

  return {
    highlight, clear, applyState, select, submit,
  };
}
