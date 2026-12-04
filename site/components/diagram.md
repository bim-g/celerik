# Diagram

A flowchart laid out and drawn by PHP as an SVG, and written as text under it: steps, decisions and the arrows between them. Build it step by step or from your data, and let people add, change, link and delete its steps; with JavaScript, steps light up, open a link or are chosen, and the diagram follows where a process stands. The order at the bottom moves on every few seconds: click a step to choose it.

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

### Editing

With endpoints, people add, change, link and delete steps. PHP checks each request against the diagram's steps, your code saves it, and the diagram is drawn again by PHP: its layout follows every change.

Editing needs a server to save the steps, so this site has no live demo of it. The repository has complete examples, a leave request flow you can add to, change, link and delete:

- **Plain PHP**: `examples/plain/diagram.php` (the endpoints, steps kept in the session) and `examples/plain/pages/diagram.php` (the page). Run `php -S localhost:8000 examples/plain/index.php` and open `/diagram`.
- **Laravel**: `CaelrikDiagramController`, a `FlowStep` model and its migration, routes and a Blade view in `examples/laravel/`.
- **Symfony**: `CaelrikDiagramController`, a `FlowStep` entity and a Twig template in `examples/symfony/`.

Each one saves a step as a row (its text, shape, color, and the steps it leads to with their arrows' labels, as JSON), draws the diagram with `fromRows()`, and answers a refused change with a 422 for the script and a flash message for a page sent without JavaScript.

```php
use Caelrik\Ui\Components\Diagram;
use Caelrik\Ui\Data\InvalidStepChange;

// The page: the diagram, built from your saved steps.
$diagram = Diagram::make('signup')->label('Sign-up')
    ->fromRows($steps, next: 'next_steps')
    ->createUrl('/flows/1/steps')
    ->updateUrl('/flows/1/steps/{id}')        // PATCH by default
    ->deleteUrl('/flows/1/steps/{id}')        // DELETE by default
    ->csrf($token);

// POST /flows/1/steps
try {
    $step = $diagram->newStep($_POST);        // NewStep: text, shape, color, after, afterLabel, next
    $id = $flows->addStep($step);
} catch (InvalidStepChange $error) {
    http_response_code(422);
    echo json_encode($error->toArray());      // {"message": "..."}
    exit;
}
header('Location: /flows/1', true, 303);      // back to the page

// PATCH /flows/1/steps/{id}
$change = $diagram->stepChange($_POST, $id);  // StepChange: text, shape, color, next
```

- **`createUrl($url)`** adds an **Add a step** button. Its form has the step's text, shape and color, the step it comes after with that arrow's label, and the steps it leads to.
- **`updateUrl($url, $method)`** gives each step a **Change** button (a pencil beside it in "Steps as text", which is open), and clicking the step in the drawing opens the same form: its text, shape, color, and **Leads to**, every other step with a box (checked when an arrow goes to it) and its arrow's label. Checking a box links the two steps; unchecking it removes the arrow.
- **`deleteUrl($url, $method)`** adds a **Delete** button to each Change form. The step and its arrows are deleted after a confirmation. It needs `updateUrl()`.
- **`csrf($token, $field, $header)`** adds the token to every form, and to the header of the requests the script sends.
- **`stepChange($input, $id)`** and **`newStep($input)`** read a form (`$_POST`, `$request->all()`) and check it: a text of 200 characters at most, a known shape and color, and steps of this diagram (a step does not lead to itself). They throw `InvalidStepChange` otherwise; answer it with a 422 and `toArray()`. Its form stays open and its message is read. A diagram built without steps takes any step id: build the diagram first to check them against it.
- **The forms' fields**: `text`, `shape`, `color` (empty for none), `next[]` (the steps it leads to; the first value is empty, so an empty list is sent too), `arrow[<step id>]` (their labels), and for a new step `after` and `afterLabel`; with `_method` and the CSRF token.
- **The answer**: the diagram rendered again, or a redirect back to its page (the same code serves pages and scripts). The script finds the diagram by its id in the answer and puts it in place; the change is announced ("Is it valid? changed.") and focus returns to the step's Change button. It also sends `caelrik:diagramchange` from the diagram, with `{action, id, text}` (`action` is `add`, `change` or `delete`).
- **Without JavaScript**, the forms open (native popovers) and are sent as pages; the redirect brings the person back to the diagram, drawn again.

### The layout

The steps are placed in ranks: each step comes after every step that leads to it. An arrow that goes back to an earlier step (a loop, such as "No: fill in the form again") is dashed and drawn around the side. An arrow that skips ranks gets a lane of its own, so it does not cross the steps between. Each rank is ordered to cross fewer arrows.

Very large graphs are easier to read split into several diagrams.

## Accessibility

- **The drawing is an image** named by its caption ("Sign-up. The steps are written as text below.").
- **"Steps as text"** (a native disclosure under the caption) lists every step in order, marks the starts and the ends, and says where each arrow leads ("Yes: Account created · No: Fill in the form"), with links from step to step. It helps everyone who prefers reading to following arrows.
- **Colors are not the only sign**: shapes and texts say what a step is. Text keeps the page's text color; shapes and arrows keep 3:1 against the page, and forced-colors mode uses system colors.
- **The state is written**, not only drawn: "(Current step)" and "(Done)" in the text, `aria-current="step"` on the current step, and the current step in the drawing's name. The outline and the check mark are shapes, not colors.
- **Everything the pointer does, the keyboard does in "Steps as text"**: links for steps with a url, buttons for selectable steps, a Change button for each step of an editable diagram, and focus highlights the step in the drawing.
- **Editing is forms**: each field has its label (an arrow's label is named after the step it leads to, "Label of the arrow to Account created"), the forms are dialogs named by their title, a Delete is confirmed first, and each result is said in a status region. No step has to be dragged.
- **Works without JavaScript, no inline styles**: the drawing is an SVG sized by attributes, laid out by PHP, which works under a strict Content Security Policy; the links, the state and the text are all there. The editing forms work without JavaScript too; it adds the highlighting, the clicks, the live updates and editing in the page. A diagram library such as Mermaid adds `<style>` elements to its drawings, which such a policy blocks.
