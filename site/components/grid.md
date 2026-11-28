# Grid

A data table on [DataTables 3](https://datatables.net/): sorting, search, column filters, column totals and row groups, inline editing and new rows, columns the user can show or hide, row actions, row selection with bulk actions, paging and export. Rows are rendered by PHP, or loaded by Ajax from your endpoint, a page at a time ([Loading rows by Ajax](#loading-rows-by-ajax)).

<Demo name="grid" :min-height="640" />

<<< @/demos/grid.php

## Client-side or Ajax (server-side)

A grid gets its rows in one of two ways:

| | Client-side: `rows()` | Ajax (server-side): `url()` |
|---|---|---|
| Where the rows come from | PHP renders them in the page | Your endpoint, one page per request |
| Who sorts, searches, filters and pages | The browser | Your endpoint, with `respond()` |
| Without JavaScript | The rows show | The table is empty |
| Good for | Up to a few hundred rows | Any number of rows |

Every feature on this page works both ways: filters, totals and groups, row actions, selection, inline editing, columns to show or hide, export (of the page shown).

## Loading rows by Ajax

`url()` turns on DataTables' [`ajax`](https://datatables.net/reference/option/ajax) and [`serverSide`](https://datatables.net/reference/option/serverSide) options: on each page, sort, search or filter, the browser asks your endpoint for the rows to show. The endpoint answers with `respond()`, called on **the same grid definition** as the page: it then accepts only the declared columns, sorts only the sortable ones, and returns only the declared fields.

Put the definition in one place, a method or a function, and use it in both routes:

::: code-group

```php [Laravel]
use App\Models\Member;
use Caelrik\Ui\Adapters\Laravel\EloquentDataSource;
use Caelrik\Ui\Components\Grid;
use Caelrik\Ui\Components\Grid\Column;
use Illuminate\Http\Request;

final class MemberController extends Controller
{
    private function grid(): Grid
    {
        return Grid::make('members')
            ->caption('Members')
            ->url(route('members.data'))              // Ajax: the rows come from this route
            ->column('id', 'ID', static fn (Column $c) => $c->hidden()->searchable(false))
            ->column('name', 'Name')
            ->column('email', 'E-mail')
            ->column('city', 'City')
            ->pageSize(25);
    }

    // GET /members: the page, with an empty table
    public function index()
    {
        return view('members.index', ['grid' => $this->grid()]);   // <x-caelrik :component="$grid" />
    }

    // GET /members/data: one page of rows, as JSON
    public function data(Request $request)
    {
        return response()->json($this->grid()->respond(new EloquentDataSource(Member::query()), $request->query()));
    }
}

// routes/web.php
Route::get('/members', [MemberController::class, 'index'])->name('members');
Route::get('/members/data', [MemberController::class, 'data'])->name('members.data');
```

```php [Symfony]
use App\Repository\MemberRepository;
use Caelrik\Ui\Adapters\Symfony\DoctrineDataSource;
use Caelrik\Ui\Components\Grid;
use Caelrik\Ui\Components\Grid\Column;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/members')]
final class MemberController extends AbstractController
{
    private function grid(): Grid
    {
        return Grid::make('members')
            ->caption('Members')
            ->url($this->generateUrl('members_data'))  // Ajax: the rows come from this route
            ->column('id', 'ID', static fn (Column $c) => $c->hidden()->searchable(false))
            ->column('name', 'Name')
            ->column('email', 'E-mail')
            ->column('city', 'City')
            ->pageSize(25);
    }

    // GET /members: the page, with an empty table
    #[Route('', name: 'members')]
    public function index(): Response
    {
        return $this->render('members/index.html.twig', ['grid' => $this->grid()]);   // {{ caelrik(grid) }}
    }

    // GET /members/data: one page of rows, as JSON
    #[Route('/data', name: 'members_data')]
    public function data(Request $request, MemberRepository $members): JsonResponse
    {
        // Scalar fields, named like the columns (map other names with fieldMap).
        $qb = $members->createQueryBuilder('m')->select('m.id, m.name, m.email, m.city');

        return $this->json($this->grid()->respond(new DoctrineDataSource($qb), $request->query->all()));
    }
}
```

```php [Plain PHP]
use Caelrik\Ui\Components\Grid;
use Caelrik\Ui\Components\Grid\Column;
use Caelrik\Ui\Data\ArrayDataSource;

function membersGrid(): Grid
{
    return Grid::make('members')
        ->caption('Members')
        ->url('/members.php?data=1')                   // Ajax: the rows come from this URL
        ->column('id', 'ID', static fn (Column $c) => $c->hidden()->searchable(false))
        ->column('name', 'Name')
        ->column('email', 'E-mail')
        ->column('city', 'City')
        ->pageSize(25);
}

// members.php?data=1: one page of rows, as JSON
if (isset($_GET['data'])) {
    $rows = $pdo->query('SELECT id, name, email, city FROM members')->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode(membersGrid()->respond(new ArrayDataSource($rows), $_GET));
    exit;
}

// members.php: the page, with an empty table
echo membersGrid();
```

:::

`ArrayDataSource` pages an array in PHP: fine for a few thousand rows. For more, use `EloquentDataSource` or `DoctrineDataSource`, which page, sort, search, filter and total in the database, or [a data source of your own](../guide/data#data-sources).

### What the browser sends and gets

On each draw, the grid sends a `GET` to its URL with DataTables' parameters, plus its [column filters](#column-filters) as `filter[...]` when it has some:

```
GET /members/data?draw=3&start=25&length=25&order[0][column]=1&order[0][dir]=asc
                 &columns[1][data]=name&search[value]=ada
```

`respond()` reads them and answers with one page, and the counts DataTables needs for its pager:

```json
{
  "data": [{ "id": 7, "name": "Ada Lovelace", "email": "ada@example.com", "city": "London" }],
  "meta": { "page": 2, "perPage": 25, "total": 250, "filtered": 26, "draw": 3, "sort": [{ "field": "name", "direction": "asc" }], "search": "ada" }
}
```

[Data endpoints](../guide/data#grid) describes the whole request and answer, and how column filters, totals and groups travel.

### Good to know

- **The page and the endpoint must build the same grid.** A column only on the page cannot be sorted, searched or returned by the endpoint.
- **Columns that actions, selection or inline editing need**, such as `id`, must be columns of the grid: `respond()` returns nothing else. Make them `hidden()`.
- **Protect the endpoint** like the page, with your framework's middleware, voters or policies: `respond()` does no authorization. Scope the query to what the user may see, e.g. `Member::where('team_id', $user->team_id)`.
- **Searchable columns**: the search box looks in every column that is `searchable()`, the default. Turn it off for columns where a text search makes no sense, such as keys (`searchable(false)` above), numbers or dates.
- **Select the columns' fields** in the query, under the columns' names: a field missing from the rows shows as an empty cell. With Doctrine, select scalar fields rather than entities, and map other names with `fieldMap` (see [Symfony](../guide/symfony)).
- **The table is empty without JavaScript**, because its rows come from the endpoint. Use `rows()` if the rows must show without it.
- **Reload the rows** from your own script, e.g. after a change made elsewhere on the page. The DataTables instance is on the table element once the grid is ready:

  ```js
  document.getElementById('members').caelrik.ajax.reload(null, false);   // false: stay on this page
  ```

- **Other DataTables `ajax` settings**, such as extra headers, go through `options()`, which is applied last:

  ```php
  $grid->options(['ajax' => ['headers' => ['X-Tenant' => $tenant]]]);
  ```

### Ajax with inline editing

The two work together: rows come from `url()`, changes go to `inlineEdit()`. Add the key column the edit URL uses, hidden:

```php
use Caelrik\Ui\Components\Grid\Editor;
use Caelrik\Ui\Data\InvalidCellEdit;

private function grid(): Grid
{
    return Grid::make('members')
        ->caption('Members')
        ->url(route('members.data'))
        ->column('id', 'ID', static fn (Column $c) => $c->hidden())
        ->column('name', 'Name', static fn (Column $c) => $c->editable(Editor::text(60)->required()))
        ->column('role', 'Role', static fn (Column $c) => $c->editable(Editor::select(['admin' => 'Admin', 'member' => 'Member'])))
        ->inlineEdit('/members/{id}')                // {id} takes the row's value
        ->csrf(csrf_token());
}

// PATCH /members/{member}
public function update(Request $request, Member $member)
{
    try {
        $edit = $this->grid()->cellEdit($request->post());
        $member->update([$edit->field => $edit->value]);

        return response()->json($edit->answer());
    } catch (InvalidCellEdit $refusal) {
        return response()->json($refusal->toArray(), 422);
    }
}

// routes/web.php
Route::patch('/members/{member}', [MemberController::class, 'update'])->name('members.update');
```

Write `{id}` in a plain path, not through `route()` or `generateUrl()`: they encode the braces (`%7Bid%7D`), and the grid no longer finds the placeholder. With a prefix, join it: `url('/admin/members') . '/{id}'`.

[Inline editing](#inline-editing) describes the editors, the request and the answer.

## Options

| Method | Use |
|---|---|
| `column($field, $title = null, $configure = null)` | Adds a column; the title defaults to the field name. `$configure` receives the `Column`. |
| `addColumn(Column ...$columns)` | Adds prepared columns (`Column::make('email', 'E-mail')`). |
| `caption($caption, $visuallyHidden = false)` | The table's caption, which names it for screen readers. Always set one. |
| `rows(iterable $rows)` | Client-side data: arrays or objects with the column fields (dot notation for nested values). |
| `url($url)` | Loads the rows by Ajax from this endpoint, which answers with `respond()` (see [Loading rows by Ajax](#loading-rows-by-ajax)). |
| `pageSize($size)`, `pageSizes([10, 25, 50])` | Rows per page, and the choices offered. |
| `searchable(false)` | Hides the search box. |
| `export('copy', 'csv', 'print')` | Export buttons. |
| `actions(Action ...$actions)` | Buttons for each row, in a last column (see [Row actions](#row-actions)). |
| `inlineEdit($url, $method = 'PATCH')`, `csrf($token)` | Where cell changes are saved, and the CSRF token sent with them (see [Inline editing](#inline-editing)). |
| `addRows($url, $method = 'POST')` | An Add row button, for new rows typed with the inline editors; needs `inlineEdit()` (see [Adding rows](#adding-rows)). |
| `groupBy($field)` | Groups the rows by a column, with a heading row per group (see [Totals and groups](#totals-and-groups)). |
| `emptyState($title, $description = null, $action = null)` | What the grid shows when it has no rows (see [Empty states](#empty-states)). |
| `columnToggle($enabled = true, $remember = true)` | A Columns menu to show or hide columns (see [Columns the user can show or hide](#columns-the-user-can-show-or-hide)). |
| `selectable($key = 'id', $name = 'ids')` | A checkbox per row (see [Row selection](#row-selection-and-bulk-actions)). |
| `bulkActions(Action ...$actions)` | Request actions for the selected rows, in a bar above the table. |
| `rowTitle($field)` | The field that names a row in its buttons' and checkbox's accessible names. Default: the first visible column. |
| `labels([...])` | Translates the filter bar, the actions column and the selection: `filters`, `any`, `yes`, `no`, `from`, `to`, `clear`, `actions`, `select`, `selectAll`, `selected` (with `{count}`), `noneSelected`, `bulkActions`, `columns`, `showColumns`, `empty`, `noMatches`, `reset`, the totals' `sum`, `avg`, `count`, `min`, `max`, the groups' `groupRow` and `groupRows` (with `{count}`) and `noGroup`, the number separators `decimal` and `thousands`, inline editing's `edit` and `editField` (with `{column}` and `{row}`), `saved`, `editFailed`, `required`, `invalid`, `tooLong`, `tooLow` and `tooHigh`, and new rows' `add`, `newRow` (the `{row}` in their fields' names, "the new row"), `saveRow`, `cancelRow`, `added` and `addFailed`. |
| `options([...])` | Raw DataTables options, applied last. |

### Columns

```php
Grid::make('orders')
    ->column('id', 'ID', static fn (Column $column) => $column->searchable(false)->width('5rem'))
    ->column('customer.name', 'Customer')
    ->column('total', 'Total', static fn (Column $column) => $column->className('text-end'))
    ->column('internal_ref', null, static fn (Column $column) => $column->hidden());
```

| Method | Use |
|---|---|
| `sortable(false)` | Not sortable (also refused by `respond()`). |
| `searchable(false)` | Not searched (also refused as a filter). |
| `hidden()` | Sent to the client but not shown, e.g. an id for row actions. Never in the Columns menu. |
| `toggleable(false)` | Always shown: not in the Columns menu. |
| `initiallyHidden()` | Hidden until the user shows it from the Columns menu. |
| `className($class)`, `width($width)` | CSS class of the cells, and the column width. |
| `filter(Filter::text())` | A filter in the filter bar (see [Column filters](#column-filters)). |
| `editable(Editor::text())` | The cell can be changed in place (see [Inline editing](#inline-editing)). |
| `total($function = 'sum', $decimals = null)` | A total in the footer: `sum`, `avg`, `count`, `min` or `max` (see [Totals and groups](#totals-and-groups)). |

## Column filters

A column with a filter gets a labelled field in a filter bar above the table, with a **Clear filters** button. The rows update as the user types or picks a value.

```php
use Caelrik\Ui\Components\Grid\Column;
use Caelrik\Ui\Components\Grid\Filter;

Grid::make('orders')
    ->column('customer', 'Customer', static fn (Column $c) => $c->filter(Filter::text()))
    ->column('status', 'Status', static fn (Column $c) => $c->filter(Filter::select([
        'open' => 'Open',
        'paid' => 'Paid',
        'refunded' => 'Refunded',
    ])))
    ->column('gift', 'Gift', static fn (Column $c) => $c->filter(Filter::boolean()))
    ->column('ordered_at', 'Ordered', static fn (Column $c) => $c->filter(Filter::dateRange()));
```

| Filter | Field | Keeps the rows whose value |
|---|---|---|
| `Filter::text()` | A search box | contains the text, ignoring case |
| `Filter::select([value => label])` | A select, with **Any** first | is the chosen value |
| `Filter::boolean()` | A select: **Any**, **Yes**, **No** | is true or false (`1` or `0` in a database) |
| `Filter::dateRange()` | Two date fields, **From** and **To**, grouped under the column title | is a date (`Y-m-d`, with a time or not) in the range, both days included |

- **Client-side**, the browser filters the rows PHP rendered.
- **Server-side**, the grid sends the filters to your endpoint, and `respond()` applies them through the data source: `ArrayDataSource`, `EloquentDataSource` and `DoctrineDataSource` all do (see [Data endpoints](../guide/data#column-filters)).
- **Filters and search** work together, and a filter works on a column that is not `searchable()`. With `searchable(false)` on the grid, the search box is hidden and the filters keep working.
- **Without JavaScript**, the filter bar is not shown, since it needs it to filter.

## Totals and groups

<Demo name="grid-totals" :min-height="520" />

<<< @/demos/grid-totals.php

A column with `total()` gets a total in the table's footer, and `groupBy()` groups the rows:

```php
Grid::make('expenses')
    ->column('team', 'Team', static fn (Column $c) => $c->hidden())
    ->column('item', 'Item')
    ->column('amount', 'Amount', static fn (Column $c) => $c->total())         // sum
    ->column('nights', 'Nights', static fn (Column $c) => $c->total('avg', 1)) // 1 decimal
    ->groupBy('team');
```

- **Totals cover every row that passes the search and filters**, not only the page, and follow them as they change. Empty values are left out, as in SQL: `count` counts the others, and `sum`, `avg`, `min` and `max` only read numbers.
- **Numbers** have no decimals for a count or a whole number, and 2 otherwise, unless you give `$decimals`. `labels(['decimal' => ',', 'thousands' => ' '])` sets the separators.
- **Groups** are sorted first, whatever the user sorts by: sorting a column sorts the rows within each group. Each group on the page starts with a heading row that names it, says how many rows it has and gives its totals. Its count and totals cover the whole group, also when it goes on to the next page.
- **The group column** can be `hidden()`: its value is in the heading row.
- **Server-side**, `respond()` asks the data source for the totals and for the groups of the page, and the endpoint's answer carries them (see [Data endpoints](../guide/data#totals-and-groups)). The built-in sources compute them in the database.
- **Without JavaScript**, the footer has the totals of all rows, and the rows are in group order.
- **For screen readers**, a group's heading is a header cell for the rows that follow it (`<th scope="rowgroup">`), and the footer's totals sit under their column headers.

## Inline editing

<Demo name="grid-edit" :min-height="420" />

<<< @/demos/grid-edit.php

A column with an `Editor` can be changed in place, and `inlineEdit()` says where changes are saved:

```php
$grid = Grid::make('crew')
    ->column('id', 'ID', static fn (Column $c) => $c->hidden())
    ->column('name', 'Name', static fn (Column $c) => $c->editable(Editor::text(60)->required()))
    ->column('role', 'Role', static fn (Column $c) => $c->editable(Editor::select(['eng' => 'Engineer', 'dir' => 'Director'])))
    ->inlineEdit('/crew/{id}')
    ->csrf($token);

// POST /crew/{id}
try {
    $edit = $grid->cellEdit($_POST);            // only an editable column, with a value its editor allows
    $crew->update($id, [$edit->field => $edit->value]);
    echo json_encode($edit->answer());          // {"value": ...}
} catch (InvalidCellEdit $refusal) {
    http_response_code(422);
    echo json_encode($refusal->toArray());      // {"message": ..., "errors": {"name": [...]}}
}
```

| Editor | Field | Value `cellEdit()` gives |
|---|---|---|
| `Editor::text($maxLength = null)` | A text box | The trimmed text |
| `Editor::number($min = null, $max = null, $step = null)` | A number box | An int or a float |
| `Editor::select(['value' => 'Label'])` | A list | One of the values; the cell shows its label |
| `Editor::boolean()` | Yes or No | `true` or `false` |
| `Editor::date()` | A date picker | A day, `Y-m-d` |

`->required()` refuses an empty value; otherwise an empty value is `null`.

- **From the keyboard**: each editable cell has an edit button, named after its column and its row ("Edit Role of Ada Lovelace"). It opens a field named the same way. **Enter** saves, **Escape** cancels, and leaving the field saves. Focus then goes back to the button. A double click on the cell opens the field too.
- **Checked twice**: the browser checks the value with the editor's rules before sending it, and `cellEdit()` checks it again. A refused value keeps the field open, with the message as its description (`aria-describedby`). A refusal from your endpoint is shown the same way: `errors[field]`, or `message`.
- **The request** is a form-encoded `POST` with `field`, `value`, `_method` (`PATCH` by default) and the CSRF field, plus the CSRF header. PHP reads it in `$_POST`, and Laravel and Symfony read `_method`. `{id}` in the URL takes the row's value, so add a column for it (it can be `hidden()`).
- **The answer**: `{"value": ...}` sets the cell to the value as saved, e.g. rounded. A `message` is shown in a toast; without one, "Role of Ada Lovelace saved." is announced. The cell fires `caelrik:edit` with `{field, value, ok, status}`.
- **Totals** of a client-side grid follow the change. A server-side grid's totals come with its next page of rows.
- **Without JavaScript**, cells show their values and no edit button.

## Adding rows

With inline editing on, `addRows()` adds an **Add row** button above the table. It opens a new row at the top, with the editor of each editable column, and Save and Cancel buttons. Try it in the demo above.

```php
$grid = Grid::make('crew')
    ->column('id', 'ID', static fn (Column $c) => $c->hidden())
    ->column('name', 'Name', static fn (Column $c) => $c->editable(Editor::text(60)->required()))
    ->column('role', 'Role', static fn (Column $c) => $c->editable(Editor::select(['eng' => 'Engineer', 'dir' => 'Director'])))
    ->column('team', 'Team')                          // not editable: empty in the new row
    ->inlineEdit('/crew/{id}')
    ->addRows('/crew')                                // needs inlineEdit()
    ->csrf($token);

// POST /crew
try {
    $row = $grid->newRow($_POST);                     // every editable column, each checked by its editor
    $id = $crew->insert($row->values);                // ['name' => 'Ada', 'role' => 'eng']
    echo json_encode($row->answer(['id' => $id, 'team' => 'Core'] + $row->values));   // {"data": {...}}
} catch (InvalidNewRow $refusal) {
    http_response_code(422);
    echo json_encode($refusal->toArray());            // {"message": ..., "errors": {"name": [...], "role": [...]}}
}
```

- **Inline editing is required**: the new row is typed with the editable columns' editors, so `addRows()` without `inlineEdit()` throws a `LogicException`. Columns that are not editable stay empty in the new row; fill them in your answer.
- **From the keyboard**: the button opens the row and focuses its first field. Each field is named after its column ("Name of the new row"). **Enter** in a field, or **Save**, saves; **Escape**, or **Cancel**, removes the row. Focus then goes back to the button. While the row is open, the button focuses it again instead of opening a second one.
- **Checked twice**: the browser checks every value with its editor's rules before sending them, and `newRow()` checks them again. Each refused value gets its message under its field (`aria-describedby`), and focus goes to the first one. Your endpoint's refusals are shown the same way: `errors[field]`, or Laravel's `errors["values.field"]`, else `message`.
- **The request** is a form-encoded `POST` to the `addRows()` URL, with `values[field]` for each editable column, the `csrf()` field and header, and `_method` when the method is not `POST`. PHP reads it in `$_POST['values']`.
- **The answer**: `{"data": {...}}` is the row as saved. **Give every field the grid needs**: its key (`id`), so that its edit and action buttons and its checkbox work, and the columns the user did not type. `$row->answer($saved, 'Ada joined the crew.')` adds a message, shown in a toast; without one, "Row added." is announced.
- **Then**, a client-side grid adds the row where its sorting puts it, and its totals and search include it. A server-side grid reloads its page. The table fires `caelrik:add` with `{ok, status, data}`.
- **The row stays open** while the table is sorted, searched or paged, and keeps what was typed. Columns hidden with the Columns menu have no field until they are shown again.
- **Check that the user may add rows**, as for any other request: `newRow()` only checks the values.

## Empty states

A grid without rows says so, and helps the user to move on:

```php
Grid::make('members')
    ->emptyState(
        'No members yet',
        'Invite your team to get started.',
        Action::link('invite', 'Invite', '/members/invite')->variant('primary')->solid(),
    );
```

- **With no rows at all**, the grid shows the title, the description and the [action](./actions). The default is "No rows to show".
- **When the search or filters match no row**, the grid says so, with a **Clear filters and search** button. The button clears both, and focus moves to the search box, or the first filter.
- Both work client-side and server-side, where the endpoint's `total` tells them apart. `labels()` translates `empty`, `noMatches` and `reset`.

## Columns the user can show or hide

`columnToggle()` adds a **Columns** button next to the page length. It opens a group of checkboxes, one for each column the user may show or hide.

```php
Grid::make('contacts')
    ->column('id', 'ID', static fn (Column $c) => $c->hidden())         // data only: not in the menu
    ->column('name', 'Name', static fn (Column $c) => $c->toggleable(false)) // always shown
    ->column('email', 'E-mail')
    ->column('phone', 'Phone', static fn (Column $c) => $c->initiallyHidden())
    ->columnToggle();
```

- **The choice is remembered** in the browser (`localStorage`), per grid id. `columnToggle(remember: false)` turns that off.
- **The last shown column** cannot be hidden, unless a `toggleable(false)` column is always there.
- **The menu** is a disclosure: the button says whether it is open (`aria-expanded`), and Escape closes it and returns focus to the button. It also closes when focus or a click leaves it.
- **Without JavaScript**, every column but `hidden()` ones is shown, `initiallyHidden()` ones included.

## Row actions

`actions()` adds a last column with a button for each row: [actions](./actions) that open a page or send a request.

```php
use Caelrik\Ui\Components\Action;

Grid::make('members')
    ->url('/members/data')
    ->column('id', 'ID', static fn (Column $c) => $c->hidden())
    ->column('name', 'Name')
    ->column('email', 'E-mail')
    ->actions(
        Action::link('edit', 'Edit', '/members/{id}/edit'),
        Action::request('delete', 'Delete', '/members/{id}')
            ->method('DELETE')
            ->variant('danger')
            ->confirm('Delete {name}?', 'This cannot be undone.')
            ->csrf($csrfToken),
    );
```

- `{field}` takes the row's value. **The field must be a column of the grid**, hidden if it should not show: in server-side mode `respond()` returns nothing else. The grid throws a `LogicException` naming the missing column.
- Each button is named with its label and the row's title, for example "Delete Ada Lovelace", because a screen reader lists many "Delete" buttons otherwise. `rowTitle()` chooses the field, and `ariaLabel()` on an action replaces the name.
- After a request succeeds:
  - a **server-side grid** reloads its page of rows;
  - a **client-side grid** removes the row of a `DELETE`.

  Focus moves to the same button in the row that takes its place, or to the table when the page is empty.
- Exports leave the actions column out.

## Row selection and bulk actions

`selectable()` adds a first column with a checkbox for each row, and a box in its header that selects every row of the page. `bulkActions()` adds a bar above the table: the number of rows selected, and a button for each action.

```php
Grid::make('members')
    ->url('/members/data')
    ->column('id', 'ID', static fn (Column $c) => $c->hidden())
    ->column('name', 'Name')
    ->selectable('id')
    ->bulkActions(
        Action::request('delete', 'Delete selected', '/members/bulk-delete')
            ->method('DELETE')
            ->variant('danger')
            ->confirm('Delete {count} members?', 'This cannot be undone.')
            ->csrf($csrfToken),
    );

// DELETE /members/bulk-delete: ids[]=4&ids[]=9
// Check authorization, and that the user may change each of these rows.
$ids = array_map('intval', $_POST['ids'] ?? []);
```

- **The key** (`id` by default) identifies a row. It must be a column of the grid, hidden or not.
- **The selection** is kept across pages, filters and sorting.
  - The header box is checked when every row of the page is selected, and mixed when some are.
  - Every checkbox is named after its row, for example "Select Ada Lovelace".
- **The bar** says how many rows are selected, in a status that screen readers announce. Its buttons are disabled while no row is selected.
- **A bulk action** posts the selected keys as `ids[]` (the second argument of `selectable()` names them), with the action's method and the CSRF token. `{count}` in its confirmation is the number of rows.
- **After a bulk action succeeds:**
  - a server-side grid reloads its page;
  - a client-side grid removes the rows of a `DELETE`.

  The selection is then cleared, and focus moves to the header box.
- **Without JavaScript**, the checkboxes of a client-side grid belong to the bulk form, so a bulk action posts the checked rows of the page.
- Exports leave the selection column out.

## Accessibility

- A real `<table>` with a `<caption>` and `scope="col"` headers, before and after JavaScript.
- Sort buttons are named ("Name: Activate to sort") and `aria-sort` reports the order; DataTables announces results in a polite status region.
- Every control can be used from the keyboard, and focus stays visible in Windows High Contrast.
- The filter bar is a `search` landmark named "Filters". Each field has a visible label (the column title); a date range is a group named by the column title, with **From** and **To** fields. Paging information is updated as rows are filtered.

## Security

`respond()` only sorts, searches and filters declared columns, rejects malformed field names, escapes `%` and `_` in the search term and text filters, and returns only declared fields, whatever your data source returns. A column filter applies only as its type says: a yes/no filter accepts `1` or `0`, a date range only real dates written `Y-m-d`, and anything else is ignored. Cells are always rendered as text.
