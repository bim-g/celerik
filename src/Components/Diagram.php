<?php

declare(strict_types=1);

namespace Caelrik\Ui\Components;

use Caelrik\Ui\Component;
use Caelrik\Ui\Data\InvalidStepChange;
use Caelrik\Ui\Data\NewStep;
use Caelrik\Ui\Data\StepChange;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;
use Caelrik\Ui\Support\Url;
use InvalidArgumentException;
use LogicException;

/**
 * A flowchart laid out and drawn by PHP as an SVG, written as text, made interactive, live and
 * editable by a small script. Without JavaScript, the drawing, its links, its state and its
 * editing forms all work.
 * - Steps are laid out in ranks, downwards or to the right; an arrow that goes back (a loop)
 *   is drawn around the side. Each rank is ordered to cross fewer arrows.
 * - The SVG is an image named by the caption; under it, "Steps as text" lists every step and
 *   where each arrow leads ("Yes: Account created"), with links between the steps.
 * - Built step by step, or from data: nodes() and edges(), or fromRows() (database rows).
 * - With JavaScript, hovering a step (or focusing it in the text) highlights its arrows and the
 *   steps they join. A step with a url is a link; selectable() sends caelrik:select.
 * - state(): the current step and the steps done, also written as text; changed from a script
 *   (Caelrik.updateDiagram(id, {current: 'valid', done: ['form']})) or from url() + refresh().
 * - createUrl(), updateUrl() and deleteUrl(): steps are added, changed, linked and deleted
 *   with forms; the server checks them with newStep() and stepChange(), saves them, and
 *   answers with the diagram rendered again (or redirects back to its page).
 *
 *     Diagram::make('signup')->label('Sign-up')
 *         ->node('form', 'Fill in the form')
 *         ->node('valid', 'Is it valid?', shape: 'decision')
 *         ->node('done', 'Account created', shape: 'terminal', color: 'success')
 *         ->edge('form', 'valid')->edge('valid', 'done', 'Yes')->edge('valid', 'form', 'No');
 */
final class Diagram extends Component
{
    public const SHAPES = ['box', 'terminal', 'decision'];
    public const COLORS = ['primary', 'secondary', 'success', 'danger', 'warning', 'info'];
    public const DIRECTIONS = ['down', 'right'];
    public const LABELS = [
        'image' => '{label}. The steps are written as text below.',
        'text' => 'Steps as text',
        'next' => 'Next',
        'start' => 'Start',
        'end' => 'End',
        'current' => 'Current step',
        'done' => 'Done',
        'now' => 'Current step: {step}.',
        'add' => 'Add a step',
        'change' => 'Change {step}',
        'save' => 'Save',
        'delete' => 'Delete',
        'deleteStep' => 'Delete {step}',
        'confirmDelete' => 'Delete {step}? Its arrows are deleted too.',
        'cancel' => 'Cancel',
        'stepText' => 'Text',
        'shape' => 'Shape',
        'box' => 'Box',
        'terminal' => 'Start or end',
        'decision' => 'Decision',
        'color' => 'Color',
        'noColor' => 'None',
        'primary' => 'Primary',
        'secondary' => 'Secondary',
        'success' => 'Success',
        'danger' => 'Danger',
        'warning' => 'Warning',
        'info' => 'Info',
        'after' => 'Comes after',
        'noStep' => 'No step',
        'afterLabel' => 'Label of that arrow',
        'leadsTo' => 'Leads to',
        'arrowLabel' => 'Label of the arrow to {step}',
        'added' => '{step} added.',
        'changed' => '{step} changed.',
        'deleted' => '{step} deleted.',
        'failed' => 'The diagram could not be changed.',
        'invalid' => 'Write a text of 200 characters at most, and choose a shape, a color and steps of this diagram.',
    ];

    // Text: about 7 px a character at 13 px, 16 px a line; lines wrap at 22 characters.
    private const CHAR = 7.2;
    private const LINE = 16;
    private const WRAP = 22;
    private const PAD = 16;
    // Waypoints' ids start with a character no step id can hold in HTML.
    private const WAYPOINT = "\0";

    private string $label = '';
    private string $direction = 'down';

    /** @var array<string, array{text: string, shape: string, color: ?string, url: ?string}> */
    private array $nodes = [];

    private ?string $current = null;

    /** @var list<string> */
    private array $done = [];

    private ?string $url = null;
    private ?int $refresh = null;
    private bool $selectable = false;
    private ?string $updateUrl = null;
    private string $updateMethod = 'PATCH';
    private ?string $createUrl = null;
    private ?string $deleteUrl = null;
    private string $deleteMethod = 'DELETE';
    private ?string $csrfToken = null;
    private string $csrfField = '_token';
    private string $csrfHeader = 'X-CSRF-TOKEN';

    /** @var list<array{from: string, to: string, label: ?string}> */
    private array $edges = [];

    /** @var array<string, string> */
    private array $labels = self::LABELS;

    public static function name(): string
    {
        return 'diagram';
    }

    /**
     * The caption, and the image's name.
     */
    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /**
     * down (default) or right.
     */
    public function direction(string $direction): self
    {
        if (!in_array($direction, self::DIRECTIONS, true)) {
            throw new InvalidArgumentException(sprintf('Unknown diagram direction "%s".', $direction));
        }
        $this->direction = $direction;

        return $this;
    }

    /**
     * A step: a box (default), a terminal (start or end, rounded) or a decision (a diamond).
     * With a url, the step is a link (relative, http or https).
     */
    public function node(
        string $id,
        string $text,
        string $shape = 'box',
        ?string $color = null,
        ?string $url = null,
    ): self {
        if ($id === '') {
            throw new InvalidArgumentException('A diagram step needs an id.');
        }
        if (isset($this->nodes[$id])) {
            throw new InvalidArgumentException(sprintf('There is already a step "%s".', $id));
        }
        if (trim($text) === '') {
            throw new InvalidArgumentException('A diagram step needs a text.');
        }
        if (!in_array($shape, self::SHAPES, true)) {
            throw new InvalidArgumentException(sprintf('Unknown diagram shape "%s".', $shape));
        }
        if ($color !== null && !in_array($color, self::COLORS, true)) {
            throw new InvalidArgumentException(sprintf('Unknown diagram color "%s".', $color));
        }
        $this->nodes[$id] = [
            'text' => $text,
            'shape' => $shape,
            'color' => $color,
            'url' => $url === null ? null : Url::safe($url),
        ];

        return $this;
    }

    /**
     * Steps from arrays: ['id' => 'form', 'text' => 'Fill in the form', 'shape' => ..., 'color' => ...,
     * 'url' => ...]; only id and text are needed.
     *
     * @param iterable<array<string, mixed>> $nodes
     */
    public function nodes(iterable $nodes): self
    {
        foreach ($nodes as $node) {
            $this->node(
                self::scalar($node['id'] ?? null) ?? '',
                self::scalar($node['text'] ?? null) ?? '',
                self::scalar($node['shape'] ?? null) ?? 'box',
                self::scalar($node['color'] ?? null),
                self::scalar($node['url'] ?? null),
            );
        }

        return $this;
    }

    /**
     * Arrows from arrays: ['from' => 'valid', 'to' => 'done', 'label' => 'Yes'].
     *
     * @param iterable<array<string, mixed>> $edges
     */
    public function edges(iterable $edges): self
    {
        foreach ($edges as $edge) {
            $this->edge(
                self::scalar($edge['from'] ?? null) ?? '',
                self::scalar($edge['to'] ?? null) ?? '',
                self::scalar($edge['label'] ?? null),
            );
        }

        return $this;
    }

    /**
     * Steps and their arrows from rows (arrays, or objects with public properties), such as
     * database rows. The next field holds the step(s) it leads to: an id, a list of ids, or
     * labelled arrows as [id => label] (['done' => 'Yes', 'form' => 'No'], or [12 => 'Yes'] with
     * numeric ids).
     *
     * @param iterable<array<string, mixed>|object> $rows
     */
    public function fromRows(
        iterable $rows,
        string $id = 'id',
        string $text = 'text',
        string $next = 'next',
        ?string $shape = 'shape',
        ?string $color = 'color',
        ?string $url = null,
    ): self {
        $edges = [];
        foreach ($rows as $row) {
            $field = static function (?string $key) use ($row): mixed {
                if ($key === null) {
                    return null;
                }

                return is_array($row) ? ($row[$key] ?? null) : ($row->{$key} ?? null);
            };
            $step = self::scalar($field($id)) ?? '';
            $this->node(
                $step,
                self::scalar($field($text)) ?? '',
                self::scalar($field($shape)) ?? 'box',
                self::scalar($field($color)),
                self::scalar($field($url)),
            );
            $targets = $field($next);
            if (is_array($targets)) {
                // A list holds ids; any other array is [id => label], numeric ids included.
                $labelled = !array_is_list($targets);
                foreach ($targets as $key => $value) {
                    $edges[] = $labelled
                        ? [$step, (string) $key, self::scalar($value)]
                        : [$step, self::scalar($value) ?? '', null];
                }
            } elseif (self::scalar($targets) !== null) {
                $edges[] = [$step, (string) self::scalar($targets), null];
            }
        }
        // Arrows once every step is known: a row may lead to a later one.
        foreach ($edges as [$from, $to, $label]) {
            $this->edge($from, $to, $label);
        }

        return $this;
    }

    /**
     * Where a process stands: the current step and the steps done. They are marked in the
     * drawing (a thicker outline, a check mark) and written in the text.
     *
     * @param list<string> $done
     */
    public function state(?string $current = null, array $done = []): self
    {
        $this->current = $current === '' ? null : $current;
        $this->done = array_values(array_unique(array_map('strval', $done)));

        return $this;
    }

    /**
     * An endpoint the diagram follows: it answers {"current": "valid", "done": ["form"]} when
     * the state changes, or the diagram rendered again (HTML, the same id) when its steps do.
     */
    public function url(string $url): self
    {
        $safe = Url::safe($url);
        if ($safe === null) {
            throw new InvalidArgumentException(sprintf('Unsafe diagram url "%s".', $url));
        }
        $this->url = $safe;

        return $this;
    }

    /**
     * Loads url() again every $seconds, not while the page is hidden.
     */
    public function refresh(int $seconds): self
    {
        if ($seconds < 1) {
            throw new InvalidArgumentException('A diagram refreshes every second at most.');
        }
        $this->refresh = $seconds;

        return $this;
    }

    /**
     * Steps without a url can be chosen: clicking one in the drawing, or its button in the text,
     * sends caelrik:select ({id, text}) from the diagram.
     */
    public function selectable(bool $selectable = true): self
    {
        $this->selectable = $selectable;

        return $this;
    }

    /**
     * Makes the steps changeable, and where a change is sent, e.g. '/flows/1/steps/{id}' ({id}
     * is the step's id): a form-encoded POST with `text`, `shape`, `color`, `next[]` (the steps
     * it leads to) and `arrow[<step id>]` (their labels), `_method` and the CSRF token. Read it
     * with stepChange(); refuse it with a 422 and InvalidStepChange::toArray(). Each step gets
     * a Change form (in Steps as text; with JavaScript, clicking the step opens it too).
     */
    public function updateUrl(string $url, string $method = 'PATCH'): self
    {
        $method = strtoupper($method);
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            throw new InvalidArgumentException(sprintf('Changes are sent with POST, PUT or PATCH, not %s.', $method));
        }
        $this->updateUrl = $url;
        $this->updateMethod = $method;

        return $this;
    }

    /**
     * Adds an "Add a step" button, whose form is sent to this URL: a form-encoded POST with
     * `text`, `shape`, `color`, `after` (the step it comes after) and `afterLabel`, `next[]` and
     * `arrow[<step id>]`, and the CSRF token. Read it with newStep() and give the step an id.
     */
    public function createUrl(string $url): self
    {
        $this->createUrl = $url;

        return $this;
    }

    /**
     * Adds a Delete button to each step's Change form, sent to this URL ({id} is the step's id)
     * after a confirmation, with `_method` and the CSRF token: delete the step and its arrows.
     * Needs updateUrl().
     */
    public function deleteUrl(string $url, string $method = 'DELETE'): self
    {
        $method = strtoupper($method);
        if (!in_array($method, ['POST', 'DELETE'], true)) {
            throw new InvalidArgumentException(sprintf('Deletions are sent with POST or DELETE, not %s.', $method));
        }
        $this->deleteUrl = $url;
        $this->deleteMethod = $method;

        return $this;
    }

    public function csrf(string $token, string $field = '_token', string $header = 'X-CSRF-TOKEN'): self
    {
        $this->csrfToken = $token;
        $this->csrfField = $field;
        $this->csrfHeader = $header;

        return $this;
    }

    /**
     * Reads and checks a Change form ($_POST, $request->all()...) against this diagram's steps:
     * the step ($id) cannot lead to itself, nor to a step the diagram does not have.
     *
     * @param array<mixed> $input
     *
     * @throws InvalidStepChange
     */
    public function stepChange(array $input, ?string $id = null): StepChange
    {
        [$text, $shape, $color] = $this->readStep($input);

        return new StepChange($text, $shape, $color, $this->readNext($input, $id));
    }

    /**
     * Reads and checks an Add a step form against this diagram's steps.
     *
     * @param array<mixed> $input
     *
     * @throws InvalidStepChange
     */
    public function newStep(array $input): NewStep
    {
        [$text, $shape, $color] = $this->readStep($input);
        $after = self::scalar($input['after'] ?? null);
        if ($after !== null && !$this->knows($after)) {
            throw new InvalidStepChange($this->labels['invalid']);
        }

        return new NewStep(
            $text,
            $shape,
            $color,
            $after,
            $after === null ? null : $this->readLabel($input['afterLabel'] ?? null),
            $this->readNext($input, null),
        );
    }

    /**
     * @param array<mixed> $input
     *
     * @return array{string, string, ?string}
     */
    private function readStep(array $input): array
    {
        $text = is_string($input['text'] ?? null) ? trim($input['text']) : '';
        $shape = $input['shape'] ?? 'box';
        $color = $input['color'] ?? '';
        if (
            $text === '' || mb_strlen($text) > 200
            || !in_array($shape, self::SHAPES, true)
            || ($color !== '' && !in_array($color, self::COLORS, true))
        ) {
            throw new InvalidStepChange($this->labels['invalid']);
        }

        return [$text, $shape, $color === '' ? null : $color];
    }

    /**
     * The checked steps of "Leads to" and their arrows' labels. The form's first value is
     * empty: it says the list was sent, even with none checked.
     *
     * @param array<mixed> $input
     *
     * @return array<string, ?string>
     */
    private function readNext(array $input, ?string $id): array
    {
        $next = $input['next'] ?? [];
        $labels = $input['arrow'] ?? [];
        if (!is_array($next) || !is_array($labels)) {
            throw new InvalidStepChange($this->labels['invalid']);
        }
        $steps = [];
        foreach ($next as $step) {
            if ($step === '') {
                continue;
            }
            if (!is_string($step) || $step === $id || !$this->knows($step)) {
                throw new InvalidStepChange($this->labels['invalid']);
            }
            $steps[$step] = $this->readLabel($labels[$step] ?? null);
        }

        return $steps;
    }

    private function readLabel(mixed $label): ?string
    {
        if ($label === null) {
            return null;
        }
        if (!is_string($label) || mb_strlen(trim($label)) > 100) {
            throw new InvalidStepChange($this->labels['invalid']);
        }

        return trim($label) === '' ? null : trim($label);
    }

    // A diagram built without steps (only to read a request) takes any step id.
    private function knows(string $step): bool
    {
        return $this->nodes === [] ? strlen($step) <= 200 : isset($this->nodes[$step]);
    }

    /**
     * An arrow from one step to another, with an optional label ("Yes").
     */
    public function edge(string $from, string $to, ?string $label = null): self
    {
        if ($from === $to) {
            throw new InvalidArgumentException(sprintf('Step "%s" cannot lead to itself.', $from));
        }
        $this->edges[] = ['from' => $from, 'to' => $to, 'label' => $label === '' ? null : $label];

        return $this;
    }

    /**
     * @param array<string, string> $labels
     */
    public function labels(array $labels): self
    {
        foreach ($labels as $key => $text) {
            if (!array_key_exists($key, self::LABELS)) {
                throw new InvalidArgumentException(sprintf('Unknown diagram label "%s".', $key));
            }
            $this->labels[$key] = $text;
        }

        return $this;
    }

    public function toArray(): array
    {
        return array_filter([
            'url' => $this->url,
            'refresh' => $this->url === null ? null : $this->refresh,
            'selectable' => $this->selectable ?: null,
            'editable' => $this->editable() ?: null,
            'csrf' => $this->editable() && $this->csrfToken !== null
                ? ['field' => $this->csrfField, 'token' => $this->csrfToken, 'header' => $this->csrfHeader]
                : null,
            'labels' => [
                'image' => $this->imageName(),
                'now' => $this->labels['now'],
                'current' => $this->labels['current'],
                'done' => $this->labels['done'],
                ...($this->editable() ? array_intersect_key($this->labels, array_flip([
                    'delete', 'cancel', 'confirmDelete', 'added', 'changed', 'deleted', 'failed',
                ])) : []),
            ],
        ], static fn (mixed $value): bool => $value !== null);
    }

    private function editable(): bool
    {
        return $this->updateUrl !== null || $this->createUrl !== null;
    }

    public function render(): string
    {
        if (trim($this->label) === '') {
            throw new LogicException(sprintf('Diagram "%s" needs a label.', $this->id));
        }
        if ($this->nodes === []) {
            throw new LogicException(sprintf('Diagram "%s" has no step.', $this->id));
        }
        foreach ($this->edges as $edge) {
            foreach ([$edge['from'], $edge['to']] as $end) {
                if (!isset($this->nodes[$end])) {
                    throw new LogicException(sprintf(
                        'An arrow of diagram "%s" joins an unknown step "%s".',
                        $this->id,
                        $end,
                    ));
                }
            }
        }
        if ($this->deleteUrl !== null && $this->updateUrl === null) {
            throw new LogicException(sprintf(
                'Diagram "%s" deletes steps from their Change form: it needs updateUrl().',
                $this->id,
            ));
        }
        foreach ([...($this->current === null ? [] : [$this->current]), ...$this->done] as $step) {
            if (!isset($this->nodes[$step])) {
                throw new LogicException(sprintf(
                    'The state of diagram "%s" names an unknown step "%s".',
                    $this->id,
                    $step,
                ));
            }
        }

        [$ranks, $back] = $this->ranks();
        // An arrow across several ranks passes through a waypoint in each rank between, so
        // the ordering gives it a lane of its own instead of drawing it through a step.
        $chains = [];
        $segments = [];
        foreach ($this->edges as $index => $edge) {
            if (isset($back[$index])) {
                continue;
            }
            $points = [$edge['from']];
            for ($r = $ranks[$edge['from']] + 1; $r < $ranks[$edge['to']]; $r++) {
                $waypoint = self::WAYPOINT . $index . ':' . $r;
                $ranks[$waypoint] = $r;
                $points[] = $waypoint;
            }
            $points[] = $edge['to'];
            $chains[$index] = $points;
            for ($i = 1; $i < count($points); $i++) {
                $segments[] = [$points[$i - 1], $points[$i]];
            }
        }
        $order = $this->order($ranks, $segments);
        [$boxes, $width, $height] = $this->place($order);

        return Html::tag('figure', $this->rootAttributes(['caelrik-diagram']), Html::tag(
            'div',
            ['class' => 'caelrik-diagram-scroll'],
            $this->svg($boxes, $back, $chains, $width, $height),
        ) . Html::tag('figcaption', ['class' => 'caelrik-diagram-caption'], Html::escape($this->label))
            . $this->addForm()
            . $this->text($order)
            . $this->changeForms()
            . ($this->editable() ? Html::tag('p', [
                'class' => 'visually-hidden',
                'role' => 'status',
                'data-caelrik-diagram-status' => true,
            ], '') : ''));
    }

    private function changeForms(): string
    {
        if ($this->updateUrl === null) {
            return '';
        }
        $forms = '';
        foreach (array_keys($this->nodes) as $id) {
            $forms .= $this->changeForm((string) $id);
        }

        return Html::tag('div', ['class' => 'caelrik-diagram-forms'], $forms);
    }

    /**
     * The Add a step button and its form, in a popover: sent as a page without JavaScript.
     */
    private function addForm(): string
    {
        if ($this->createUrl === null) {
            return '';
        }
        $popover = $this->id . '-add';
        $steps = ['' => $this->labels['noStep']];
        foreach ($this->nodes as $id => $node) {
            $steps[(string) $id] = $node['text'];
        }

        return Html::tag('div', ['class' => 'caelrik-diagram-tools'], Html::tag('button', [
            'type' => 'button',
            'class' => 'btn btn-sm btn-outline-secondary caelrik-action-button caelrik-diagram-add',
            'popovertarget' => $popover,
        ], Icon::beside(Icon::make('plus-lg'), Html::escape($this->labels['add']))) . $this->popover(
            $popover,
            $this->labels['add'],
            Html::tag('form', [
                'action' => $this->createUrl,
                'method' => 'post',
                'data-caelrik-diagram-add' => true,
            ], $this->hidden('POST')
                . $this->stepFields($popover, '', 'box', null)
                . $this->select($popover, 'after', $this->labels['after'], $steps, '')
                . $this->input($popover, 'afterLabel', $this->labels['afterLabel'], '')
                . $this->leadsTo($popover, null)
                . $this->submit($this->labels['add'])),
        ));
    }

    /**
     * A step's Change form, in a popover opened from its button in Steps as text (and, with
     * JavaScript, by clicking the step), with its Delete form under it.
     */
    private function changeForm(string $id): string
    {
        $node = $this->nodes[$id];
        $popover = $this->formId($id);
        $form = Html::tag('form', [
            'class' => 'caelrik-diagram-change-form',
            'action' => str_replace('{id}', rawurlencode($id), (string) $this->updateUrl),
            'method' => 'post',
            'data-step' => $id,
        ], $this->hidden($this->updateMethod)
            . $this->stepFields($popover, $node['text'], $node['shape'], $node['color'])
            . $this->leadsTo($popover, $id)
            . $this->submit($this->labels['save']));
        $delete = $this->deleteUrl === null ? '' : Html::tag('form', [
            'class' => 'caelrik-diagram-delete',
            'action' => str_replace('{id}', rawurlencode($id), $this->deleteUrl),
            'method' => 'post',
            'data-step' => $id,
        ], $this->hidden($this->deleteMethod) . Html::tag(
            'button',
            ['type' => 'submit', 'class' => 'btn btn-outline-danger btn-sm caelrik-action-button'],
            Icon::beside(Icon::make('trash'), Html::escape($this->labels['delete']))
            . Html::tag('span', ['class' => 'visually-hidden'], Html::escape(
                ' ' . strtr($this->labels['deleteStep'], ['{step}' => $node['text']]),
            )),
        ));

        return $this->popover($popover, strtr($this->labels['change'], ['{step}' => $node['text']]), $form . $delete);
    }

    private function popover(string $id, string $title, string $content): string
    {
        return Html::tag('div', [
            'id' => $id,
            'class' => 'caelrik-diagram-form',
            'popover' => true,
            'role' => 'dialog',
            'aria-labelledby' => $id . '-title',
        ], Html::tag('p', [
            'class' => 'caelrik-diagram-form-title',
            'id' => $id . '-title',
        ], Html::escape($title)) . $content);
    }

    private function stepFields(string $form, string $text, string $shape, ?string $color): string
    {
        $colors = ['' => $this->labels['noColor']];
        foreach (self::COLORS as $name) {
            $colors[$name] = $this->labels[$name];
        }
        $shapes = [];
        foreach (self::SHAPES as $name) {
            $shapes[$name] = $this->labels[$name];
        }

        return $this->input($form, 'text', $this->labels['stepText'], $text, [
            'required' => true,
            'maxlength' => '200',
            'autocomplete' => 'off',
        ]) . $this->select($form, 'shape', $this->labels['shape'], $shapes, $shape)
            . $this->select($form, 'color', $this->labels['color'], $colors, $color ?? '');
    }

    /**
     * "Leads to": every other step, checked when an arrow goes to it, with its arrow's label.
     */
    private function leadsTo(string $form, ?string $id): string
    {
        $arrows = [];
        foreach ($this->edges as $edge) {
            if ($edge['from'] === $id) {
                $arrows[$edge['to']] = $edge['label'] ?? '';
            }
        }
        $rows = '';
        foreach ($this->nodes as $other => $node) {
            $other = (string) $other;
            if ($other === $id) {
                continue;
            }
            $box = $form . '-next-' . $this->part($other);
            $check = Html::tag('input', [
                'type' => 'checkbox',
                'class' => 'form-check-input',
                'id' => $box,
                'name' => 'next[]',
                'value' => $other,
                'checked' => isset($arrows[$other]),
            ]) . Html::tag('label', ['class' => 'form-check-label small', 'for' => $box], Html::escape($node['text']));
            $rows .= Html::tag('div', ['class' => 'caelrik-diagram-next'], Html::tag(
                'div',
                ['class' => 'form-check'],
                $check,
            ) . Html::tag('input', [
                    'type' => 'text',
                    'class' => 'form-control form-control-sm',
                    'name' => 'arrow[' . $other . ']',
                    'value' => $arrows[$other] ?? '',
                    'maxlength' => '100',
                    'autocomplete' => 'off',
                    'aria-label' => strtr($this->labels['arrowLabel'], ['{step}' => $node['text']]),
                ]));
        }
        if ($rows === '') {
            return '';
        }

        // The list right after the legend: Bootstrap floats a legend and clears only what follows it.
        return Html::tag('fieldset', ['class' => 'caelrik-diagram-leads mb-3'], Html::tag(
            'legend',
            ['class' => 'form-label small mb-1'],
            Html::escape($this->labels['leadsTo']),
        ) . Html::tag('div', ['class' => 'caelrik-diagram-leads-list'], $rows)
            . Html::tag('input', ['type' => 'hidden', 'name' => 'next[]', 'value' => '']));
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function input(string $form, string $name, string $label, string $value, array $extra = []): string
    {
        return Html::tag('div', ['class' => 'mb-2'], Html::tag(
            'label',
            ['class' => 'form-label small mb-1', 'for' => $form . '-' . $name],
            Html::escape($label),
        ) . Html::tag('input', array_merge([
            'type' => 'text',
            'class' => 'form-control form-control-sm',
            'id' => $form . '-' . $name,
            'name' => $name,
            'value' => $value,
        ], $extra)));
    }

    /**
     * @param array<string, string> $options
     */
    private function select(string $form, string $name, string $label, array $options, string $value): string
    {
        $items = '';
        foreach ($options as $key => $text) {
            $items .= Html::tag('option', [
                'value' => (string) $key,
                'selected' => (string) $key === $value,
            ], Html::escape($text));
        }

        return Html::tag('div', ['class' => 'mb-2'], Html::tag(
            'label',
            ['class' => 'form-label small mb-1', 'for' => $form . '-' . $name],
            Html::escape($label),
        ) . Html::tag('select', [
            'class' => 'form-select form-select-sm',
            'id' => $form . '-' . $name,
            'name' => $name,
        ], $items));
    }

    private function submit(string $label): string
    {
        return Html::tag('button', ['type' => 'submit', 'class' => 'btn btn-primary btn-sm'], Html::escape($label));
    }

    /**
     * A form's hidden method (other than POST) and CSRF token.
     */
    private function hidden(string $method): string
    {
        $fields = $method === 'POST' ? '' : Html::tag('input', [
            'type' => 'hidden',
            'name' => '_method',
            'value' => $method,
        ]);
        if ($this->csrfToken !== null) {
            $fields .= Html::tag('input', [
                'type' => 'hidden',
                'name' => $this->csrfField,
                'value' => $this->csrfToken,
            ]);
        }

        return $fields;
    }

    private function formId(string $id): string
    {
        return $this->id . '-change-' . $this->part($id);
    }

    /**
     * Each step's rank: the longest way to it from a step nothing leads to. Arrows that go
     * back to a step on the current way (loops) are left out of the ranking.
     *
     * @return array{array<string, int>, array<int, true>}
     */
    private function ranks(): array
    {
        $out = [];
        foreach ($this->edges as $index => $edge) {
            $out[$edge['from']][] = $index;
        }
        // Loops: depth-first from each step in order, an arrow to a step still on the way.
        $back = [];
        $state = [];
        $visit = function (string $id) use (&$visit, &$state, &$back, $out): void {
            $state[$id] = 1;
            foreach ($out[$id] ?? [] as $index) {
                $to = $this->edges[$index]['to'];
                if (($state[$to] ?? 0) === 1) {
                    $back[$index] = true;
                } elseif (!isset($state[$to])) {
                    $visit($to);
                }
            }
            $state[$id] = 2;
        };
        $incoming = [];
        foreach ($this->edges as $edge) {
            $incoming[$edge['to']] = true;
        }
        foreach (array_keys($this->nodes) as $id) {
            if (!isset($incoming[$id]) && !isset($state[$id])) {
                $visit((string) $id);
            }
        }
        foreach (array_keys($this->nodes) as $id) {
            if (!isset($state[$id])) {
                $visit((string) $id);
            }
        }

        $rank = array_fill_keys(array_map('strval', array_keys($this->nodes)), 0);
        // Longest path: relax the forward arrows as many times as there are steps.
        for ($pass = 0; $pass < count($this->nodes); $pass++) {
            $changed = false;
            foreach ($this->edges as $index => $edge) {
                if (!isset($back[$index]) && $rank[$edge['to']] < $rank[$edge['from']] + 1) {
                    $rank[$edge['to']] = $rank[$edge['from']] + 1;
                    $changed = true;
                }
            }
            if (!$changed) {
                break;
            }
        }

        return [$rank, $back];
    }

    /**
     * The steps (and waypoints) of each rank, ordered by the mean place of what leads to them.
     *
     * @param array<string, int> $ranks
     * @param list<array{string, string}> $segments
     *
     * @return list<list<string>>
     */
    private function order(array $ranks, array $segments): array
    {
        $order = [];
        foreach ($ranks as $id => $rank) {
            $order[$rank][] = (string) $id;
        }
        ksort($order);
        $order = array_values($order);
        for ($sweep = 0; $sweep < 2; $sweep++) {
            $place = [];
            foreach ($order as $rank) {
                foreach ($rank as $index => $id) {
                    $place[$id] = $index;
                }
            }
            for ($r = 1; $r < count($order); $r++) {
                $keys = [];
                foreach ($order[$r] as $index => $id) {
                    $sources = [];
                    foreach ($segments as [$from, $to]) {
                        if ($to === $id) {
                            $sources[] = $place[$from];
                        }
                    }
                    $keys[$id] = [$sources === [] ? $index : array_sum($sources) / count($sources), $index];
                }
                usort($order[$r], static fn (string $a, string $b): int => $keys[$a] <=> $keys[$b]);
                foreach ($order[$r] as $index => $id) {
                    $place[$id] = $index;
                }
            }
        }

        return $order;
    }

    /**
     * The center and size of each step, and the drawing's size.
     *
     * @param list<list<string>> $order
     *
     * @return array{array<string, array{x: float, y: float, w: float, h: float, lines: list<string>}>, float, float}
     */
    private function place(array $order): array
    {
        $down = $this->direction === 'down';
        $sizes = [];
        foreach ($order as $rank) {
            foreach ($rank as $id) {
                if (str_starts_with($id, self::WAYPOINT)) {
                    // A lane for an arrow: narrow along the rank, no depth.
                    $sizes[$id] = ['w' => $down ? 16.0 : 0.0, 'h' => $down ? 0.0 : 16.0, 'lines' => []];
                    continue;
                }
                $lines = explode("\n", wordwrap($this->nodes[$id]['text'], self::WRAP, "\n", true));
                $w = max(96.0, max(array_map('mb_strlen', $lines)) * self::CHAR + 2 * self::PAD);
                $h = count($lines) * self::LINE + 20.0;
                if ($this->nodes[$id]['shape'] === 'decision') {
                    $w *= 1.5;
                    $h = $h * 1.6 + 8;
                }
                $sizes[$id] = ['w' => $w, 'h' => $h, 'lines' => $lines];
            }
        }
        // Along a rank: the steps side by side; across ranks: room for arrows and their labels.
        $gapIn = $down ? 40.0 : 28.0;
        $gapAcross = $down ? 56.0 : 80.0;
        $spans = [];
        $depths = [];
        foreach ($order as $r => $rank) {
            $spans[$r] = -$gapIn;
            $depths[$r] = 0.0;
            foreach ($rank as $id) {
                $spans[$r] += ($down ? $sizes[$id]['w'] : $sizes[$id]['h']) + $gapIn;
                $depths[$r] = max($depths[$r], $down ? $sizes[$id]['h'] : $sizes[$id]['w']);
            }
        }
        $span = max($spans);
        $boxes = [];
        $across = 0.0;
        foreach ($order as $r => $rank) {
            $along = ($span - $spans[$r]) / 2;
            foreach ($rank as $id) {
                $size = $sizes[$id];
                $length = $down ? $size['w'] : $size['h'];
                $center = [$along + $length / 2, $across + $depths[$r] / 2];
                $boxes[$id] = [
                    'x' => $down ? $center[0] : $center[1],
                    'y' => $down ? $center[1] : $center[0],
                    'w' => $size['w'],
                    'h' => $size['h'],
                    'lines' => $size['lines'],
                ];
                $along += $length + $gapIn;
            }
            $across += $depths[$r] + $gapAcross;
        }
        $across -= $gapAcross;

        return [$boxes, $down ? $span : $across, $down ? $across : $span];
    }

    /**
     * @param array<string, array{x: float, y: float, w: float, h: float, lines: list<string>}> $boxes
     * @param array<int, true> $back
     * @param array<int, list<string>> $chains the steps and waypoints of each forward arrow
     */
    private function svg(array $boxes, array $back, array $chains, float $width, float $height): string
    {
        $margin = 12.0;
        // Loops go around the side: room for them.
        $side = $back === [] ? 0.0 : 64.0;
        $down = $this->direction === 'down';
        $dx = $margin;
        $dy = $margin;
        $arrowId = $this->id . '-arrow';

        $edges = '';
        $labels = '';
        foreach ($this->edges as $index => $edge) {
            $a = $boxes[$edge['from']];
            $b = $boxes[$edge['to']];
            if (isset($back[$index])) {
                // Out of the side of the step, around, into the side of the earlier step.
                if ($down) {
                    [$x1, $y1] = [$a['x'] + $a['w'] / 2, $a['y']];
                    [$x2, $y2] = [$b['x'] + $b['w'] / 2, $b['y']];
                    $bend = max($x1, $x2) + 48;
                    $points = [$x1, $y1, $bend, $y1, $bend, $y2, $x2, $y2];
                    $path = sprintf('M%s %sC%s %s %s %s %s %s', ...self::ns($points, $dx, $dy));
                    $at = [$bend - 12, ($y1 + $y2) / 2];
                } else {
                    [$x1, $y1] = [$a['x'], $a['y'] + $a['h'] / 2];
                    [$x2, $y2] = [$b['x'], $b['y'] + $b['h'] / 2];
                    $bend = max($y1, $y2) + 48;
                    $points = [$x1, $y1, $x1, $bend, $x2, $bend, $x2, $y2];
                    $path = sprintf('M%s %sC%s %s %s %s %s %s', ...self::ns($points, $dx, $dy));
                    $at = [($x1 + $x2) / 2, $bend - 12];
                }
            } else {
                // Out of the step, through its waypoints, into the next step.
                $points = [$down ? [$a['x'], $a['y'] + $a['h'] / 2] : [$a['x'] + $a['w'] / 2, $a['y']]];
                foreach (array_slice($chains[$index], 1, -1) as $waypoint) {
                    $points[] = [$boxes[$waypoint]['x'], $boxes[$waypoint]['y']];
                }
                $points[] = $down ? [$b['x'], $b['y'] - $b['h'] / 2] : [$b['x'] - $b['w'] / 2, $b['y']];
                $path = sprintf('M%s %s', ...self::ns($points[0], $dx, $dy));
                for ($i = 1; $i < count($points); $i++) {
                    [$x1, $y1] = $points[$i - 1];
                    [$x2, $y2] = $points[$i];
                    $curve = $down
                        ? [$x1, ($y1 + $y2) / 2, $x2, ($y1 + $y2) / 2, $x2, $y2]
                        : [($x1 + $x2) / 2, $y1, ($x1 + $x2) / 2, $y2, $x2, $y2];
                    $path .= sprintf('C%s %s %s %s %s %s', ...self::ns($curve, $dx, $dy));
                }
                // The label on the first part of the arrow.
                $at = [($points[0][0] + $points[1][0]) / 2, ($points[0][1] + $points[1][1]) / 2];
            }
            $edges .= Html::tag('path', [
                'class' => 'caelrik-diagram-edge' . (isset($back[$index]) ? ' is-loop' : ''),
                'd' => $path,
                'marker-end' => 'url(#' . $arrowId . ')',
                'data-from' => $edge['from'],
                'data-to' => $edge['to'],
            ], '');
            if ($edge['label'] !== null) {
                $w = mb_strlen($edge['label']) * 6.6 + 12;
                $labels .= Html::tag('g', [
                    'class' => 'caelrik-diagram-edge-label',
                    'data-from' => $edge['from'],
                    'data-to' => $edge['to'],
                ], Html::tag('rect', [
                    'x' => self::n($at[0] - $w / 2 + $dx),
                    'y' => self::n($at[1] - 9 + $dy),
                    'width' => self::n($w),
                    'height' => '18',
                    'rx' => '4',
                ], '') . Html::tag('text', [
                    'x' => self::n($at[0] + $dx),
                    'y' => self::n($at[1] + $dy),
                    'text-anchor' => 'middle',
                    'dominant-baseline' => 'central',
                ], Html::escape($edge['label'])));
            }
        }

        $nodes = '';
        foreach ($boxes as $id => $box) {
            // Numeric ids ("12") are integer keys in PHP arrays.
            $id = (string) $id;
            if (str_starts_with($id, self::WAYPOINT)) {
                continue;
            }
            $node = $this->nodes[$id];
            $x = $box['x'] + $dx;
            $y = $box['y'] + $dy;
            $class = 'caelrik-diagram-shape caelrik-diagram-' . ($node['color'] ?? 'default');
            [$halfW, $halfH] = [$box['w'] / 2, $box['h'] / 2];
            $shape = match ($node['shape']) {
                'decision' => Html::tag('polygon', ['class' => $class, 'points' => sprintf(
                    '%s,%s %s,%s %s,%s %s,%s',
                    ...self::ns([$x, $y - $halfH, $x + $halfW, $y, $x, $y + $halfH, $x - $halfW, $y], 0, 0),
                )], ''),
                default => Html::tag('rect', [
                    'class' => $class,
                    'x' => self::n($x - $box['w'] / 2),
                    'y' => self::n($y - $box['h'] / 2),
                    'width' => self::n($box['w']),
                    'height' => self::n($box['h']),
                    'rx' => $node['shape'] === 'terminal' ? self::n($box['h'] / 2) : '6',
                ], ''),
            };
            $first = $y - (count($box['lines']) - 1) * self::LINE / 2;
            $tspans = '';
            foreach ($box['lines'] as $line => $text) {
                $tspans .= Html::tag('tspan', [
                    'x' => self::n($x),
                    'y' => self::n($first + $line * self::LINE),
                ], Html::escape($text));
            }
            $text = Html::tag('text', [
                'class' => 'caelrik-diagram-text',
                'text-anchor' => 'middle',
                'dominant-baseline' => 'central',
            ], $tspans);
            $done = in_array($id, $this->done, true);
            $nodes .= Html::tag('g', [
                'class' => Html::classes([
                    'caelrik-diagram-node',
                    $id === $this->current ? 'is-current' : null,
                    $done ? 'is-done' : null,
                    $node['url'] !== null || $this->selectable || $this->updateUrl !== null ? 'is-link' : null,
                ]),
                'data-url' => $node['url'],
                'data-step' => $id,
            ], $shape . $text . ($done ? self::mark($node['shape'], $x, $y, $halfW, $halfH) : ''));
        }

        $w = $width + 2 * $margin + ($down ? $side : 0);
        $h = $height + 2 * $margin + ($down ? 0 : $side);
        $marker = Html::tag('marker', [
            'id' => $arrowId,
            'viewBox' => '0 0 10 10',
            'refX' => '9',
            'refY' => '5',
            'markerWidth' => '7',
            'markerHeight' => '7',
            'orient' => 'auto-start-reverse',
        ], '<path class="caelrik-diagram-arrowhead" d="M0 0L10 5L0 10z"></path>');

        return Html::tag('svg', [
            'class' => 'caelrik-diagram-svg',
            'width' => self::n($w),
            'height' => self::n($h),
            'viewBox' => '0 0 ' . self::n($w) . ' ' . self::n($h),
            'role' => 'img',
            'aria-label' => $this->imageName()
                . ($this->current === null
                    ? ''
                    : ' ' . strtr($this->labels['now'], ['{step}' => $this->nodes[$this->current]['text']])),
        ], Html::tag('defs', [], $marker) . $edges . $nodes . $labels);
    }

    private function imageName(): string
    {
        return strtr($this->labels['image'], ['{label}' => $this->label]);
    }

    /**
     * The check mark of a step done: a disc on its top right corner (on a decision's edge).
     */
    private static function mark(string $shape, float $x, float $y, float $halfW, float $halfH): string
    {
        [$cx, $cy] = $shape === 'decision' ? [$x + $halfW / 2, $y - $halfH / 2] : [$x + $halfW - 2, $y - $halfH + 2];

        return Html::tag('g', ['class' => 'caelrik-diagram-mark'], Html::tag('circle', [
            'cx' => self::n($cx),
            'cy' => self::n($cy),
            'r' => '8',
        ], '') . Html::tag('path', [
            'd' => sprintf('M%s %sl3 3l5-6', self::n($cx - 4), self::n($cy)),
        ], ''));
    }

    /**
     * The steps in rank order, each with where its arrows lead.
     *
     * @param list<list<string>> $order
     */
    private function text(array $order): string
    {
        $incoming = [];
        foreach ($this->edges as $edge) {
            $incoming[$edge['to']] = true;
        }
        $items = '';
        foreach ($order as $rank) {
            foreach ($rank as $id) {
                if (str_starts_with($id, self::WAYPOINT)) {
                    continue;
                }
                $links = [];
                foreach ($this->edges as $edge) {
                    if ($edge['from'] === $id) {
                        $links[] = Html::escape(($edge['label'] ?? $this->labels['next']) . ': ')
                            . Html::tag('a', ['href' => '#' . $this->stepId($edge['to'])], Html::escape(
                                $this->nodes[$edge['to']]['text'],
                            ));
                    }
                }
                $tags = [];
                if (!isset($incoming[$id])) {
                    $tags[] = $this->labels['start'];
                }
                if ($links === []) {
                    $tags[] = $this->labels['end'];
                }
                $state = $id === $this->current
                    ? $this->labels['current']
                    : (in_array($id, $this->done, true) ? $this->labels['done'] : null);
                $url = $this->nodes[$id]['url'];
                $items .= Html::tag('li', [
                    'id' => $this->stepId($id),
                    'data-step' => $id,
                    'aria-current' => $id === $this->current ? 'step' : null,
                ], Html::tag(
                    $url === null ? 'span' : 'a',
                    ['class' => 'caelrik-diagram-step', 'href' => $url],
                    Html::escape($this->nodes[$id]['text']),
                ) . ($this->updateUrl === null ? '' : ' ' . Html::tag('button', [
                    'type' => 'button',
                    'class' => 'btn btn-sm btn-link p-0 caelrik-diagram-change',
                    'popovertarget' => $this->formId($id),
                ], Icon::make('pencil') . Html::tag('span', ['class' => 'visually-hidden'], Html::escape(
                    strtr($this->labels['change'], ['{step}' => $this->nodes[$id]['text']]),
                )))) . ($tags === [] ? '' : ' ' . Html::tag('span', ['class' => 'caelrik-diagram-tag'], Html::escape(
                    '(' . implode(', ', $tags) . ')',
                ))) . ($state === null
                    ? ''
                    : ' ' . Html::tag('span', ['class' => 'caelrik-diagram-state'], Html::escape('(' . $state . ')')))
                    . ($links === []
                    ? ''
                    : Html::tag('span', ['class' => 'caelrik-diagram-links'], implode(' · ', $links))));
            }
        }

        // Open when the diagram is edited: its Change buttons are in it.
        return Html::tag('details', [
            'class' => 'caelrik-diagram-details',
            'open' => $this->updateUrl !== null,
        ], Html::tag(
            'summary',
            [],
            Html::escape($this->labels['text']),
        ) . Html::tag('ol', ['class' => 'caelrik-diagram-steps'], $items));
    }

    private static function scalar(mixed $value): ?string
    {
        if ($value === null || $value === '' || (!is_scalar($value) && !$value instanceof \Stringable)) {
            return null;
        }

        return (string) $value;
    }

    private function stepId(string $id): string
    {
        return $this->id . '-step-' . $this->part($id);
    }

    // A step id as part of an HTML id: as it is, or hashed when it holds other characters.
    private function part(string $id): string
    {
        return preg_match('/^[A-Za-z0-9_-]+$/', $id) === 1 ? $id : 'h' . substr(md5($id), 0, 10);
    }

    /**
     * @param list<float> $values x, y pairs
     *
     * @return list<string>
     */
    private static function ns(array $values, float $dx, float $dy): array
    {
        $out = [];
        foreach ($values as $index => $value) {
            $out[] = self::n($value + ($index % 2 === 0 ? $dx : $dy));
        }

        return $out;
    }

    private static function n(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
