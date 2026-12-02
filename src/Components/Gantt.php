<?php

declare(strict_types=1);

namespace Caelrik\Ui\Components;

use Caelrik\Ui\Component;
use Caelrik\Ui\Data\InvalidTaskChange;
use Caelrik\Ui\Data\NewTask;
use Caelrik\Ui\Data\TaskChange;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use LogicException;

/**
 * A Gantt chart: a table of tasks (name, start, end, progress, what each depends on) whose last
 * column is the timeline. Every row draws its own bar as an SVG sized by attributes (no inline
 * styles), so bars always line up with their rows; the table says everything the bars show.
 * - Milestones are diamonds; "Milestone" is written in their progress cell.
 * - A task's planned days (planned:) are a thin bar under its own, and its Planned cell says
 *   them, and how late it is.
 * - Summary tasks group tasks (and other summaries): their dates span their tasks', their
 *   progress is their tasks' (weighted by days), and with JavaScript they open and close.
 * - The timeline has a scale (day, week, month or year), a line for today and, with
 *   JavaScript, arrows from each task to the tasks that depend on it. It scrolls sideways,
 *   task names stay. With views(), buttons switch the scale in the page.
 * - With updateUrl(), tasks change: a bar is dragged to move its task, its ends to change its
 *   dates, the handle under it to change its progress. Each task also has a Change button and
 *   a form (the same change from the keyboard, without dragging, and without JavaScript).
 *   Each change is sent to the endpoint; a refused one puts the task back.
 * - With createUrl() and deleteUrl() (and updateUrl()), tasks are added with the Add a task
 *   button, and deleted from their Change form, after a confirmation.
 *
 *     Gantt::make('launch')->label('Product launch')->scale('week')
 *         ->task('design', 'Design', '2026-11-02', '2026-11-13', progress: 100)
 *         ->task('build', 'Build', '2026-11-16', '2026-12-11', progress: 40, depends: ['design'])
 *         ->milestone('release', 'Release', '2026-12-14', depends: ['build'])
 *         ->updateUrl('/tasks/{id}')->createUrl('/tasks')->deleteUrl('/tasks/{id}')->csrf($token);
 */
final class Gantt extends Component
{
    public const SCALES = ['day', 'week', 'month', 'year'];
    public const COLORS = ['primary', 'secondary', 'success', 'danger', 'warning', 'info'];
    public const LABELS = [
        'task' => 'Task',
        'start' => 'Start',
        'end' => 'End',
        'progress' => 'Progress',
        'depends' => 'Depends on',
        'resources' => 'Resources',
        'planned' => 'Planned',
        'plannedDates' => '{start} to {end}',
        'late' => '{days} days late',
        'lateOne' => '1 day late',
        'timeline' => 'Timeline',
        'milestone' => 'Milestone',
        // The views (views()).
        'view' => 'View',
        'day' => 'Day',
        'week' => 'Week',
        'month' => 'Month',
        'year' => 'Year',
        // Summary tasks.
        'inSummary' => 'in {task}',
        'summary' => 'Summary',
        'noSummary' => 'None',
        // Changing tasks (updateUrl()).
        'actions' => 'Change',
        'change' => 'Change {task}',
        'name' => 'Name',
        'date' => 'Date',
        'save' => 'Save',
        // Adding and deleting tasks (createUrl(), deleteUrl()).
        'add' => 'Add a task',
        'create' => 'Add',
        'delete' => 'Delete',
        'deleteTask' => 'Delete {task}',
        'confirmDelete' => 'Delete {task}? The tasks that wait for it will no longer depend on it.',
        'cancel' => 'Cancel',
        'added' => '{task} added.',
        'deleted' => '{task} deleted.',
        'addFailed' => 'The task could not be added.',
        'deleteFailed' => '{task} could not be deleted.',
        'help' => 'Drag a bar to move its task, its ends to change its dates, the triangle under it to change its '
            . 'progress, and the circle after it onto another task, which then depends on it. Or use the Change '
            . 'button of the task.',
        'linked' => '{task} now depends on {depends}.',
        'unlinked' => '{task} depends on no task.',
        'loop' => '{task} cannot depend on {other}.',
        'changed' => '{task}: {start} to {end}, {progress} done.',
        'changedDates' => '{task}: {start} to {end}.',
        'changedMilestone' => '{task}: {start}.',
        'failed' => '{task} could not be changed. It is back as it was.',
        'invalid' => 'Enter a name, a start date, an end date on or after it, and a progress from 0 to 100.',
        'resourcesHelp' => 'Separated by commas.',
    ];

    // Pixels per day for each scale; the height of a row's drawing and of the scale.
    private const DAY_WIDTH = ['day' => 28, 'week' => 10, 'month' => 3, 'year' => 1];
    private const ROW = 28;
    private const HEAD = 40;

    private string $label = '';
    private string $scale = 'week';

    /** @var list<string> */
    private array $views = [];
    private string $dateFormat = 'M j, Y';
    private ?DateTimeImmutable $today = null;
    private bool $showToday = true;
    private ?string $updateUrl = null;
    private string $updateMethod = 'PATCH';
    private ?string $createUrl = null;
    private ?string $deleteUrl = null;
    private string $deleteMethod = 'DELETE';
    private ?string $csrfToken = null;
    private string $csrfField = '_token';
    private string $csrfHeader = 'X-CSRF-TOKEN';

    /**
     * @var array<string, array{name: string, start: DateTimeImmutable, end: DateTimeImmutable, progress: ?int,
     *     depends: list<string>, color: string, milestone: bool}>
     */
    private array $tasks = [];

    /** @var array<string, string> */
    private array $labels = self::LABELS;

    public static function name(): string
    {
        return 'gantt';
    }

    /**
     * Names the chart: the table's caption and its scrolling region.
     */
    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /**
     * day, week (default), month or year: the width of a day and the scale's marks. With
     * views(), the scale shown first.
     */
    public function scale(string $scale): self
    {
        if (!in_array($scale, self::SCALES, true)) {
            throw new InvalidArgumentException(sprintf('Unknown Gantt scale "%s".', $scale));
        }
        $this->scale = $scale;

        return $this;
    }

    /**
     * Buttons that switch the scale in the page (with JavaScript), e.g. ['day', 'week',
     * 'month', 'year']: the timeline is drawn again at that scale. It must include scale().
     *
     * @param list<string> $scales
     */
    public function views(array $scales): self
    {
        foreach ($scales as $scale) {
            if (!in_array($scale, self::SCALES, true)) {
                throw new InvalidArgumentException(sprintf('Unknown Gantt scale "%s".', $scale));
            }
        }
        $this->views = array_values(array_intersect(self::SCALES, $scales));

        return $this;
    }

    /**
     * The format of the start and end dates (PHP's date() letters), "M j, Y" by default.
     */
    public function dateFormat(string $format): self
    {
        $this->dateFormat = $format;

        return $this;
    }

    /**
     * The day of the "today" line (the current day by default); null hides it.
     */
    public function today(DateTimeInterface|string|null $today): self
    {
        $this->today = $today === null ? null : self::date($today);
        $this->showToday = $today !== null;

        return $this;
    }

    /**
     * A task from $start to $end, both days included ("Y-m-d" or a date).
     *
     * @param list<string> $depends ids of the tasks it waits for
     */
    public function task(
        string $id,
        string $name,
        DateTimeInterface|string $start,
        DateTimeInterface|string $end,
        ?int $progress = null,
        array $depends = [],
        string $color = 'primary',
        ?string $parent = null,
        array $resources = [],
        ?array $planned = null,
    ): self {
        $start = self::date($start);
        $end = self::date($end);
        if ($end < $start) {
            throw new InvalidArgumentException(sprintf('Task "%s" ends before it starts.', $id));
        }
        if ($progress !== null && ($progress < 0 || $progress > 100)) {
            throw new InvalidArgumentException('A task\'s progress is 0 to 100.');
        }

        $this->add($id, $name, $start, $end, $progress, $depends, $color, false, $parent);
        $this->tasks[$id]['resources'] = self::resourceList($resources);
        if ($planned !== null) {
            if (count($planned) !== 2) {
                throw new InvalidArgumentException(sprintf('Task "%s": planned is [start, end].', $id));
            }
            [$plannedStart, $plannedEnd] = array_map(self::date(...), array_values($planned));
            if ($plannedEnd < $plannedStart) {
                throw new InvalidArgumentException(sprintf('Task "%s" is planned to end before it starts.', $id));
            }
            $this->tasks[$id]['planned'] = [$plannedStart, $plannedEnd];
        }

        return $this;
    }

    /**
     * A milestone: one day, drawn as a diamond.
     *
     * @param list<string> $depends
     */
    public function milestone(
        string $id,
        string $name,
        DateTimeInterface|string $date,
        array $depends = [],
        string $color = 'primary',
        ?string $parent = null,
        array $resources = [],
        DateTimeInterface|string|null $planned = null,
    ): self {
        $date = self::date($date);
        $this->add($id, $name, $date, $date, null, $depends, $color, true, $parent);
        $this->tasks[$id]['resources'] = self::resourceList($resources);
        if ($planned !== null) {
            $planned = self::date($planned);
            $this->tasks[$id]['planned'] = [$planned, $planned];
        }

        return $this;
    }

    /**
     * A summary task: the tasks whose parent it is (and their own) are under it. Its days span
     * theirs and its progress is theirs, weighted by days; it is not changed by itself. With
     * JavaScript it opens and closes ($collapsed: closed at first).
     *
     * @param list<string> $depends
     */
    public function summary(
        string $id,
        string $name,
        ?string $parent = null,
        array $depends = [],
        string $color = 'secondary',
        bool $collapsed = false,
    ): self {
        // Its days and progress are its tasks', when the chart is drawn.
        $day = new DateTimeImmutable('today');
        $this->add($id, $name, $day, $day, null, $depends, $color, false, $parent);
        $this->tasks[$id]['summary'] = true;
        $this->tasks[$id]['collapsed'] = $collapsed;

        return $this;
    }

    /**
     * @param array<string, string> $labels
     */
    public function labels(array $labels): self
    {
        foreach ($labels as $key => $text) {
            if (!array_key_exists($key, self::LABELS)) {
                throw new InvalidArgumentException(sprintf('Unknown Gantt label "%s".', $key));
            }
            $this->labels[$key] = $text;
        }

        return $this;
    }

    /**
     * Makes the tasks changeable, and where a change is sent, e.g. '/tasks/{id}' ({id} is the
     * task's id): a form-encoded POST with `start` and `end` (Y-m-d, both days included; only
     * `start` for a milestone), `progress` (0 to 100, not for a milestone), `_method` and the
     * CSRF token. Read it with taskChange(); answer a refused change with a 422 and
     * InvalidTaskChange::toArray(). Without JavaScript the Change form is submitted as a page:
     * redirect back to the chart.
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
     * Adds an "Add a task" button, whose form is sent to this URL: a form-encoded POST with
     * `name`, `start`, `end` (Y-m-d; none for a milestone), `progress` (0 to 100, or none),
     * `milestone` ("1" when checked) and the CSRF token. Read it with newTask(), save it and
     * answer with its id: {"id": "..."}; refuse it with a 422 and InvalidTaskChange::toArray().
     * Without JavaScript the form is sent as a page: redirect back to the chart. Needs updateUrl().
     */
    public function createUrl(string $url): self
    {
        $this->createUrl = $url;

        return $this;
    }

    /**
     * Adds a Delete button to each task's Change form, sent to this URL ({id} is the task's
     * id) after a confirmation, with `_method` and the CSRF token: delete the task, and the
     * dependencies on it. Refuse it with a 422 and a message. Needs updateUrl().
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
     * Reads a change the browser sent ($_POST): a start date, an end date on or after it
     * (the start's day when there is none: a milestone), a progress from 0 to 100 (null when
     * none was sent), a name (null when none was sent: a change made by dragging), and the
     * ids of the tasks it depends on (`depends[]`; null when not sent). Check that they are
     * yours, and that they make no loop.
     *
     * @param array<string, mixed> $input
     * @throws InvalidTaskChange With a message for the user (answer it with a 422).
     */
    public function taskChange(array $input): TaskChange
    {
        [$start, $end] = $this->readDates($input, false);
        $name = array_key_exists('name', $input) ? $this->readName($input['name']) : null;
        $depends = null;
        if (array_key_exists('depends', $input)) {
            if (!is_array($input['depends'])) {
                throw new InvalidTaskChange($this->labels['invalid']);
            }
            $depends = [];
            foreach ($input['depends'] as $depend) {
                if (!is_string($depend) || strlen($depend) > 200) {
                    throw new InvalidTaskChange($this->labels['invalid']);
                }
                // The form's first value is empty: it says the list was sent, even with none checked.
                if ($depend !== '' && !in_array($depend, $depends, true)) {
                    $depends[] = $depend;
                }
            }
        }

        $resources = array_key_exists('resources', $input) ? $this->readResources($input['resources']) : null;

        return new TaskChange(
            $start,
            $end,
            $this->readProgress($input['progress'] ?? null),
            $name,
            $depends,
            $resources,
        );
    }

    /**
     * Reads a new task the browser sent ($_POST, from createUrl()): a name, a start date, an
     * end date on or after it (none for a milestone: `milestone` is "1"), a progress from
     * 0 to 100 (null when none was sent; always null for a milestone), and the id of its
     * summary task (`parent`; null for none: check that it is one of yours).
     *
     * @param array<string, mixed> $input
     * @throws InvalidTaskChange With a message for the user (answer it with a 422).
     */
    public function newTask(array $input): NewTask
    {
        $milestone = in_array($input['milestone'] ?? null, ['1', 'on', 'true', true, 1], true);
        $name = $this->readName($input['name'] ?? null);
        [$start, $end] = $this->readDates($input, $milestone);
        $progress = $milestone ? null : $this->readProgress($input['progress'] ?? null);
        $parent = $input['parent'] ?? null;
        $parent = is_string($parent) && $parent !== '' ? $parent : null;

        $resources = $this->readResources($input['resources'] ?? '');

        return new NewTask($name, $start, $end, $progress, $milestone, $parent, $resources);
    }

    public function toArray(): array
    {
        $views = count($this->views) > 1;
        if (($this->updateUrl === null && !$views) || $this->tasks === []) {
            return [];
        }
        [$from, $to] = $this->range();
        $today = $this->showToday ? ($this->today ?? new DateTimeImmutable('today')) : null;

        // What the browser needs to draw the timeline at a scale and move bars by whole days,
        // and to write the dates as PHP does.
        return array_filter([
            'from' => $from->format('Y-m-d'),
            'days' => self::days($from, $to) + 1,
            'dayWidth' => self::DAY_WIDTH[$this->scale],
            'scale' => $views ? $this->scale : null,
            'dayWidths' => $views ? self::DAY_WIDTH : null,
            'today' => $views ? $today?->format('Y-m-d') : null,
            'dateFormat' => $this->dateFormat,
            'method' => $this->updateUrl === null ? null : $this->updateMethod,
            'csrf' => $this->csrfToken === null ? null : [
                'token' => $this->csrfToken,
                'field' => $this->csrfField,
                'header' => $this->csrfHeader,
            ],
            // The texts of changing tasks.
            'labels' => $this->updateUrl === null ? null : array_intersect_key($this->labels, array_flip([
                'changed', 'changedDates', 'changedMilestone', 'failed', 'invalid', 'change', 'deleteTask',
                'confirmDelete', 'delete', 'cancel', 'added', 'deleted', 'addFailed', 'deleteFailed', 'milestone',
                'inSummary', 'linked', 'unlinked', 'loop', 'late', 'lateOne',
            ])),
        ], static fn (mixed $value): bool => $value !== null);
    }

    public function render(): string
    {
        if ($this->tasks === []) {
            throw new LogicException(sprintf('Gantt "%s" has no task.', $this->id));
        }
        if (trim($this->label) === '') {
            throw new LogicException(sprintf('Gantt "%s" needs a label.', $this->id));
        }
        if ($this->views !== [] && !in_array($this->scale, $this->views, true)) {
            throw new LogicException(sprintf(
                'Gantt "%s": views() must include its scale, %s.',
                $this->id,
                $this->scale,
            ));
        }
        foreach ($this->tasks as $id => $task) {
            foreach ($task['depends'] as $depend) {
                if (!isset($this->tasks[$depend])) {
                    throw new LogicException(sprintf('Task "%s" depends on an unknown task "%s".', $id, $depend));
                }
            }
        }
        $ordered = $this->ordered();
        if (($this->createUrl !== null || $this->deleteUrl !== null) && $this->updateUrl === null) {
            throw new LogicException(sprintf('Gantt "%s": createUrl() and deleteUrl() need updateUrl().', $this->id));
        }
        [$from, $to] = $this->range();
        $days = self::days($from, $to) + 1;
        $width = $days * self::DAY_WIDTH[$this->scale];
        $grid = $this->gridLines($from, $to);

        $labelId = $this->id . '-label';
        $editable = $this->updateUrl !== null;
        $head = Html::tag('tr', [], Html::tag('th', ['scope' => 'col'], Html::escape($this->labels['task']))
            . Html::tag('th', ['scope' => 'col'], Html::escape($this->labels['start']))
            . Html::tag('th', ['scope' => 'col'], Html::escape($this->labels['end']))
            . Html::tag('th', ['scope' => 'col'], Html::escape($this->labels['progress']))
            . Html::tag('th', ['scope' => 'col'], Html::escape($this->labels['depends']))
            . ($this->hasResources()
                ? Html::tag('th', ['scope' => 'col'], Html::escape($this->labels['resources']))
                : '')
            . ($this->hasPlanned() ? Html::tag('th', ['scope' => 'col'], Html::escape($this->labels['planned'])) : '')
            . ($editable ? Html::tag(
                'th',
                ['scope' => 'col', 'class' => 'caelrik-gantt-actions'],
                Html::escape($this->labels['actions']),
            ) : '')
            . Html::tag(
                'th',
                ['scope' => 'col', 'class' => 'caelrik-gantt-timeline'],
                Html::tag('span', ['class' => 'visually-hidden'], Html::escape($this->labels['timeline']))
                . $this->scaleSvg($from, $to, $width),
            ));

        $rows = '';
        foreach ($ordered as $id => $task) {
            $rows .= $this->row($id, $task, $from, $width, $grid);
        }

        // The name stays above the scrolling region: it names the region and the table.
        $table = Html::tag(
            'table',
            ['class' => 'caelrik-gantt-table', 'aria-labelledby' => $labelId],
            Html::tag('thead', [], $head) . Html::tag('tbody', [], $rows),
        );

        // Changing tasks: how to drag (the bars are for the eyes and the mouse; the Change
        // buttons do the same from the keyboard), and where the results are read.
        $help = $editable
            ? Html::tag('p', ['class' => 'caelrik-gantt-help'], Html::escape($this->labels['help']))
            : '';
        $status = $editable ? Html::tag('div', [
            'class' => 'visually-hidden',
            'role' => 'status',
            'data-caelrik-gantt-status' => true,
        ], '') : '';

        // Adding tasks: the button and its form, and the rows the script fills for a new task
        // (a task and a milestone), drawn as PHP draws the others.
        $add = '';
        $toolbar = $this->viewButtons();
        if ($this->createUrl !== null) {
            $today = $this->today ?? new DateTimeImmutable('today');
            $toolbar = $this->addForm($today >= $from && $today <= $to ? $today : $from) . $toolbar;
            foreach ([false, true] as $milestone) {
                $add .= Html::tag('template', [
                    'data-caelrik-gantt-template' => $milestone ? 'milestone' : 'task',
                ], $this->row('__new__', [
                    'name' => '',
                    'start' => $from,
                    'end' => $from,
                    'progress' => null,
                    'depends' => [],
                    'color' => 'primary',
                    'milestone' => $milestone,
                    'parent' => null,
                    'summary' => false,
                    'collapsed' => false,
                    'resources' => [],
                    'planned' => null,
                    'level' => 1,
                ], $from, $width, $grid));
            }
        }
        if ($toolbar !== '') {
            $add = Html::tag('div', ['class' => 'caelrik-gantt-toolbar'], $toolbar) . $add;
        }

        return Html::tag('div', $this->rootAttributes(array_filter([
            'caelrik-gantt',
            'caelrik-gantt-' . $this->scale,
            $editable ? 'caelrik-gantt-editable' : null,
        ])), Html::tag('p', ['id' => $labelId, 'class' => 'caelrik-gantt-label'], Html::escape($this->label))
            . $help
            . $add
            . Html::tag('div', [
                'class' => 'caelrik-gantt-scroll',
                'role' => 'region',
                'aria-labelledby' => $labelId,
                'tabindex' => '0',
            ], Html::tag('div', ['class' => 'caelrik-gantt-canvas'], $table))
            . $status);
    }

    /**
     * @param list<string> $depends
     */
    private function add(
        string $id,
        string $name,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        ?int $progress,
        array $depends,
        string $color,
        bool $milestone,
        ?string $parent = null,
    ): self {
        if (isset($this->tasks[$id])) {
            throw new InvalidArgumentException(sprintf('There is already a task "%s".', $id));
        }
        if (!in_array($color, self::COLORS, true)) {
            throw new InvalidArgumentException(sprintf('Unknown Gantt color "%s".', $color));
        }
        $this->tasks[$id] = [
            'name' => $name,
            'start' => $start,
            'end' => $end,
            'progress' => $progress,
            'depends' => array_values($depends),
            'color' => $color,
            'milestone' => $milestone,
            'parent' => $parent,
            'summary' => false,
            'collapsed' => false,
            'resources' => [],
            'planned' => null,
        ];

        return $this;
    }

    /**
     * The tasks in the order of their rows: each summary followed by its tasks, in the order
     * they were added; a summary's days and progress from its tasks; and each row's level
     * (1 at the top).
     *
     * @return array<string, array{name: string, start: DateTimeImmutable, end: DateTimeImmutable, progress: ?int,
     *     depends: list<string>, color: string, milestone: bool, parent: ?string, summary: bool, collapsed: bool,
     *     level: int}>
     */
    private function ordered(): array
    {
        $children = [];
        foreach ($this->tasks as $id => $task) {
            $parent = $task['parent'];
            if ($parent !== null && !($this->tasks[$parent]['summary'] ?? false)) {
                throw new LogicException(sprintf('Task "%s" is in "%s", which is not a summary task.', $id, $parent));
            }
            $children[$parent ?? ''][] = $id;
        }
        $ordered = [];
        $visit = function (string $id, int $level, array $path) use (&$visit, &$ordered, $children): void {
            if (in_array($id, $path, true)) {
                throw new LogicException(sprintf('Summary task "%s" is inside itself.', $id));
            }
            $ordered[$id] = $this->tasks[$id] + ['level' => $level];
            foreach ($children[$id] ?? [] as $child) {
                $visit($child, $level + 1, [...$path, $id]);
            }
        };
        foreach ($children[''] ?? [] as $id) {
            $visit($id, 1, []);
        }
        if (count($ordered) !== count($this->tasks)) {
            throw new LogicException('A summary task is inside itself.');
        }

        // Summaries from their tasks, the deepest first.
        foreach (array_reverse(array_keys($ordered)) as $id) {
            if (!$ordered[$id]['summary']) {
                continue;
            }
            $tasks = array_map(fn (string $child): array => $ordered[$child], $children[$id] ?? []);
            if ($tasks === []) {
                throw new LogicException(sprintf('Summary task "%s" has no task.', $id));
            }
            $ordered[$id]['start'] = min(array_column($tasks, 'start'));
            $ordered[$id]['end'] = max(array_column($tasks, 'end'));
            // The progress of all the tasks under it, at any level, weighted by their days.
            $weight = 0;
            $done = 0;
            foreach ($this->leaves($id, $children) as $leaf) {
                $task = $ordered[$leaf];
                if ($task['milestone']) {
                    continue;
                }
                $days = self::days($task['start'], $task['end']) + 1;
                $weight += $days;
                $done += $days * ($task['progress'] ?? 0);
            }
            $ordered[$id]['progress'] = $weight === 0 ? null : (int) round($done / $weight);
        }

        return $ordered;
    }

    /**
     * @param array{name: string, start: DateTimeImmutable, end: DateTimeImmutable, progress: ?int,
     *     depends: list<string>, color: string, milestone: bool} $task
     */
    private function row(string $id, array $task, DateTimeImmutable $from, int $width, string $grid): string
    {
        $dayWidth = self::DAY_WIDTH[$this->scale];
        $x = self::days($from, $task['start']) * $dayWidth;
        $length = (self::days($task['start'], $task['end']) + 1) * $dayWidth;
        $class = 'caelrik-gantt-' . $task['color'];
        $tree = $this->hasSummaries();
        $editable = $this->updateUrl !== null;

        if ($task['summary']) {
            // A summary: a thin bar from its first to its last day, with a tick at each end.
            $left = $x + 1;
            $right = $x + max(2, $length - 2) + 1;
            $shape = Html::tag('rect', [
                'class' => 'caelrik-gantt-summary ' . $class,
                'x' => self::n($left),
                'y' => '8',
                'width' => self::n($right - $left),
                'height' => '6',
                'data-task' => $id,
            ], '') . Html::tag('polygon', [
                'class' => 'caelrik-gantt-summary-start ' . $class,
                'points' => sprintf('%s,8 %s,8 %s,20', self::n($left), self::n($left + 7), self::n($left)),
            ], '') . Html::tag('polygon', [
                'class' => 'caelrik-gantt-summary-end ' . $class,
                'points' => sprintf('%s,8 %s,8 %s,20', self::n($right - 7), self::n($right), self::n($right)),
            ], '') . ($editable ? $this->linkHandle($right) : '');
        } elseif ($task['milestone']) {
            $cx = $x + $dayWidth / 2;
            $mid = self::ROW / 2;
            $shape = Html::tag('polygon', [
                'class' => 'caelrik-gantt-milestone ' . $class,
                'points' => sprintf(
                    '%s,%d %s,%d %s,%d %s,%d',
                    self::n($cx),
                    $mid - 8,
                    self::n($cx + 8),
                    $mid,
                    self::n($cx),
                    $mid + 8,
                    self::n($cx - 8),
                    $mid,
                ),
                'data-task' => $id,
            ], '') . ($editable ? $this->linkHandle($cx + 8) : '');
        } else {
            $shape = Html::tag('rect', [
                'class' => 'caelrik-gantt-bar ' . $class,
                'x' => self::n($x + 1),
                'y' => '6',
                'width' => self::n(max(2, $length - 2)),
                'height' => (string) (self::ROW - 12),
                'rx' => '3',
                'data-task' => $id,
            ], '');
            // The done part is always drawn (0 wide at 0%), so a change of progress can grow it.
            if (($task['progress'] ?? 0) > 0 || $editable) {
                $shape .= Html::tag('rect', [
                    'class' => 'caelrik-gantt-done ' . $class,
                    'x' => self::n($x + 1),
                    'y' => '6',
                    'width' => self::n(max(2, $length - 2) * ($task['progress'] ?? 0) / 100),
                    'height' => (string) (self::ROW - 12),
                    'rx' => '3',
                ], '');
            }
            if ($editable) {
                $shape .= $this->handles($x, $length, $task['progress'] ?? 0);
            }
        }

        // Its planned days: a thin bar under its own, drawn first.
        if (($task['planned'] ?? null) !== null) {
            $plannedX = self::days($from, $task['planned'][0]) * $dayWidth;
            $plannedLength = (self::days($task['planned'][0], $task['planned'][1]) + 1) * $dayWidth;
            $shape = Html::tag('rect', [
                'class' => 'caelrik-gantt-planned',
                'x' => self::n($plannedX + 1),
                'y' => '23',
                'width' => self::n(max(2, $plannedLength - 2)),
                'height' => '3',
            ], '') . $shape;
        }

        // Who works on it, after the bar (and after its link circle).
        if (!$task['summary'] && $task['resources'] !== []) {
            $right = $task['milestone'] ? $x + $dayWidth / 2 + 8 : $x + 1 + max(2, $length - 2);
            $shape .= Html::tag('text', [
                'class' => 'caelrik-gantt-resources',
                'x' => self::n($right + ($editable ? 16 : 6)),
                'y' => '18',
            ], Html::escape(implode(', ', $task['resources'])));
        }

        $names = array_map(fn (string $depend): string => $this->tasks[$depend]['name'], $task['depends']);
        $progress = $task['milestone']
            ? Html::escape($this->labels['milestone'])
            : ($task['progress'] === null ? '' : $task['progress'] . '%');

        // In a chart with summaries: a summary's button opens and closes its rows (with
        // JavaScript, which puts the name in it: the button is named by it), and a task says
        // which summary it is in.
        $name = Html::escape($task['name']);
        if ($tree) {
            $name = Html::tag('span', ['class' => 'caelrik-gantt-name-text'], $name);
            if ($task['summary']) {
                $name = Html::tag('button', [
                    'type' => 'button',
                    'class' => 'caelrik-gantt-toggle',
                    'aria-expanded' => $task['collapsed'] ? 'false' : 'true',
                    'aria-controls' => implode(' ', array_map(
                        fn (string $child): string => $this->id . '-row-' . $child,
                        array_keys(array_filter(
                            $this->tasks,
                            static fn (array $other): bool => $other['parent'] === $id,
                        )),
                    )),
                    'hidden' => true,
                ], (string) Icon::make('chevron-down')) . $name;
            }
            if ($task['parent'] !== null) {
                $name .= Html::tag('span', ['class' => 'visually-hidden caelrik-gantt-in'], Html::escape(
                    ' ' . str_replace('{task}', $this->tasks[$task['parent']]['name'], $this->labels['inSummary']),
                ));
            }
        }
        $classes = array_filter([
            $task['milestone'] ? 'is-milestone' : null,
            $task['summary'] ? 'is-summary' : null,
        ]);

        return Html::tag('tr', [
            'class' => $classes === [] ? null : implode(' ', $classes),
            'id' => $tree ? $this->id . '-row-' . $id : null,
            'data-task' => $id,
            'data-parent' => $task['parent'],
            'data-level' => $tree ? (string) $task['level'] : null,
            'data-collapsed' => $task['summary'] && $task['collapsed'] ? 'true' : null,
            'data-depends' => $task['depends'] === [] ? null : implode(' ', $task['depends']),
            'data-name' => $editable ? $task['name'] : null,
            'data-planned' => ($task['planned'] ?? null) === null
                ? null
                : $task['planned'][0]->format('Y-m-d') . ' ' . $task['planned'][1]->format('Y-m-d'),
            'data-progress' => $editable && !$task['milestone'] && !$task['summary'] && $task['progress'] !== null
                ? (string) $task['progress']
                : null,
        ], Html::tag('th', ['scope' => 'row', 'class' => 'caelrik-gantt-name'], $name)
            . Html::tag('td', [], $this->time($task['start']))
            . Html::tag('td', [], $this->time($task['end']))
            . Html::tag('td', [], $progress)
            . Html::tag('td', [], Html::escape(implode(', ', $names)))
            . ($this->hasResources() ? Html::tag('td', ['class' => 'caelrik-gantt-resources-cell'], Html::escape(
                implode(', ', $task['resources']),
            )) : '')
            . ($this->hasPlanned()
                ? Html::tag('td', ['class' => 'caelrik-gantt-planned-cell'], $this->plannedText($task))
                : '')
            . ($editable ? Html::tag('td', ['class' => 'caelrik-gantt-actions'], $task['summary']
                ? ''
                : $this->changeForm($id, $task)) : '')
            . Html::tag('td', ['class' => 'caelrik-gantt-timeline'], Html::tag('svg', [
                'class' => 'caelrik-gantt-row',
                'width' => (string) $width,
                'height' => (string) self::ROW,
                'viewBox' => '0 0 ' . $width . ' ' . self::ROW,
                'aria-hidden' => 'true',
                'focusable' => 'false',
            ], $grid . $this->todayLine($from, $width, self::ROW) . $shape)));
    }

    /**
     * What a bar is dragged by, besides itself: its two ends (its dates) and a triangle under the
     * end of its done part (its progress). For the pointer only: the Change form does the same.
     */
    private function handles(float $x, float $length, int $progress): string
    {
        $width = max(2, $length - 2);
        $done = $x + 1 + $width * $progress / 100;

        return Html::tag('rect', [
            'class' => 'caelrik-gantt-handle',
            'x' => self::n($x - 1),
            'y' => '4',
            'width' => '6',
            'height' => (string) (self::ROW - 8),
            'data-edge' => 'start',
        ], '') . Html::tag('rect', [
            'class' => 'caelrik-gantt-handle',
            'x' => self::n($x + 1 + $width - 4),
            'y' => '4',
            'width' => '6',
            'height' => (string) (self::ROW - 8),
            'data-edge' => 'end',
        ], '') . Html::tag('polygon', [
            'class' => 'caelrik-gantt-progress-handle',
            'points' => sprintf(
                '%s,%d %s,%d %s,%d',
                self::n($done),
                self::ROW - 7,
                self::n($done + 5),
                self::ROW - 1,
                self::n($done - 5),
                self::ROW - 1,
            ),
            'data-edge' => 'progress',
        ], '') . $this->linkHandle($x + 1 + $width);
    }

    /**
     * The circle after a bar (or a milestone, or a summary), dragged onto another task to
     * make it depend on this one. For the pointer: the Change form's Depends on does the same.
     */
    private function linkHandle(float $right): string
    {
        return Html::tag('circle', [
            'class' => 'caelrik-gantt-link-handle',
            'cx' => self::n($right + 7),
            'cy' => (string) (self::ROW / 2),
            'r' => '4',
            'data-edge' => 'link',
        ], '');
    }

    /**
     * A task's Change button, and its form in a popover (the browser's own: it opens and
     * closes without JavaScript, and is never cut by the table). Without JavaScript the form
     * is sent as a page.
     *
     * @param array{name: string, start: DateTimeImmutable, end: DateTimeImmutable, progress: ?int,
     *     depends: list<string>, color: string, milestone: bool} $task
     */
    private function changeForm(string $id, array $task): string
    {
        $popover = $this->id . '-change-' . $id;
        $title = str_replace('{task}', $task['name'], $this->labels['change']);
        $field = fn (string $name, string $label, string $type, string $value, array $extra = []): string
            => $this->field($popover, $name, $label, $type, $value, $extra);

        $fields = $this->hidden($this->updateMethod) . $field('name', $this->labels['name'], 'text', $task['name'], [
            'required' => true,
            'maxlength' => '200',
            'autocomplete' => 'off',
        ]);
        if ($task['milestone']) {
            $fields .= $field('start', $this->labels['date'], 'date', $task['start']->format('Y-m-d'), [
                'required' => true,
            ]);
            $fields .= $this->dependsField($popover, $id, $task['depends']);
        } else {
            $fields .= $field('start', $this->labels['start'], 'date', $task['start']->format('Y-m-d'), [
                'required' => true,
            ]) . $field('end', $this->labels['end'], 'date', $task['end']->format('Y-m-d'), [
                'required' => true,
            ]) . $field('progress', $this->labels['progress'], 'number', (string) ($task['progress'] ?? ''), [
                'min' => '0',
                'max' => '100',
                'step' => '1',
                'inputmode' => 'numeric',
            ]) . $this->dependsField($popover, $id, $task['depends']);
        }
        $fields .= $this->resourcesField($popover, $task['resources']);

        return Html::tag('button', [
            'type' => 'button',
            'class' => 'btn btn-sm btn-outline-secondary caelrik-action-button caelrik-gantt-change',
            'popovertarget' => $popover,
        ], Icon::make('pencil') . Html::tag('span', ['class' => 'visually-hidden'], Html::escape($title)))
            . Html::tag('div', [
                'id' => $popover,
                'class' => 'caelrik-gantt-form',
                'popover' => true,
                'role' => 'dialog',
                'aria-labelledby' => $popover . '-title',
            ], Html::tag('form', [
                'action' => str_replace('{id}', rawurlencode($id), (string) $this->updateUrl),
                'method' => 'post',
                'data-task' => $id,
            ], Html::tag('p', [
                'class' => 'caelrik-gantt-form-title',
                'id' => $popover . '-title',
            ], Html::escape($title))
                . $fields
                . Html::tag('button', ['type' => 'submit', 'class' => 'btn btn-primary btn-sm'], Html::escape(
                    $this->labels['save'],
                ))) . $this->deleteForm($id, $task['name']));
    }

    /**
     * The tasks a task may depend on, checked when it does: all but itself, the summaries it
     * is in and its own tasks. The script lists them again when the form opens (tasks may have
     * been added, renamed or deleted). The empty first value says the list was sent.
     *
     * @param list<string> $depends
     */
    private function dependsField(string $form, string $id, array $depends): string
    {
        $inside = function (string $task, string $summary): bool {
            $parent = $this->tasks[$task]['parent'] ?? null;
            while ($parent !== null) {
                if ($parent === $summary) {
                    return true;
                }
                $parent = $this->tasks[$parent]['parent'];
            }

            return false;
        };
        $boxes = '';
        foreach ($this->tasks as $other => $task) {
            if ($other === $id || $inside($id, $other) || $inside($other, $id)) {
                continue;
            }
            $boxes .= Html::tag('div', ['class' => 'form-check'], Html::tag('input', [
                'type' => 'checkbox',
                'class' => 'form-check-input',
                'id' => $form . '-depends-' . $other,
                'name' => 'depends[]',
                'value' => $other,
                'checked' => in_array($other, $depends, true),
            ]) . Html::tag('label', [
                'class' => 'form-check-label small',
                'for' => $form . '-depends-' . $other,
            ], Html::escape($task['name'])));
        }

        // The list right after the legend: Bootstrap floats a legend and clears only what follows
        // it, and a hidden field takes no room (the list would be squeezed beside the legend).
        return Html::tag('fieldset', ['class' => 'caelrik-gantt-depends mb-3'], Html::tag(
            'legend',
            ['class' => 'form-label small mb-1'],
            Html::escape($this->labels['depends']),
        ) . Html::tag('div', ['class' => 'caelrik-gantt-depends-list'], $boxes)
            . Html::tag('input', ['type' => 'hidden', 'name' => 'depends[]', 'value' => '']));
    }

    /**
     * A task's Delete button, in its Change popover: its own form (forms do not nest), sent
     * as a page without JavaScript, after a confirmation with it.
     */
    private function deleteForm(string $id, string $name): string
    {
        if ($this->deleteUrl === null) {
            return '';
        }

        return Html::tag('form', [
            'class' => 'caelrik-gantt-delete',
            'action' => str_replace('{id}', rawurlencode($id), $this->deleteUrl),
            'method' => 'post',
            'data-task' => $id,
        ], $this->hidden($this->deleteMethod) . Html::tag(
            'button',
            ['type' => 'submit', 'class' => 'btn btn-outline-danger btn-sm caelrik-action-button'],
            Icon::beside(Icon::make('trash'), Html::escape($this->labels['delete']))
            . Html::tag('span', ['class' => 'visually-hidden'], Html::escape(
                ' ' . str_replace('{task}', $name, $this->labels['deleteTask']),
            )),
        ));
    }

    /**
     * The Add a task button and its form, in a popover. Without JavaScript the form is sent
     * as a page.
     */
    private function addForm(DateTimeImmutable $day): string
    {
        $popover = $this->id . '-add';
        $field = fn (string $name, string $label, string $type, string $value, array $extra = []): string
            => $this->field($popover, $name, $label, $type, $value, $extra);

        return Html::tag('button', [
            'type' => 'button',
            'class' => 'btn btn-sm btn-outline-secondary caelrik-action-button caelrik-gantt-add',
            'popovertarget' => $popover,
        ], Icon::beside(Icon::make('plus-lg'), Html::escape($this->labels['add'])))
            . Html::tag('div', [
                'id' => $popover,
                'class' => 'caelrik-gantt-form',
                'popover' => true,
                'role' => 'dialog',
                'aria-labelledby' => $popover . '-title',
            ], Html::tag('form', [
                'action' => (string) $this->createUrl,
                'method' => 'post',
                'data-caelrik-gantt-add' => true,
            ], Html::tag('p', ['class' => 'caelrik-gantt-form-title', 'id' => $popover . '-title'], Html::escape(
                $this->labels['add'],
            ))
                . $this->hidden('POST')
                . $field('name', $this->labels['name'], 'text', '', [
                    'required' => true,
                    'maxlength' => '200',
                    'autocomplete' => 'off',
                ])
                . $field('start', $this->labels['start'], 'date', $day->format('Y-m-d'), ['required' => true])
                . $field('end', $this->labels['end'], 'date', $day->format('Y-m-d'))
                . $field('progress', $this->labels['progress'], 'number', '', [
                    'min' => '0',
                    'max' => '100',
                    'step' => '1',
                    'inputmode' => 'numeric',
                ])
                . $this->resourcesField($popover, [])
                . $this->summaryField($popover)
                . Html::tag('div', ['class' => 'form-check mb-3'], Html::tag('input', [
                    'type' => 'checkbox',
                    'class' => 'form-check-input',
                    'id' => $popover . '-milestone',
                    'name' => 'milestone',
                    'value' => '1',
                ]) . Html::tag('label', [
                    'class' => 'form-check-label small',
                    'for' => $popover . '-milestone',
                ], Html::escape($this->labels['milestone'])))
                . Html::tag('button', ['type' => 'submit', 'class' => 'btn btn-primary btn-sm'], Html::escape(
                    $this->labels['create'],
                ))));
    }

    /**
     * Who works on a task, separated by commas: in charts that show resources.
     *
     * @param list<string> $resources
     */
    private function resourcesField(string $form, array $resources): string
    {
        if (!$this->hasResources()) {
            return '';
        }

        return $this->field($form, 'resources', $this->labels['resources'], 'text', implode(', ', $resources), [
            'autocomplete' => 'off',
            'aria-describedby' => $form . '-resources-help',
        ]) . Html::tag('p', [
            'class' => 'form-text small mt-n1 mb-2',
            'id' => $form . '-resources-help',
        ], Html::escape($this->labels['resourcesHelp']));
    }

    /**
     * The Add form's summary: none, or one of the chart's summaries.
     */
    private function summaryField(string $form): string
    {
        if (!$this->hasSummaries()) {
            return '';
        }
        $options = Html::tag('option', ['value' => ''], Html::escape($this->labels['noSummary']));
        foreach ($this->ordered() as $id => $task) {
            if ($task['summary']) {
                $options .= Html::tag('option', ['value' => $id], Html::escape(
                    str_repeat("\u{2003}", $task['level'] - 1) . $task['name'],
                ));
            }
        }

        return Html::tag('div', ['class' => 'mb-2'], Html::tag(
            'label',
            ['class' => 'form-label small mb-1', 'for' => $form . '-parent'],
            Html::escape($this->labels['summary']),
        ) . Html::tag('select', [
            'class' => 'form-select form-select-sm',
            'id' => $form . '-parent',
            'name' => 'parent',
        ], $options));
    }

    /**
     * A labelled field of a task's form.
     *
     * @param array<string, string|bool> $extra
     */
    private function field(
        string $form,
        string $name,
        string $label,
        string $type,
        string $value,
        array $extra = [],
    ): string {
        return Html::tag('div', ['class' => 'mb-2'], Html::tag(
            'label',
            ['class' => 'form-label small mb-1', 'for' => $form . '-' . $name],
            Html::escape($label),
        ) . Html::tag('input', array_merge([
            'type' => $type,
            'class' => 'form-control form-control-sm',
            'id' => $form . '-' . $name,
            'name' => $name,
            'value' => $value,
        ], $extra)));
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

    private function scaleSvg(DateTimeImmutable $from, DateTimeImmutable $to, int $width): string
    {
        $dayWidth = self::DAY_WIDTH[$this->scale];
        $top = '';
        $bottom = '';
        for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
            $x = self::days($from, $day) * $dayWidth;
            $first = $day == $from;
            // The upper row: months (years on the month scale).
            $topStart = in_array($this->scale, ['month', 'year'], true)
                ? $day->format('z') === '0'
                : $day->format('j') === '1';
            // A name that would be cut at the right end is left out.
            if (($topStart || $first) && ($first || $x + 60 <= $width)) {
                $top .= Html::tag('text', ['x' => (string) ($x + 4), 'y' => '15'], Html::escape(
                    $day->format(in_array($this->scale, ['month', 'year'], true) ? 'Y' : 'M Y'),
                ));
            }
            // The lower row: days, weeks (from Monday) or months.
            $text = match ($this->scale) {
                'day' => $day->format('j'),
                'week' => $day->format('N') === '1' ? $day->format('M j') : null,
                'month', 'year' => $day->format('j') === '1' ? $day->format('M') : null,
            };
            if ($text !== null) {
                $bottom .= Html::tag('text', [
                    'x' => (string) ($this->scale === 'day' ? $x + $dayWidth / 2 : $x + 4),
                    'y' => '33',
                    'text-anchor' => $this->scale === 'day' ? 'middle' : null,
                ], Html::escape($text));
            }
        }

        return Html::tag('svg', [
            'class' => 'caelrik-gantt-scale',
            'width' => (string) $width,
            'height' => (string) self::HEAD,
            'viewBox' => '0 0 ' . $width . ' ' . self::HEAD,
            'aria-hidden' => 'true',
            'focusable' => 'false',
        ], $this->todayLine($from, $width, self::HEAD) . $top . $bottom);
    }

    /**
     * The lines between days, weeks or months, and the weekends on the day scale: the same in every row.
     */
    private function gridLines(DateTimeImmutable $from, DateTimeImmutable $to): string
    {
        $dayWidth = self::DAY_WIDTH[$this->scale];
        $lines = '';
        for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
            $x = self::days($from, $day) * $dayWidth;
            if ($this->scale === 'day' && (int) $day->format('N') >= 6) {
                $lines .= Html::tag('rect', [
                    'class' => 'caelrik-gantt-weekend',
                    'x' => (string) $x,
                    'y' => '0',
                    'width' => (string) $dayWidth,
                    'height' => (string) self::ROW,
                ], '');
            }
            $boundary = match ($this->scale) {
                'day' => true,
                'week' => $day->format('N') === '1',
                'month', 'year' => $day->format('j') === '1',
            };
            if ($boundary && $day != $from) {
                $lines .= Html::tag('line', [
                    'class' => 'caelrik-gantt-grid',
                    'x1' => (string) $x,
                    'y1' => '0',
                    'x2' => (string) $x,
                    'y2' => (string) self::ROW,
                ], '');
            }
        }

        return $lines;
    }

    private function todayLine(DateTimeImmutable $from, int $width, int $height): string
    {
        if (!$this->showToday) {
            return '';
        }
        $today = $this->today ?? new DateTimeImmutable('today');
        $x = (self::days($from, $today) + 0.5) * self::DAY_WIDTH[$this->scale];
        if ($x < 0 || $x > $width) {
            return '';
        }

        return Html::tag('line', [
            'class' => 'caelrik-gantt-today',
            'x1' => self::n($x),
            'y1' => '0',
            'x2' => self::n($x),
            'y2' => (string) $height,
        ], '');
    }

    /**
     * @param array<string, mixed> $input
     * @return array{DateTimeImmutable, DateTimeImmutable}
     */
    private function readDates(array $input, bool $milestone): array
    {
        $date = static function (mixed $value): ?DateTimeImmutable {
            if (!is_string($value)) {
                return null;
            }
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

            return $parsed !== false && $parsed->format('Y-m-d') === $value ? $parsed : null;
        };
        $start = $date($input['start'] ?? null);
        $end = $milestone || ($input['end'] ?? '') === '' ? $start : $date($input['end']);
        if ($start === null || $end === null || $end < $start) {
            throw new InvalidTaskChange($this->labels['invalid']);
        }

        return [$start, $end];
    }

    private function readProgress(mixed $progress): ?int
    {
        if ($progress === null || $progress === '') {
            return null;
        }
        if (!is_scalar($progress) || preg_match('/^\d{1,3}$/', (string) $progress) !== 1 || (int) $progress > 100) {
            throw new InvalidTaskChange($this->labels['invalid']);
        }

        return (int) $progress;
    }

    /**
     * @return list<string>
     */
    private function readResources(mixed $resources): array
    {
        if (is_string($resources)) {
            $resources = explode(',', $resources);
        }
        if (!is_array($resources)) {
            throw new InvalidTaskChange($this->labels['invalid']);
        }
        foreach ($resources as $resource) {
            if (!is_string($resource) || mb_strlen(trim($resource)) > 100) {
                throw new InvalidTaskChange($this->labels['invalid']);
            }
        }

        return self::resourceList($resources);
    }

    /**
     * Names, trimmed, without empty ones or twice the same.
     *
     * @param array<mixed> $resources
     * @return list<string>
     */
    private static function resourceList(array $resources): array
    {
        $list = [];
        foreach ($resources as $resource) {
            $resource = trim((string) $resource);
            if ($resource !== '' && !in_array($resource, $list, true)) {
                $list[] = $resource;
            }
        }

        return $list;
    }

    private function hasPlanned(): bool
    {
        foreach ($this->tasks as $task) {
            if (($task['planned'] ?? null) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * A task's Planned cell: its planned days, and how late it is (its last day after the
     * planned one). The script writes the lateness again when the task changes.
     *
     * @param array{start: DateTimeImmutable, end: DateTimeImmutable, milestone: bool,
     *     planned?: ?array{DateTimeImmutable, DateTimeImmutable}} $task
     */
    private function plannedText(array $task): string
    {
        $planned = $task['planned'] ?? null;
        if ($planned === null) {
            return '';
        }
        $text = $task['milestone'] || $planned[0] == $planned[1]
            ? $this->time($planned[0])
            : str_replace(
                ['{start}', '{end}'],
                [$this->time($planned[0]), $this->time($planned[1])],
                Html::escape($this->labels['plannedDates']),
            );
        $late = self::days($planned[1], $task['end']);

        return $text . Html::tag('span', ['class' => 'caelrik-gantt-late'], $late <= 0 ? '' : Html::escape(
            ', ' . ($late === 1
                ? $this->labels['lateOne']
                : str_replace('{days}', (string) $late, $this->labels['late'])),
        ));
    }

    private function hasResources(): bool
    {
        foreach ($this->tasks as $task) {
            if ($task['resources'] !== []) {
                return true;
            }
        }

        return false;
    }

    private function readName(mixed $name): string
    {
        $name = is_string($name) ? trim($name) : '';
        if ($name === '' || mb_strlen($name) > 200) {
            throw new InvalidTaskChange($this->labels['invalid']);
        }

        return $name;
    }

    /**
     * The views' buttons: shown by the script, the current one pressed.
     */
    private function viewButtons(): string
    {
        if (count($this->views) < 2) {
            return '';
        }
        $buttons = '';
        foreach ($this->views as $scale) {
            $buttons .= Html::tag('button', [
                'type' => 'button',
                'class' => 'btn btn-outline-secondary caelrik-action-button',
                'aria-pressed' => $scale === $this->scale ? 'true' : 'false',
                'data-scale' => $scale,
            ], Html::escape($this->labels[$scale]));
        }

        return Html::tag('div', [
            'class' => 'btn-group btn-group-sm caelrik-gantt-views',
            'role' => 'group',
            'aria-label' => $this->labels['view'],
            'hidden' => true,
        ], $buttons);
    }

    private function hasSummaries(): bool
    {
        return in_array(true, array_column($this->tasks, 'summary'), true);
    }

    /**
     * The tasks under a summary, at any level, without the summaries.
     *
     * @param array<string, list<string>> $children
     * @return list<string>
     */
    private function leaves(string $id, array $children): array
    {
        $leaves = [];
        foreach ($children[$id] ?? [] as $child) {
            array_push($leaves, ...($this->tasks[$child]['summary'] ? $this->leaves($child, $children) : [$child]));
        }

        return $leaves;
    }

    /**
     * The first and last days shown: the tasks' days, widened to whole weeks or months.
     *
     * @return array{DateTimeImmutable, DateTimeImmutable}
     */
    private function range(): array
    {
        // A summary's days are its tasks'.
        $tasks = array_filter($this->tasks, static fn (array $task): bool => !$task['summary']);
        $planned = array_filter(array_column($tasks, 'planned'));
        $from = min([...array_column($tasks, 'start'), ...array_column($planned, 0)]);
        $to = max([...array_column($tasks, 'end'), ...array_column($planned, 1)]);

        return match ($this->scale) {
            'day' => [$from->modify('-1 day'), $to->modify('+1 day')],
            'week' => [$from->modify('monday this week'), $to->modify('sunday this week')],
            'month' => [$from->modify('first day of this month'), $to->modify('last day of this month')],
            'year' => [$from->setDate((int) $from->format('Y'), 1, 1), $to->setDate((int) $to->format('Y'), 12, 31)],
        };
    }

    private function time(DateTimeImmutable $date): string
    {
        return Html::tag(
            'time',
            ['datetime' => $date->format('Y-m-d')],
            Html::escape($date->format($this->dateFormat)),
        );
    }

    private static function date(DateTimeInterface|string $date): DateTimeImmutable
    {
        if ($date instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($date)->setTime(0, 0);
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException(sprintf('"%s" is not a Y-m-d date.', $date));
        }

        return $parsed;
    }

    private static function days(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        return (int) $from->diff($to)->format('%r%a');
    }

    private static function n(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
