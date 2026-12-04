// Diagrams (Components\Diagram): PHP draws and lays them out; this script makes them respond.
// - Hovering a step, or hovering or focusing it in "Steps as text", highlights it, its arrows
//   and the steps they join.
// - A step with a url opens it when clicked; with selectable(), a click (or the step's button in
//   the text) sends caelrik:select ({id, text}).
// - The state (the current step, the steps done) follows Caelrik.updateDiagram(id, {current,
//   done}) and url(): its endpoint answers a state, or the diagram rendered again (HTML).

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

export function initDiagram(element, options = {}) {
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

  // The diagram rendered again by PHP: its drawing, caption and steps, the text left open or closed.
  const replace = (html) => {
    const next = new DOMParser().parseFromString(html, 'text/html');
    const figure = next.getElementById(element.id) ?? next.querySelector('.caelrik-diagram');
    if (!figure) {
      return;
    }
    clear();
    for (const selector of ['.caelrik-diagram-scroll', '.caelrik-diagram-caption', '.caelrik-diagram-steps']) {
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
  };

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
    if (node.dataset.url) {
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

  return { highlight, clear, applyState, select };
}
