# Diagram

A flowchart laid out and drawn by PHP as an SVG, and written as text under it: steps, decisions and the arrows between them. Build it step by step or from your data; with JavaScript, steps light up, open a link or are chosen, and the diagram follows where a process stands. The order at the bottom moves on every few seconds: click a step to choose it.

<Demo name="diagram" :min-height="720" />

<<< @/demos/diagram.php

## Usage

```php
use Caelrik\Ui\Components\Diagram;

Diagram::make('signup')
    ->label('Sign-up')
    ->node('form', 'Fill in the form')
    ->node('valid', 'Is it valid?', 'decision')
    ->node('done', 'Account created', 'terminal', 'success')
    ->edge('form', 'valid')
    ->edge('valid', 'done', 'Yes')
    ->edge('valid', 'form', 'No');
```

- **`node($id, $text, $shape, $color, $url)`**: a step. Shapes: `box` (the default), `terminal` (a start or an end, rounded) and `decision` (a diamond). Colors: `primary`, `secondary`, `success`, `danger`, `warning`, `info`. Long texts wrap.
- **`edge($from, $to, $label)`**: an arrow, with an optional label such as "Yes".
- **`direction('right')`**: from left to right instead of downwards. Keep it for short flows: a wide drawing shrinks to fit its container.
- **`labels()`** translates the texts (`image`, `text`, `next`, `start`, `end`, `current`, `done`, `now`).

### From data

Steps and arrows can come from arrays or from database rows, instead of one call each:

```php
// Arrays, e.g. from a workflow's configuration or json_decode().
Diagram::make('signup')->label('Sign-up')
    ->nodes([
        ['id' => 'form', 'text' => 'Fill in the form'],
        ['id' => 'valid', 'text' => 'Is it valid?', 'shape' => 'decision'],
        ['id' => 'done', 'text' => 'Account created', 'shape' => 'terminal', 'color' => 'success'],
    ])
    ->edges([
        ['from' => 'form', 'to' => 'valid'],
        ['from' => 'valid', 'to' => 'done', 'label' => 'Yes'],
        ['from' => 'valid', 'to' => 'form', 'label' => 'No'],
    ]);

// Rows (arrays or objects): each says where it leads.
Diagram::make('order')->label('Order')
    ->fromRows($steps, id: 'id', text: 'name', next: 'next_steps', url: 'link');
```

- **`nodes()`** takes `id` and `text`, and optionally `shape`, `color` and `url`; **`edges()`** takes `from`, `to` and an optional `label`.
- **`fromRows($rows, id:, text:, next:, shape:, color:, url:)`** reads each row's fields (`id`, `text`, `next`, `shape` and `color` by default). The `next` field is one step's id, a list of ids (`['ship', 'wait']`), or labelled arrows (`['ship' => 'Yes', 'wait' => 'No']`). A row may lead to a step of a later row.

### Interaction

With JavaScript:

- **Hovering a step** highlights it, its arrows (in and out) and the steps they join; the rest fades. Hovering or focusing a step in "Steps as text" does the same, so keyboard users can follow the arrows too.
- **A step with a url** (`node(..., url: '/orders/12')`) opens it when clicked. In "Steps as text", the step is a link, even without JavaScript.
- **`selectable()`**: clicking another step sends `caelrik:select` from the diagram, with `{id, text}`. In "Steps as text", these steps are buttons that send the same event.

```js
document.getElementById('order').addEventListener('caelrik:select', (event) => {
  showDetails(event.detail.id); // 'stock'
});
```

### State and live data

**`state($current, $done)`** shows where a process stands: the current step has a thick outline, each step done a check mark. "Steps as text" writes it ("Is it valid? (Current step)", "(Done)", and `aria-current="step"`), and the drawing's name ends with "Current step: Is it valid?."

```php
Diagram::make('order')->label('Order 12')->fromRows($steps)
    ->state('stock', ['paid'])
    ->url('/orders/12/flow')->refresh(5);
```

- **From a script**, e.g. on a WebSocket message: `Caelrik.updateDiagram('order', {current: 'ship', done: ['paid', 'stock']})`.
- **`url()`** and **`refresh($seconds)`**: the diagram loads its endpoint, then again every few seconds (not while the page is hidden). The endpoint answers:
  - JSON, `{"current": "ship", "done": ["paid", "stock"]}`, when only the state changes;
  - HTML, the diagram rendered again with the same id (`echo Diagram::make('order')->...`), when its steps change. PHP lays it out again; "Steps as text" stays open if it was.

### The layout

The steps are placed in ranks: each step comes after every step that leads to it. An arrow that goes back to an earlier step (a loop, such as "No: fill in the form again") is dashed and drawn around the side. An arrow that skips ranks gets a lane of its own, so it does not cross the steps between. Each rank is ordered to cross fewer arrows.

It draws flowcharts; it is not a diagram editor, and very large graphs are better split into several diagrams.

## Accessibility

- **The drawing is an image** named by its caption ("Sign-up. The steps are written as text below.").
- **"Steps as text"** (a native disclosure under the caption) lists every step in order, marks the starts and the ends, and says where each arrow leads ("Yes: Account created · No: Fill in the form"), with links from step to step. It helps everyone who prefers reading to following arrows.
- **Colors are not the only sign**: shapes and texts say what a step is. Text keeps the page's text color; shapes and arrows keep 3:1 against the page, and forced-colors mode uses system colors.
- **The state is written**, not only drawn: "(Current step)" and "(Done)" in the text, `aria-current="step"` on the current step, and the current step in the drawing's name. The outline and the check mark are shapes, not colors.
- **Everything the pointer does, the keyboard does in "Steps as text"**: links for steps with a url, buttons for selectable steps, and focus highlights the step in the drawing.
- **Works without JavaScript, no inline styles**: the drawing is an SVG sized by attributes, laid out by PHP, which works under a strict Content Security Policy; the links, the state and the text are all there. JavaScript only adds the highlighting, the clicks and the live updates. A diagram library such as Mermaid adds `<style>` elements to its drawings, which such a policy blocks.
