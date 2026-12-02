# Gantt chart

Tasks on a timeline, with their progress, milestones and what each task waits for. With endpoints, tasks change: drag a bar to move its task, its ends to change its dates, the triangle under it to change its progress, or use the task's Change button, which also renames and deletes it. The Add a task button adds one.

<Demo name="gantt" :min-height="620" />

<<< @/demos/gantt.php

## Usage

```php
use Caelrik\Ui\Components\Gantt;

Gantt::make('launch')
    ->label('Product launch')
    ->scale('week')                                     // day, week, month or year
    ->views(['day', 'week', 'month', 'year'])           // buttons that switch the scale
    ->task('design', 'Design', '2026-11-02', '2026-11-13', progress: 100)
    ->task('build', 'Build', '2026-11-16', '2026-12-11', progress: 40, depends: ['design'], color: 'success')
    ->milestone('release', 'Release', '2026-12-14', depends: ['build']);
```

- **`task($id, $name, $start, $end, $progress, $depends, $color)`**: both days are included. Dates are `Y-m-d` strings or `DateTimeInterface` objects. `$depends` lists the ids of the tasks it waits for.
- **`milestone($id, $name, $date, $depends, $color)`**: one day, drawn as a diamond.
- **`resources:`** (on a task or a milestone): who works on it, e.g. `['Ada', 'Grace']`. A Resources column says them, and they are written after the bar.
- **`planned:`**: its planned days, `['2026-11-02', '2026-11-11']` (one date for a milestone). They are a thin bar under its own, and a Planned column says them and how late the task is ("2 days late": its last day after the planned one). The timeline includes them.
- **`summary($id, $name, $parent, $depends, $color, $collapsed)`**: a summary task (below). Tasks, milestones and other summaries go under it with `parent:`.
- **`scale()`**: `day` (28 px a day, weekends shaded), `week` (the default, 10 px a day, from Monday), `month` (3 px a day) or `year` (1 px a day). The timeline starts and ends on whole days, weeks, months or years.
- **`views()`**: buttons (Day, Week, Month, Year, in that order) that draw the timeline again at another scale in the page, without a request: its range, its scale, the grid, today's line, every bar and the arrows. They are toggle buttons (`aria-pressed`) in a group named "View", shown with JavaScript; the list must include `scale()`, the first view. Each switch fires `caelrik:viewchange` with `{scale}`, and dragging then moves bars by that view's days.
- **`today($date)`**: the day of the red "today" line; the current day by default, `null` to hide it.
- **`dateFormat()`**: how the start and end are written ("M j, Y" by default).
- **`labels()`** translates the column headers and "Milestone" (`task`, `start`, `end`, `progress`, `depends`, `timeline`, `milestone`), the views (`view`, `day`, `week`, `month`, `year`), and the texts of summaries and of changing tasks (below).

## Summary tasks

```php
Gantt::make('launch')->label('Product launch')
    ->summary('make', 'Making it')
    ->task('design', 'Design', '2026-11-02', '2026-11-13', progress: 100, parent: 'make')
    ->summary('build', 'Build', parent: 'make', collapsed: true)
    ->task('api', 'API', '2026-11-16', '2026-12-04', progress: 40, parent: 'build')
    ->task('ui', 'Screens', '2026-11-23', '2026-12-11', depends: ['api'], parent: 'build')
    ->milestone('release', 'Release', '2026-12-14', depends: ['make']);
```

- **Rows follow the tree**: each summary, then the tasks under it, in the order they were added; the task names are indented by level.
- **A summary spans its tasks**: its first and last days are theirs, its progress is theirs (all the tasks under it, at any level, weighted by their days; milestones aside). It is drawn as a thin bar with a tick at each end, and it is not dragged or changed by itself: it follows its tasks when they change. Other tasks can depend on it.
- **Summaries open and close** with a button: the summary's name, with a chevron (`aria-expanded`, `aria-controls` naming its rows). A summary closed inside an open one keeps its rows closed. `collapsed: true` closes it at first. Without JavaScript every row is shown.
- **The Add a task form** has a Summary list: the new task goes under it, and the summary opens. `NewTask::$parent` is its id (null for none): check it is one of yours.
- A summary needs at least one task; a task's parent must be a summary. Texts: `inSummary` ("in {task}", read after a task's name), `summary` and `noSummary` (the Add form's list).

## Changing tasks

```php
$gantt = Gantt::make('launch')
    ->label('Product launch')
    ->task('design', 'Design', '2026-11-02', '2026-11-13', progress: 100)
    ->task('build', 'Build', '2026-11-16', '2026-12-11', progress: 40, depends: ['design'])
    ->updateUrl('/tasks/{id}')                          // PATCH by default; POST or PUT
    ->csrf($token);
```

With `updateUrl()`, each task can be changed:

- **By dragging**: the bar moves its task (by whole days, its length kept), its left and right ends change its first and last day, and the triangle under the bar changes its progress. A milestone's diamond moves it. The circle after a bar (or a diamond, or a summary) is dragged onto another task, which then depends on it. Escape cancels a drag.
- **With the Change button** of its row: a small form with its name, start, end and progress (a milestone has one date), the tasks it depends on (Depends on, a list of checkboxes), and who works on it (Resources, separated by commas, in a chart that shows resources). It does the same from the keyboard, and with one click or tap instead of a drag, and renames the task. It opens in the browser's own popover, so it is never cut by the table and works without JavaScript.

The row's dates, its progress, its bar and the arrows follow at once. The change is sent to `updateUrl()` ({id} is the task's id) as a form-encoded POST: `name` and `resources` ("Ada, Grace") only when they changed, `depends[]` (only when they changed: an empty first value, then the ids of all the tasks it depends on), `start` and `end` (`Y-m-d`, both days included; only `start` for a milestone), `progress` (0 to 100, when the task has one), `_method` and the CSRF token, in the form and in the `X-CSRF-TOKEN` header. Read it with `taskChange()`:

```php
use Caelrik\Ui\Data\InvalidTaskChange;

// PATCH /tasks/{id}
try {
    $change = $gantt->taskChange($_POST);      // start, end, progress, name, depends, resources (null: not sent)
    if ($change->start < $designEnd) {
        throw new InvalidTaskChange('Build cannot start before the design is done.');
    }
    $tasks->update($id, $change->start, $change->end, $change->progress);
} catch (InvalidTaskChange $refusal) {
    http_response_code(422);
    header('Content-Type: application/json');
    echo json_encode($refusal->toArray());     // {"message": "..."}
    exit;
}
// Without JavaScript the form was sent as a page: go back to the chart.
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
    header('Location: /plan', true, 303);
}
```

`taskChange()` refuses (`InvalidTaskChange`) a date that is not `Y-m-d`, an end before the start, a progress that is not 0 to 100 and an empty name (or one over 200 characters). `$change->depends` is null when the dependencies were not sent, a list (maybe empty) when they were: check that its ids are your tasks'.

- **Planned days** do not change with the task: its Planned cell says again how late it is after each change. `NewTask::$resources` and `TaskChange::$resources` are lists of names, trimmed, without empty ones or twice the same.
- **Dependencies** cannot make a loop (a task waiting for itself, through others), nor link a summary and a task in it: the browser refuses them and says why. Check them on the server too. The Depends on list is made again when a form opens, so it names the tasks there are then. Your own rules throw it too. A refused change, or a failed request, puts the task back as it was, and the message is read. Each change fires `caelrik:taskchange` on the chart, with `{id, start, end, progress, ok}`.

- **Dates written by the browser** after a change follow `dateFormat()` with these letters: `d j D l N w S F M m n Y y` (others are written as they are).
- **The range** of the timeline is the tasks' days when the page is drawn: a bar is dragged within it. A date typed outside it is saved, and drawn once the page is loaded again.
- **Texts** (`labels()`): `resources`, `resourcesHelp`, `planned`, `plannedDates` ("{start} to {end}"), `late`, `lateOne`, `actions` (the column), `change` ("Change {task}"), `name`, `date` (a milestone's field), `save`, `help` (the sentence under the label), `changed`, `changedDates`, `changedMilestone`, `linked`, `unlinked` (what is read after a change), `loop`, `failed` and `invalid`.

## Adding and deleting tasks

```php
$gantt->updateUrl('/tasks/{id}')
    ->createUrl('/tasks')                   // an Add a task button
    ->deleteUrl('/tasks/{id}')              // a Delete button in each Change form; DELETE by default, or POST
    ->csrf($token);
```

- **Add a task** opens a form: name, start, end, progress and a Milestone box. It is sent to `createUrl()` as a form-encoded POST (`name`, `start`, `end`, `progress`, `milestone`, the CSRF token). Read it with `newTask()`, save it, and answer with its id; the new row is added at the end, drawn as PHP draws the others, and the focus goes to its Change button.
- **Delete**, in a task's Change form, asks first. It is sent to `deleteUrl()` with `_method` and the CSRF token. Delete the task and the dependencies on it: in the chart, the row goes and the tasks that waited for it no longer do. The focus goes to the next task's Change button.
- A refused new task or deletion is answered with a 422 and a message, which is read; nothing changes. Each fires `caelrik:taskadd` (`{id, name, start, end, progress, milestone}`) or `caelrik:taskdelete` (`{id}`).

```php
// POST /tasks
try {
    $task = $gantt->newTask($_POST);        // name, start, end, progress (?int), milestone (bool)
    $id = $tasks->insert($task->name, $task->start, $task->end, $task->progress, $task->milestone);
    http_response_code(201);
    header('Content-Type: application/json');
    echo json_encode(['id' => $id]);
} catch (InvalidTaskChange $refusal) {
    http_response_code(422);
    header('Content-Type: application/json');
    echo json_encode($refusal->toArray());
}

// DELETE /tasks/{id}
$tasks->delete($id);                        // and the dependencies on it
echo json_encode(['message' => 'Deleted.']);
```

Without JavaScript both forms are sent as pages: redirect back to the chart. Adding and deleting need `updateUrl()`. Texts: `add`, `create` (the form's button), `delete`, `deleteTask`, `confirmDelete`, `cancel`, `added`, `deleted`, `addFailed` and `deleteFailed`.

## Accessibility

- **A real table** named by the chart's label: task, start and end (`<time datetime>` elements), progress, and the names of the tasks it depends on. The bars are drawn from the same data, and hidden from screen readers, so nothing is told by the drawing alone.
- **Milestones** say "Milestone" in their progress cell, not only by their diamond shape.
- **Summary tasks**: a summary's name is its button ("Build, collapsed"), and a task's row header says which summary it is in ("API in Build"), so the tree is heard as well as seen.
- **The timeline scrolls sideways** in a named region reached with Tab and scrolled with the arrow keys. The task names stay in view, and the first scroll brings today's line into view.
- **Bars** are a light fill with a border in their color (3:1), the done part filled. The arrows between tasks need JavaScript, and are decorative: the "Depends on" column says the same.
- **No inline styles**: each row's bar is an SVG sized by attributes, so it lines up with its row and works under a strict Content Security Policy. In forced-colors mode it uses system colors.
- **Changing tasks without dragging** (WCAG 2.5.7): every drag has the Change button of its row, a real button named "Change {task}", whose form has labelled fields. Focus goes back to the button after Save, to the new task's button after Add, and to the next task's after Delete. Delete is confirmed in a dialog whose Cancel button has the focus. The result of each change, and the reason of a refusal, are read in a status region. A sentence under the label says what can be dragged.
