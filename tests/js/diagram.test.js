import { initDiagram } from '../../resources/js/diagram.js';
import { readOptions } from '../../resources/js/core.js';
import { loadFixture } from './helpers.js';

const node = (root, step) => root.querySelector(`.caelrik-diagram-node[data-step="${step}"]`);
const item = (root, step) => root.querySelector(`.caelrik-diagram-steps > li[data-step="${step}"]`);
const svg = (root) => root.querySelector('.caelrik-diagram-svg');

describe('diagram', () => {
  let root;
  let api;

  beforeEach(() => {
    root = loadFixture('diagram-live');
    api = initDiagram(root, readOptions(root));
  });

  test('PHP draws the first state: the current step, and the steps done with a check mark', () => {
    expect(node(root, 'stock').classList.contains('is-current')).toBe(true);
    expect(node(root, 'paid').querySelector('.caelrik-diagram-mark')).not.toBeNull();
    expect(item(root, 'stock').getAttribute('aria-current')).toBe('step');
    expect(item(root, 'stock').querySelector('.caelrik-diagram-state').textContent).toBe('(Current step)');
    expect(svg(root).getAttribute('aria-label')).toBe('Order. The steps are written as text below. Current step: In stock?.');
  });

  test('a new state moves the marks, the words and the name', () => {
    root.dispatchEvent(new CustomEvent('caelrik:data', { detail: { current: 'ship', done: ['paid', 'stock', 'nope'] } }));

    expect(node(root, 'stock').classList.contains('is-current')).toBe(false);
    expect(node(root, 'stock').classList.contains('is-done')).toBe(true);
    const mark = node(root, 'stock').querySelector('.caelrik-diagram-mark circle');
    // On the diamond's top right edge, as PHP puts it.
    const [top, right] = node(root, 'stock').querySelector('polygon').getAttribute('points').split(' ')
      .map((point) => point.split(',').map(Number));
    expect(Number(mark.getAttribute('cx'))).toBeCloseTo((top[0] + right[0]) / 2);
    expect(Number(mark.getAttribute('cy'))).toBeCloseTo((top[1] + right[1]) / 2);

    expect(item(root, 'stock').hasAttribute('aria-current')).toBe(false);
    expect(item(root, 'stock').querySelector('.caelrik-diagram-state').textContent).toBe('(Done)');
    expect(item(root, 'ship').getAttribute('aria-current')).toBe('step');
    expect(item(root, 'ship').textContent).toContain('Ship it (Current step)');
    expect(svg(root).getAttribute('aria-label')).toBe('Order. The steps are written as text below. Current step: Ship it.');

    // No state: every mark and word goes.
    api.applyState({ current: null, done: [] });
    expect(root.querySelectorAll('.caelrik-diagram-mark, .caelrik-diagram-state, [aria-current]')).toHaveLength(0);
    expect(item(root, 'paid').textContent).toMatch(/^Order paid \(Start\)Next:/);
    expect(svg(root).getAttribute('aria-label')).toBe('Order. The steps are written as text below.');
  });

  test('hovering a step, or focusing it in the text, highlights it, its arrows and its neighbours', () => {
    node(root, 'stock').dispatchEvent(new Event('pointerover', { bubbles: true }));
    expect(root.classList.contains('is-tracing')).toBe(true);
    const lit = [...root.querySelectorAll('.caelrik-diagram-node.is-lit')].map((lighted) => lighted.dataset.step).sort();
    expect(lit).toEqual(['paid', 'ship', 'stock', 'wait']);
    expect(root.querySelectorAll('.caelrik-diagram-edge.is-lit')).toHaveLength(3);
    expect(root.querySelectorAll('.caelrik-diagram-edge-label.is-lit')).toHaveLength(2);
    expect(item(root, 'stock').classList.contains('is-lit')).toBe(true);

    root.dispatchEvent(new MouseEvent('pointerout', { bubbles: true, relatedTarget: document.body }));
    expect(root.classList.contains('is-tracing')).toBe(false);
    expect(root.querySelectorAll('.is-lit')).toHaveLength(0);

    item(root, 'end').querySelector('button').focus();
    expect([...root.querySelectorAll('.caelrik-diagram-node.is-lit')].map((lighted) => lighted.dataset.step).sort())
      .toEqual(['end', 'ship']);
  });

  test('a step with a url is a link; the others are buttons that send caelrik:select', () => {
    expect(item(root, 'paid').querySelector('a.caelrik-diagram-step').getAttribute('href')).toBe('/orders/12');
    const events = [];
    root.addEventListener('caelrik:select', (event) => events.push(event.detail));

    const button = item(root, 'wait').querySelector('button.caelrik-diagram-step');
    expect(button.textContent).toBe('Order from the supplier');
    button.click();
    node(root, 'ship').querySelector('text').dispatchEvent(new MouseEvent('click', { bubbles: true }));
    expect(events).toEqual([
      { id: 'wait', text: 'Order from the supplier' },
      { id: 'ship', text: 'Ship it' },
    ]);
  });

  describe('url()', () => {
    afterEach(() => {
      delete global.fetch;
    });

    const answer = (type, body) => {
      global.fetch = jest.fn(() => Promise.resolve({
        ok: true,
        headers: { get: () => type },
        json: () => Promise.resolve(body),
        text: () => Promise.resolve(body),
      }));
    };

    test('a JSON answer is a new state', async () => {
      answer('application/json', { current: 'end', done: ['paid', 'stock', 'ship'] });
      const options = { ...readOptions(root), url: '/flows/order' };
      initDiagram(root, options);
      await new Promise((resolve) => setTimeout(resolve, 0));
      expect(global.fetch).toHaveBeenCalledWith('/flows/order', { headers: { Accept: 'application/json, text/html' } });
      expect(node(root, 'end').classList.contains('is-current')).toBe(true);
    });

    test('an HTML answer is the diagram drawn again, its text left open', async () => {
      root.querySelector('details').open = true;
      const next = root.cloneNode(true);
      next.querySelector('.caelrik-diagram-caption').textContent = 'Order, with returns';
      next.querySelector('.caelrik-diagram-steps').insertAdjacentHTML('beforeend', '<li data-step="back"><span class="caelrik-diagram-step">Returned</span></li>');
      answer('text/html; charset=utf-8', `<!doctype html><body>${next.outerHTML}</body>`);
      initDiagram(root, { ...readOptions(root), url: '/flows/order' });
      await new Promise((resolve) => setTimeout(resolve, 0));
      expect(root.querySelector('.caelrik-diagram-caption').textContent).toBe('Order, with returns');
      expect(root.querySelector('details').open).toBe(true);
      // Its new steps are buttons too.
      expect(item(root, 'back').querySelector('button').textContent).toBe('Returned');
    });
  });
});
