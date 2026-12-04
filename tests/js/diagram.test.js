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

describe('diagram editing', () => {
  let root;
  let calls;
  let page;

  const wait = (ms = 150) => new Promise((resolve) => setTimeout(resolve, ms));
  const status = () => root.querySelector('[data-caelrik-diagram-status]').textContent;
  // The result is said a moment after the answer: waits for it, however busy the machine.
  const said = async () => {
    const end = Date.now() + 5000;
    while (status() === '' && Date.now() < end) {
      await wait(10);
    }
  };
  const changeForm = (step) => root.querySelector(`.caelrik-diagram-change-form[data-step="${step}"]`);

  // The server answers the page the diagram is in (a redirect followed), drawn again.
  const answer = (response) => {
    calls = [];
    return (url, init) => {
      calls.push({ url, init });
      return Promise.resolve(response());
    };
  };
  const html = () => ({ ok: true, headers: { get: () => 'text/html; charset=utf-8' }, text: () => Promise.resolve(page) });

  beforeEach(() => {
    root = loadFixture('diagram-edit');
    const next = root.cloneNode(true);
    next.querySelector('.caelrik-diagram-caption').textContent = 'Sign-up, changed';
    page = `<!doctype html><main><h1>Flows</h1>${next.outerHTML}</main>`;
  });

  test('a change is sent with its form, the diagram drawn again comes in, and it is said', async () => {
    const events = [];
    root.addEventListener('caelrik:diagramchange', (event) => events.push(event.detail));
    initDiagram(root, readOptions(root), { fetch: answer(html) });
    const form = changeForm('valid');
    form.elements.text.value = 'Is the form valid?';
    form.requestSubmit();
    await said();

    expect(calls).toHaveLength(1);
    expect(calls[0].url).toMatch(/\/flows\/1\/steps\/valid$/);
    expect(calls[0].init.headers['X-CSRF-TOKEN']).toBe('t0k3n');
    const body = calls[0].init.body;
    expect(body.get('_method')).toBe('PATCH');
    expect(body.get('text')).toBe('Is the form valid?');
    expect(body.getAll('next[]')).toEqual(['form', 'done', '']);
    expect(body.get('arrow[done]')).toBe('Yes');

    expect(root.querySelector('.caelrik-diagram-caption').textContent).toBe('Sign-up, changed');
    expect(status()).toBe('Is the form valid? changed.');
    expect(document.activeElement).toBe(root.querySelector('li[data-step="valid"] .caelrik-diagram-change'));
    expect(events).toEqual([{ action: 'change', id: 'valid', text: 'Is the form valid?' }]);
  });

  test('a refused change says why, and nothing moves', async () => {
    initDiagram(root, readOptions(root), {
      fetch: answer(() => ({
        ok: false,
        status: 422,
        headers: { get: () => 'application/json' },
        json: () => Promise.resolve({ message: 'That step is locked.' }),
      })),
    });
    changeForm('form').requestSubmit();
    await said();
    expect(status()).toBe('That step is locked. The diagram could not be changed.');
    expect(root.querySelector('.caelrik-diagram-caption').textContent).toBe('Sign-up');
  });

  test('a step is added from its form; focus goes back to Add a step', async () => {
    initDiagram(root, readOptions(root), { fetch: answer(html) });
    const form = root.querySelector('[data-caelrik-diagram-add]');
    form.elements.text.value = 'Send an e-mail';
    form.elements.after.value = 'valid';
    form.elements.afterLabel.value = 'Yes';
    form.requestSubmit();
    await said();
    expect(calls[0].url).toMatch(/\/flows\/1\/steps$/);
    expect(calls[0].init.body.get('_method')).toBeNull();
    expect(calls[0].init.body.get('after')).toBe('valid');
    expect(status()).toBe('Send an e-mail added.');
    expect(document.activeElement).toBe(root.querySelector('.caelrik-diagram-add'));
  });

  test('a step is deleted only once confirmed', async () => {
    const questions = [];
    let confirmed = false;
    const confirm = (question) => {
      questions.push(question);
      return Promise.resolve(confirmed);
    };
    initDiagram(root, readOptions(root), { fetch: answer(html), confirm });
    const remove = root.querySelector('.caelrik-diagram-delete[data-step="done"]');

    remove.requestSubmit();
    await wait();
    expect(questions[0]).toMatchObject({ question: 'Delete Account created? Its arrows are deleted too.', confirmLabel: 'Delete', danger: true });
    expect(calls).toHaveLength(0);

    confirmed = true;
    remove.requestSubmit();
    await said();
    expect(calls).toHaveLength(1);
    expect(calls[0].init.body.get('_method')).toBe('DELETE');
    expect(status()).toBe('Account created deleted.');
  });
});
