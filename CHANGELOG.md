# Changelog

All notable changes to Caelrik UI (named Celerik UI until 0.6.0) are listed here, newest first. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/). Before 1.0, a minor version (0.x.0) may include breaking changes; they are listed under **Changed** or **Removed**.

The same version is published on Packagist (`caelrik/ui`) and npm (`@caelrik/ui`); up to 0.6.0, as `celerik/ui` and `@celerikui/ui`.

## [Unreleased]

### Added

- **Chart and Gauge**: when their `url()` fails, they say so where the user sees it, with a **Try again** button: "The chart could not be loaded." above a chart's drawing, "The value could not be updated." under a gauge, each keeping what it showed. The message goes once an answer can be used. Translate them with the chart's new `texts()` (`Chart::TEXTS`; `labels()` is the data's) and the gauge's `labels()`. Before, only the console said it.
- **Action**: `refreshes(...$ids)` makes components load their data again once the request succeeded: a grid or a list with `url()` its page of rows, a chart or a gauge with `url()` its data, a scheduler its events. A **New member** button above a grid adds the member and the grid shows it, with no script of your own. `Caelrik.refresh('members')` does the same from a script; each component receives a `caelrik:refresh` event. The admin page recipe and the example's Members page use it.
- **Recipes**: four guides that build a page from start to end, each from code that runs: [an admin page for records](https://kivudesign.github.io/caelrik/guide/recipes/admin-page) (a grid with New, Edit and Delete in modals, and its endpoints), [a dashboard](https://kivudesign.github.io/caelrik/guide/recipes/dashboard) (key figures, a chart with periods, widgets each user arranges), [a file upload with a preview](https://kivudesign.github.io/caelrik/guide/recipes/upload) (FilePond, `UploadHandler`, and a route that serves the picture) and [a form in a modal](https://kivudesign.github.io/caelrik/guide/recipes/modal-form) (posted as a page, or sent by an action). The plain PHP example has the admin page: **Members**, with real endpoints.
- **Setup check**: `php artisan caelrik:check`, `php bin/console caelrik:check` and `vendor/bin/caelrik-check` check that Caelrik UI is set up, and say how to fix what is not: the PHP extensions (`json` and `mbstring`; `fileinfo` and `iconv` for the features that need them), every file of the bundle published where the page loads it and the same as the installed version's (a missing chunk, or assets left from an older version), and, in Laravel and Symfony, what CSRF protection needs (an `APP_KEY` and sessions kept between requests; `framework.csrf_protection`). Its exit code is 1 when it finds an error, for deployments and CI. `--cdn` checks a page that loads the assets from the CDN. See [Check the setup](https://kivudesign.github.io/caelrik/guide/getting-started#check-the-setup).
- **Accordion**: a panel's title can have an icon before it: `panel($title, $content, icon: 'truck')`, a [Bootstrap icon](https://kivudesign.github.io/caelrik/guide/icons)'s name, an `Icon`, or HTML you trust, as a tab's.

### Changed

- **Logo**: a constellation of stars drawn as a "C", in the documentation's blue: on the documentation site, its tab icon and the README.
- **Endpoint errors**: when the endpoint of a grid, a list, a chart, a gauge or a searchable select answers what cannot be used, the browser's console says what was asked, what came back and what to check, once per cause: a server that cannot be reached, a status (404: the route; 401 and 403: signing in and access; 500: the server's log), a page that is not JSON (a login page, a PHP notice before the JSON), or JSON without `data`. The guide's [When an endpoint fails](https://kivudesign.github.io/caelrik/guide/data#when-an-endpoint-fails) lists them.
- **Grid**: a server-side grid whose endpoint fails says "The rows could not be loaded." in the table, with a **Try again** button (`labels()`: `loadFailed`, `retry`). Before, DataTables showed a browser alert ("DataTables warning: … Invalid JSON response"), and the table stayed on "Loading…"; a server that could not be reached left it loading with no message at all.
- **API reference**: it leaves out what Caelrik uses itself, marked `@internal` in the code, which can change in any release: the classes `Support\Arr`, `Support\Url`, `Support\Dates`, `Theme\Console`, `Theme\Stylesheet` and `Setup\CheckConsole` (the `caelrik-theme` and `caelrik-check` commands stay), and methods that components call on each other, such as `Action::isRequest()`, `Column::isFormatted()`, `Icon::html()` and `Theme::rgb()`. If your code calls one, say why in the [issues](https://github.com/kivudesign/caelrik/issues), so that it can be made public.
- A warning in the console when `caelrik.css` is not loaded on a page with components: assets not published, or a wrong URL given to `Assets::tags()`.

### Fixed

- **Symfony**: `assets:install` copies the assets to `public/bundles/caelrik`, where `caelrik_assets()` loads them by default and the guides say they are. Before, it named the folder after the bundle's class and copied them to `public/bundles/caelrikui`: the page loaded no style and no script until `caelrik_assets()` was given that URL. If you pointed it there, remove the URL (or use `asset('bundles/caelrik')`) and run `assets:install` again, which removes the old folder.

### Development

- Dependabot no longer opens update pull requests: dependencies are updated by hand, in a working environment where the tests, the build and the documentation are run before the lockfile is committed (see [CONTRIBUTING](CONTRIBUTING.md#dependencies)).
- The plain PHP example shows its errors on [Hitilafu](https://github.com/bim-g/hitilafu)'s page while it runs with `php -S`: the message, the code around it, the stack trace and the request, and JSON for a `fetch()`. For the exceptions Caelrik throws most (a value a component does not take, an invalid id or field name, a date that is not ISO, an HTTP method a component does not send) the page says what to check (`examples/plain/errors.php`). `wepesi/hitilafu` is a dev dependency: Caelrik UI does not need it, and the example runs as before without it.

## [0.8.8] - 2026-12-10

Formatted grid cells, and fixes. A grid column can show a badge, a link or a number written your way, in client-side and Ajax grids alike. Cells loaded by Ajax are shown as text, as the others are. An alternating timeline follows its own width. Every public method says what it does, and the Timeline page explains add().

### Added

- **Grid**: formatted cells. `Column::format(fn ($value, $row) => ...)` writes what a cell shows: a component (a badge), `Html::raw()` (a link), or a string (a number or a date written your way), escaped. It works for rows given to `rows()` and rows from `url()`: `respond()` sends each formatted cell's HTML with its row, under `@cells`, and `Grid::rowData()` writes a row the same way, for the answer to a new row. Filters and totals keep using the value, and so do sorting and search on the server.

### Changed

- **Documentation**: the Timeline page says what `add()` is for, with a full example: events built from your data, and the same events for the page and a live timeline's endpoint.
- **API reference**: the methods without a description (no docblock, or only `@param` and `@return` lines) say what they do: `Grid::column()` (what its third argument, a function receiving the `Column`, is for) and `Grid::rows()`, `ListView::rows()`, `RecordView::record()`, `TreeView::nodes()` (each node's keys), the `labels()` of Gantt, ListView, RecordView, ThemeBuilder, TreeList and TreeView, `Field::select()`, `Editor::select()` and `Filter::select()`, `Assets::tags()`, the Theme methods, the data classes' constructors (`ArrayDataSource`, `DataRequest`, `Event`, `TimelineEvent`, the checked changes of the board, diagram, Gantt and org chart), the upload classes: 97 methods in all.

### Fixed

- **Grid**: the cells of rows loaded from `url()` show their value as text, as the cells of rows given to `rows()` do. Before, DataTables wrote the endpoint's values into the page as HTML, so markup in your data (a name a user typed, `<img onerror=…>`) ran in the page. A yes/no value now reads Yes or No in both modes.
- **Timeline**: `alternate()` follows the timeline's own width: both sides of the line when it is 36rem (576px) wide or more, one side when narrower. Before, the screen's width decided (768px): a timeline in a frame narrower than that, such as the demos of the documentation, showed every event on one side, and one in a narrow column of a wide screen was squeezed onto both.

### Development

- A test checks that every public method's docblock starts with what the method does, so a docblock of `@param` lines only fails the build. A method that implements an interface's or overrides a parent's is described there.

## [0.8.7] - 2026-12-10

Tiles without a visible title. A tile can leave out its header and let its content fill it, its title kept for screen readers and its Arrange button in the corner.

### Added

- **TileLayout**: a tile without a visible title. `tile($key, $title, $content, titleVisible: false)` has no header, and its content fills the tile (a stat, a chart that says what it is). The title is still required: it stays for screen readers as the tile's name and heading, and names its Arrange button, which sits in the tile's top corner with room left for it. The documentation's dashboard demo shows its Visits stat this way.

## [0.8.6] - 2026-12-10

Chart periods, and links that update a part of the page. A chart offers periods top right (buttons or a dropdown) and actions beside them, and follows the period chosen in place: from its endpoint, or from the page itself with `ajax()`; any link can update one element of the page the same way. A stat can show its icon in a square beside its figures. The split button is one group again, and charts keep ECharts' value labels, readable axis names and a data table for points. Every component's methods are documented in full, on its page and in the API reference.

### Added

- **Chart**: periods and actions. `periods(['today' => 'Today', 'week' => 'This week'], default:, name:, label:)` adds choices of period top right of the chart, in a named group of links, the chosen one marked (`aria-current`), or with `display: 'dropdown'` a button that says the period chosen and opens their list (a native disclosure, so it works without JavaScript too); `period($_GET)` reads the period asked for, checked against them, to build the data. `actions()` adds actions beside them, and the title moves into the header. Without JavaScript, a period opens the page again with `?period=`. With `url()`, the chart loads its data again with the period, in place, `refresh()` included, fires `caelrik:periodchange`, and a status region says "Sales: This week". With `ajax()`, the chart is updated in place from the page itself, with no endpoint. The address keeps every chart's period, and Back and Forward follow. The plain PHP example has a Chart periods page with both.
- **Actions**: `Action::link()->ajax($target)` updates only the element with that id, without leaving the page: the link's page is fetched in the background (with an `X-Caelrik-Target` header), and the element of the answer takes the page's place; its components start and it fires `caelrik:updated`. The address follows the link, Back and Forward bring it back, a status region says its `data-caelrik-updated` text, and focus stays on the link. Without JavaScript, or when it fails, the link opens as usual.
- **Stat**: icon positions. `icon($icon, position: 'start')` keeps the label on top and puts the icon under it, in a square tinted with the stat's color, left of the value, trend and description, as high as they are (2.5rem to 5rem) and centred on them; `position: 'end'` puts it on the right, unless the sparkline is inline, which takes that place. `label` (the default) keeps it small, before the label. The documentation's Stats demo has a row with them.

### Changed

- **Documentation**: every component's methods, in full. Each component page has a Methods table with every method, its default and what it takes: Gauge, Sparkline, Stat and Stats, Map, Diagram, Org chart, Gantt, Timeline, PDF viewer, Media player, QR code and Barcode, the badges, chips, tooltips and progress page, Carousel, Tile layout, Accordion, Card and Splitter, Navigation, Breadcrumb, UserMenu, SplitButton, Toolbar, ContextMenu and Record view get one; the tables already there give the defaults. The Scheduler page says what an event's keys take (an all-day event's end is the day after its last) and what each endpoint receives and answers; the Form page lists what every field takes (`required()`, `placeholder()`, `help()`, `value()`, lengths, `min()` and `max()`, `step()`, `pattern()`, `equalTo()`, `mask()`, `message()`, `columnSpan()`, `attribute()`).
- **API reference**: every public method has a docblock that says what it does, what each parameter takes (its values, units and default) and what it throws. A parameter whose type holds a space (`array<string, mixed>`) is now read, and a description that goes on over several lines stays one.
- **Documentation**: Chart explained from the start. How a chart is built (labels, and datasets that are series, not ECharts' `dataset`); the values each chart type takes, points and bubbles included; dataset options, how to read ECharts' documentation as PHP arrays, and the options used most; `fromRows()` with its rows; an endpoint's answer, in plain PHP, Laravel and Symfony, and what stays on the page; chart options and how they merge, with recipes; every method with its default.
- **Documentation**: one Guide menu instead of Guide and Guides, which split the same guide by where its pages are stored. Its sidebar: Introduction, Setup, Working with Caelrik (data endpoints, icons, theming, accessibility, security), Testing, and Project (roadmap, changelog). The pages keep their URLs.

### Fixed

- **SplitButton**: the main button and the toggle are joined, as in a Bootstrap button group. Before, the main button of a request kept its rounded end corners (it is inside a `<form>`) and the toggle lost all its corners (the menu follows it), so they looked like two separate buttons.
- **Chart**: ECharts' `label` in a dataset's options (`['label' => ['show' => true]]`, the values written on the chart) was lost: the dataset's name took its place. `dataset()` now sends it under the dataset's `series` key, which the chart merges into the series; an endpoint can send it there too.
- **Chart**: an axis name (`'yAxis' => ['name' => 'Revenue']`) is written in the page's text color, in light and dark mode, instead of the light grid color, which did not contrast with the page.
- **Chart**: the data table of a scatter or bubble chart has a row per point, with its `x`, `y` (and `r`) in columns, named by its label or its number. It was empty without labels, and showed `[1,2]` or `{"x":1,"y":2}` with them.
- **Chart**: the data table's corner cell is a `td`: an empty `th` was a column header without a name (axe-core's `empty-table-header`).

## [0.8.5] - 2026-12-09

Dark, and list icons colored by their row. Every color option takes `dark`, drawn in its light shade in dark mode. A list view colors each item's icon by a field of its row. The documentation's search box opens on a page loaded before a deploy.

### Added

- **Colors**: `dark`, in every color option: Action buttons, Card (header, footer, border), Diagram steps, Gantt tasks, Gauge (its color and bands), ListView icons, Map markers, Progress, Sparkline, Stat and Timeline events. In dark mode, dark is drawn in its light shade, or it would vanish against the page; a solid dark card header turns light, with dark text. The colors are one list, `Support\Color::NAMES`, that each component's `COLORS` constant takes. `light` stays refused: it would vanish against the light page. The documentation's card colors demo has two dark cards.
- **ListView**: `icon(colorField: 'color')` colors each item's icon by its row: the field names the color (`'danger'`), and `$color` is used when it is empty or names no color. A server-side list sends the row's color in `_iconColor`, not the field. The list icons demo colors each file by its kind.

### Fixed

- **Documentation**: the search box opens on a page loaded before the site was deployed again. The new build renames the search box's files, so opening it failed without a word; the page now reloads once on the new build, and the next click opens it.

## [0.8.3] - 2026-12-08

Stat layouts and list icons. A stat draws its sparkline as bars, puts its value on the label's row or its sparkline beside the text, and a row of stats shows its heading; in light mode, a primary sparkline is blue instead of almost black. A list view shows an icon where an item has no picture. With npm trusted publishing, a refused OIDC exchange explains itself in the release run.

### Added

- **Stat**: `sparkline($values, bar: true)` draws the sparkline as bars, for values counted per period (orders a day); it is an area by default. The documentation's Stats demo shows the orders as bars.
- **Stat**: layouts. `value($value, inline: true)` puts the value on the label's row, with the trend attached under it; `sparkline($values, inline: true)` puts the sparkline beside the label, value and trend, which stay one stacked block. Stacked by default. The documentation's Stats demo shows both.
- **Stats**: `heading('This month', level: 2)` shows a heading before the row of stats, which names the list; `label()` names it for screen readers only. The documentation's Stats demo has a heading.
- **ListView**: icons. `icon($icon, $field, $color)` shows an icon where an item has no picture, centred in a tinted square with rounded corners: the same icon for every item (a Bootstrap icon's name, an `Icon` or trusted HTML), or one named by the row's field, with `$icon` when the field names none. An item shows its picture or its icon, never both. `$color` is `primary` by default, or `secondary`, `success`, `danger`, `warning`, `info`. `respond()` sends a row's icon as SVG in `_icon`. The plain PHP example's List view page shows files with their icons and previews, and reminders.

### Fixed

- **Stat**, **Sparkline**: in light mode, `primary`, `secondary`, `success` and `danger` draw in their plain color, which keeps 3:1 against the page, instead of their dark emphasis shade: a primary sparkline looked almost black. `warning` and `info` keep their emphasis shade, as do all colors in dark mode.
- **Releases**: with trusted publishing, a failed OIDC exchange no longer sends actions/setup-node's unset `${NODE_AUTH_TOKEN}` placeholder to npm (an E401 that hid the cause): the run shows npm's own reason from its verbose log, and the trusted publisher it expects (owner, repository, workflow file). A job without `id-token: write` says so. Both release workflows can be trusted publishers, as npm takes up to 10.

## [0.8.2] - 2026-12-08

A release of the release process: the components, the bundle and the documentation are the same as in 0.8.1. npm receives the version by staged publishing, approved by a maintainer.

### Changed

- **Releases**: with npm trusted publishing, the Release and Publish to npm workflows stage the version (`npm stage publish`) instead of publishing it: it goes live on npm once a maintainer approves it with two-factor authentication, on npmjs.com or with `npm stage approve`, and the run's summary says how. Trusted publishers created since September 2026 allow only staging by default. A refused OIDC token or a token the package disallows is explained in the run.

## [0.8.1] - 2026-12-08

Live timelines, colored cards, and dialogs of the page in the calendar. A Timeline takes icons on its events and follows the server as it goes, updating each event in place; a Card colors its header, footer and border by what it says; clicking a day in the Scheduler opens its event dialog instead of the browser's prompt. A live timeline or progress waits while its page is hidden.

**Before upgrading**: `Scheduler::labels()` no longer takes `newEvent`, the text of the browser's prompt that the event dialog replaces; remove it from your labels, or `labels()` throws.

### Added

- **Card**: colors. `header($color, $solid)` puts the title and subtitle in a header box, `footer($footer, $color, $solid)` tints the footer, and `border($color)` colors the card's border: `primary`, `secondary`, `success`, `danger`, `warning` or `info`, tinted by default (Bootstrap's subtle background and emphasis text) or filled with `solid: true`. Links in a colored box take its text color. The plain PHP example's Accordion, card, splitter page shows a card for each use: a warning, a success, news and a failure.
- **Timeline**: icons and live events. `event(..., icon:)` puts an icon in the marker: a Bootstrap icon's name, an `Icon` or trusted HTML (a text marker or an icon, not both). `TimelineEvent` makes an event beforehand, added with `add()`, and `key:` names it. A live timeline follows the server: `url()` asks an endpoint every `refresh()` seconds (5 by default, 1 to 300), `stream()` listens to Server-Sent Events. Each answer, `{"events": [...], "current", "done"}`, updates the events whose key is shown and adds the others; `"current"` moves the current step and `"done": true` stops it. HTML and icons from the server are cleaned with DOMPurify. `newestFirst()` adds new events at the top and `limit()` keeps the last ones. A status region says the new events and the new current step, a new event's marker shows once that it is new, and a lost endpoint shows a notice with Try again. `TimelineEvent::toEvent()` writes a Server-Sent Event and `Timeline::answer()` a whole answer in the timeline's date format. The answer of a request action with `{"timeline": {"id", "events", "url"}}` adds those events and makes the timeline follow the URL; `Caelrik.updateTimeline(id, data)` and `Caelrik.trackTimeline(id, url)` do it from a script, and each change fires `caelrik:timeline`. A live timeline may start empty. The plain PHP example's Timeline page follows an order from its endpoints.
- **Documentation**: List view pictures. A Pictures section says where `image()` takes its URL and text alternative, how a picture is sized and cropped in a list and in cards, how to change it, and what happens without one; a demo, also on the plain PHP example's List view page, shows trips as cards and as a list.

### Changed

- **Scheduler**: clicking a day, or selecting days or times, opens the event dialog on those dates, with its title field, as the New event button does, instead of the browser's prompt. Deleting asks in an alert dialog (Cancel focused first) instead of the browser's confirm. The `newEvent` label, the prompt's text, is removed: `labels()` no longer takes it.
- **Progress**: a progress that follows a URL does not ask it while the page is hidden (another tab, a minimized window), and asks at once when the page is shown again, as a live timeline does.

## [0.8.0] - 2026-12-05

Components you can edit in place, and data that moves as the server works. Gantt, Diagram, OrgChart, TaskBoard and Grid change from the page (dragging, forms, new items), each with a form class that checks the change on the server, and every form also works without JavaScript. Charts, gauges and sparklines are drawn by **Apache ECharts** and follow live data, as do Diagram and the new live Progress. Tabs have new looks, components take Bootstrap Icons, and the documentation's example app is the plain PHP example.

**Before upgrading**: Chart.js options given to `options()` or `dataset()` must be rewritten for ECharts (see the table under **Changed**); the gauge, sparkline and stat SVG classes are gone, and `Sparkline::points()` is removed. Bootstrap Icons is a new Composer dependency (`twbs/bootstrap-icons`).

### Added

- **Progress**: follows an operation on the server as it runs. `url()` asks an endpoint every `refresh()` seconds (1 by default, 0.25 to 60), `stream()` listens to Server-Sent Events; each answer is JSON, `{"value", "max", "status", "state"}`, every key optional. `done` fills it and stops, `failed` turns it red and stops, and three failed requests in a row fail it too. `status()` adds a status line under it, a status region that screen readers read at each new status (not each new value); `labels()` translates Done, Failed and the lost endpoint's message. The answer of a request action (`Action::request()`) with `{"progress": {"id", "url"}}` makes that progress follow the operation. `Caelrik.updateProgress(id, data)` moves a progress from a script, `Caelrik.trackProgress(id, url)` follows an operation, and each change fires `caelrik:progress`. Every progress now has `data-caelrik="progress"`. The plain PHP example's Live progress page has an export that finishes and an import that fails, with their endpoints.
- **Tabs**: more looks. `justified()` makes the tabs share the full width, all as wide as each other (`fill()` makes each as wide as its label). `align('center')` or `align('end')` places them in their row. `vertical()` puts them in a column beside their panels (`aria-orientation="vertical"`; Up and Down move between them too), in every style: vertical pills, tabs that open towards their panel, or an underline on the panels' side. Where there is no room beside the column, the panels go under it. The plain PHP example's Tabs page shows each look with its code.
- **Documentation**: the example app is the plain PHP example. Each page of `examples/plain` is built into a static page of the documentation site (`site/demos/example/build.php` runs its `index.php` for each one), so a new page or option of the example is online as soon as it is merged. What the pages load is answered in the browser: the grid's rows (searched, sorted and paged), the calendar's events, the org chart's teams and the gauges. A change says that nothing is saved, and each page says how to run the example with its endpoints. A demo's **Open it in the example app** link opens its page.
- **TaskBoard**: cards and columns are added from the board. `createUrl()` adds an Add a card button at the bottom of each column (a title, and a description with `description()`), and `columnUrl()` an Add a column button after the columns (a name, and most cards or none). `newCard()` and `newColumn()` read and check a form (`NewCard`, `NewColumn` with a key made from the name; `InvalidBoardChange` for a 422): a column that is not full, a name no column has. The server answers with the board rendered again or a redirect back to its page; the script puts it in place, moves focus to the new card or column, and sends `caelrik:boardchange`. Without JavaScript the forms open as native popovers and are sent as pages. A board with `columnUrl()` may start with no columns. The plain PHP example's Task board page shows a read-only board, a board whose cards move, and one where cards and columns are added.
- **OrgChart**: editing. `createUrl()` adds an Add a person button, `updateUrl()` a pencil on each person with a Change form (name, job title, and Reports to, which moves them with their team), and `deleteUrl()` a Remove button, confirmed first. `personChange()` and `newPerson()` read and check a form (`PersonChange`, `NewPerson`; `InvalidPersonChange` for a 422): a manager of the chart who is not the person nor under them. The server answers with the chart rendered again or a redirect back to its page; the script keeps the teams open, the team shown alone, the search and the choice, opens the team of a person added or moved, and sends `caelrik:orgchartchange`. `team($id, $managerName)` names the manager of a team's forms. Without JavaScript the forms open as native popovers and are sent as pages. The plain PHP example's Org chart page is editable, with teams loaded when opened.
- **OrgChart**: interactive. `search()` adds a Find a person field: it finds people by name or job title, accents and case aside, opens their teams and says how many it found; Enter goes from one to the next and Arrow Down moves focus to them. `controls()` adds Show every team and Hide every team, and on each manager a button that shows only their team, with a path back up (a navigation of buttons). Hovering or focusing a person highlights them, their managers and their team. `selectable()` makes each name a button and sends `caelrik:select` (`{id, name, title}`) on a click on the card. `teamUrl()` loads a team the first time it is opened (`node(..., teamSize:)`, `fromRows(..., teamSize:)`); the endpoint answers with `team($managerId)`, and without JavaScript the team is a link to it. Each person's item carries `data-person`.
- **Diagram**: editing. `createUrl()` adds an Add a step button, `updateUrl()` a Change form for each step (from its pencil in Steps as text, or by clicking the step) with its text, shape, color and the steps it leads to with their arrows' labels, and `deleteUrl()` a Delete button, confirmed first. `stepChange()` and `newStep()` read and check a form (`StepChange`, `NewStep`; `InvalidStepChange` for a 422); the server answers with the diagram rendered again or a redirect back to its page, and PHP lays it out again. Without JavaScript the forms open as native popovers and are sent as pages. `caelrik:diagramchange` says what changed. The plain PHP example has an editable leave request flow, with its endpoints.
- **Diagram**: built from data, interactive and live. `nodes()` and `edges()` take arrays, `fromRows()` takes database rows whose `next` field is an id, a list of ids or labelled arrows (`['ship' => 'Yes']`). Hovering a step (or focusing it in Steps as text) highlights its arrows and the steps they join. `node(..., url:)` makes a step a link; `selectable()` sends `caelrik:select` (`{id, text}`) on a click, or from the step's button in the text. `state($current, $done)` gives the current step a thick outline and the steps done a check mark, written in the text (`aria-current="step"`, "(Done)") and in the drawing's name; `Caelrik.updateDiagram(id, {current, done})` changes it, and `url()` + `refresh()` follow an endpoint answering a state (JSON) or the diagram rendered again (HTML). Steps and arrows carry `data-step`, `data-from` and `data-to`. Numeric step ids no longer break the drawing, and `fromRows()` reads labelled arrows to numeric ids (`[12 => 'Yes']`, as `json_decode()` gives them).
- **Chart**: gauges and live data. `type('gauge')` is ECharts' gauge (a dial per dataset, named by its labels; the dataset's options are the gauge's). `refresh($seconds)` loads `url()` again every few seconds (not while the page is hidden), and `Caelrik.updateChart(id, data)` gives any chart new data from the page's script: the chart moves to it and its data table follows, and the datasets' options from PHP stay. With `url()`, the datasets given in PHP are the first values.
- **Gantt**: resources and planned days. `resources:` (who works on a task) fills a Resources column and is written after the bar; it changes in the Change and Add forms (`TaskChange::$resources`, `NewTask::$resources`). `planned:` draws a thin bar under the task's own and fills a Planned column with its days and how late the task is, said again after each change.
- **Gantt**: dependencies are drawn and changed. The circle after a bar, a milestone or a summary is dragged onto another task, which then depends on it (a dashed line follows the pointer); the Change form has a Depends on list of checkboxes, made again when it opens. Loops and links between a summary and its tasks are refused and said; the change is sent with `depends[]` and read as `TaskChange::$depends`.
- **Gantt**: views and a year scale. `views(['day', 'week', 'month', 'year'])` adds a View group of toggle buttons (`aria-pressed`) that draws the timeline again at that scale in the page: its range, scale, grid, today's line, bars and arrows, as PHP draws them (`caelrik:viewchange`); dragging follows the view. `scale('year')` shows whole years by month at 1 px a day.
- **Gantt**: summary tasks. `summary()` groups tasks, milestones and other summaries (`parent:` on each): rows follow the tree, indented by level; a summary spans its tasks' days, its progress is theirs weighted by days, and it follows them when they change. With JavaScript a summary's name is a button (`aria-expanded`) that closes and opens its rows (`collapsed:` at first); without it every row is shown. The Add a task form puts a new task under a summary (`NewTask::$parent`).
- **Gantt**: tasks are added, renamed and deleted. `createUrl()` adds an Add a task button (name, start, end, progress, milestone), read with `newTask()` (`NewTask`); the server answers with the new id and the row is drawn from a template PHP renders. `deleteUrl()` adds a Delete button to each Change form, confirmed in a dialog; the row and the dependencies on it go. The Change form renames the task, everywhere its name is written (`TaskChange::$name`). Without JavaScript the forms are sent as pages; `caelrik:taskadd` and `caelrik:taskdelete` are fired.
- **Gantt**: tasks change. With `updateUrl()` (and `csrf()`), a bar is dragged to move its task by whole days, its ends to change its dates, the triangle under it to change its progress, and a milestone to move it; Escape cancels. Each task also has a Change button with a form (start, end, progress) in the browser's popover: the same change from the keyboard, with a single click, and without JavaScript. The row, the bar and the arrows follow; the change is sent to the endpoint and read back with `taskChange()` (`TaskChange`, `InvalidTaskChange`: a 422 puts the task back and its message is read); `caelrik:taskchange` is fired.
- **Chart**: ECharts themes. `theme($theme, $dark = null)` takes the name of a theme ECharts ships (`vintage`, `macarons`, `dark`…, listed by `Chart::themes()`), the name of a theme the page registers with `Caelrik.registerChartTheme()`, or a theme array, such as a JSON file from the ECharts Theme Builder; `$dark` is used in dark mode. Each built-in theme is a small chunk, loaded only by the charts that use it.
- **Chart**: through `options()`, heatmaps, treemaps, sunbursts, funnels, sankeys, candlesticks, box plots and gauges, with zooming (`dataZoom`), color scales (`visualMap`), a toolbox (save as image…), calendars and mark lines, points and areas. They are in a second chunk, loaded only by the charts that use them.
- **Chart**: `renderer('canvas')` for charts with many thousands of points; SVG is the default.
- **Icons**: components take [Bootstrap Icons](https://icons.getbootstrap.com) (MIT) by name, written inline as SVG: no font or stylesheet to load, the text's color and size, a strict CSP. `Action::icon($icon, $position)` and `iconOnly()` (in toolbars, menus and Grid and ListView rows too), `MenuButton::icon()`, an `icon:` argument on menu, context menu, user menu, navigation, breadcrumb and tab items, `Badge::icon()` and `Stat::icon()`. `Icon::make('check-circle-fill', 'Paid')` writes one anywhere; `Icon::register()` adds another icon set by prefix (`fa:pen`). New Composer dependency: `twbs/bootstrap-icons`.
- **AdminLayout**: `brand($name, $url, logo: '/logo.svg')` shows the application's logo before its name in the app bar, 2rem high (`.caelrik-appbar-logo`).
- **Grid**: new rows, with the inline editors. `addRows($url)` adds an Add row button above the table, which opens a row at the top with the editor of each editable column, and Save and Cancel buttons. The values are checked in the browser, then by `Grid::newRow()`; answer with `NewRow::answer()`, or a 422 with `InvalidNewRow::toArray()` and a message per field. A client-side grid adds the saved row, and a server-side grid reloads its page. It needs `inlineEdit()`. See [Adding rows](https://kivudesign.github.io/caelrik/components/grid#adding-rows).

### Changed

- **Gauges and sparklines are drawn by ECharts**, no longer by PHP as SVG. `Gauge` and `Sparkline` keep their methods, their meter and image names, and their texts. A gauge is a dial with a needle (or a bar with `linear()`) whose number moves to each new value; without JavaScript its value and band are written. Gauges are live with `url()` (an endpoint answering `{"value": 81}`) and `refresh($seconds)`, or `Caelrik.updateChart('cpu', 81)`; sparklines show each value on hover and take new values with `Caelrik.updateChart('visits', [3, 5, 4])`. The markup changed: the `caelrik-gauge-svg`, `-track`, `-fill`, `-range`, `-target`, `-scale` and `-body` classes and the sparkline's SVG shapes are gone. `Stat::sparkline()` is a `Sparkline` too, as an area the width of the tile: each value shows on hover, and `Caelrik.updateChart('{stat id}-sparkline', [...])` gives it new values. Its `caelrik-stat-line` and `caelrik-stat-area` SVG shapes are gone, and `Sparkline::points()` is removed.
- **Chart is drawn by Apache ECharts** (Apache-2.0) instead of Chart.js. The chart is a `<div class="caelrik-chart__surface" role="img">` with an SVG inside, instead of a `<canvas>`; it keeps its data table, its patterns without color and its reduced motion, and its tooltip works under a strict CSP. Rewrite the Chart.js options you pass:

  | Before | After |
  |---|---|
  | `dataset($label, $data, ['borderColor' => '#e60', 'tension' => 0.3, 'fill' => true])` | `dataset($label, $data, ['itemStyle' => ['color' => '#e60'], 'smooth' => true, 'areaStyle' => []])` |
  | `options(['plugins' => ['legend' => ['position' => 'bottom']]])` | `options(['legend' => ['top' => 'bottom']])` |
  | `options(['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]])` | `options(['yAxis' => ['min' => 0, 'minInterval' => 1]])` |
  | `element.caelrik.data`, `.options`, `.update()` | `element.caelrik.getOption()`, `.setOption({...})` |

  The chart chunk is larger: about 215 KB gzipped instead of 72 KB, loaded only on pages with a chart.
- **File Manager**: a Bootstrap look, in light and dark mode. Its toolbar, folder tree, files, menus and dialogs take Bootstrap's colors, radius and font from its CSS variables, so a custom theme restyles them too, and its icons are Bootstrap Icons. jQuery UI's theme and elFinder's `theme.css` are no longer loaded (jQuery UI still runs elFinder's dragging, selecting and dialogs). Before, the File Manager stayed light and grey in dark mode.

### Fixed

- **Documentation**: the dotted background stays still in every browser: it is a layer fixed to the window, instead of `background-attachment: fixed`, which some browsers (iOS Safari among them) ignore. The example app's Admin layout page keeps the app's menu around the demo, shown in a frame, instead of replacing the app with it.
- **Gantt**: the Change form's Depends on list was empty to the eye: its tasks were squeezed to no width beside the legend (Bootstrap floats a legend and clears only the element after it, here a hidden field). The list now follows the legend and clears it.
- **Modal**: the body of a `scrollable()` modal is in the Tab order (`tabindex="0"`), so the arrow keys scroll it without a mouse (WCAG 2.1.1).
- **Chart**: a chart without a fixed height no longer overflows a narrow column (it was at least twice as wide as its minimum height).

### Security

- Dependencies with security fixes: DOMPurify 3.5.1 (bundled by Markdown fields), symfony/html-sanitizer 7.4.25 (used by `EditorHtml::sanitize()`), twig/twig 3.31.1, and, for development, cross-spawn 7.1.2 and babel-plugin-istanbul 8.0.2. `composer audit` finds nothing left.

### Development

- CI runs the documentation site's tests on three runners at the same time, and the browser (a11y) tests on two (Playwright's `--shard`), so they finish sooner. The `docs` and `a11y` checks keep their names: each passes when all its parts pass.
- The documentation has an example app: every demo in the plain PHP example's admin layout, with its grouped menu, light and dark mode, and an overview (`/example/`). A demo's "Open it in the example app" link opens it there, instead of the demo alone. The pages are static, written by `site/demos/build.php` from the same demos.
- The File Manager has a live demo in the documentation: elFinder's connector is answered in the browser, from a sample folder.
- The documentation's components are grouped by kind, as in the plain PHP example's menu: Data, Charts, Planning, Forms, Editors, Documents, Layout, Feedback and Theming. The sidebar has a group for each, with Markdown, Code and the Image editor opening the section that documents them, and the Overview lists each group's components with its demos.
- The Modal and Notification demos show each kind with its own button: a form, a confirmation, long content and a full-screen dialog; a success, an information, a warning and an error, shown with `Caelrik.notify()` when the button is pressed instead of all at once when the page opens.
- The plain PHP example (`examples/plain`) is an admin application instead of one long page: an AdminLayout with a sidebar menu (icons, groups), a light and dark switch and a user menu; a dashboard with stats, a chart and an agenda; and a page for every component and its options (every chart type, every kind of field…), grouped by kind in the menu (Data, Charts, Planning, Forms, Editors, Documents, Layout, Feedback). Each page has its breadcrumb, a sentence on what it shows, and links to its documentation and its code; most show the documentation's demos, the same code as on the site. Its look is its own stylesheet (`example.css`), on Bootstrap's variables.
- The Admin layout's documentation page no longer grows forever: its demo was taller than its frame (the layout fills the window, plus the demo page's padding), so the frame kept growing and the rest of the page could not be reached. A layout demo is now the whole page, without a second `<main>` around it, and a demo frame stops growing when its page grows with it.
- Commit messages and pull request titles start with a tag instead of a Conventional Commits type: `[NEW] grid: column filters`, `[FIX] a11y: focus ring on tabs`. [CONTRIBUTING.md](CONTRIBUTING.md) lists the tags; the pull request labels, the release notes (with new **Enhancements** and **Security** sections), Dependabot and the release commit follow them, and the **Commit tags** check fails a pull request whose title or commits do not start with a tag.
- The Icons guide lists every Bootstrap Icon installed with Caelrik, searchable by name, tag or category; choosing one copies its name and shows how to use it (`npm run docs:icons`, part of `docs:generate`).
- The Grid page compares rows given at once with rows loaded by Ajax, and its Loading rows by Ajax section has a complete controller and routes for Laravel, Symfony and plain PHP.
- The plain PHP example's Org chart page shows the same company four ways, each with its code: a simple chart, with a search and controls, with teams loaded when opened, and editable.
- The roadmap plans integration testing of every component before 1.0.

## [0.7.4] - 2026-11-28

The first version of `@caelrik/ui` on npm, and so on jsDelivr (`Assets::cdnUrl()`): the npm step of the 0.7.0 and 0.7.1 releases stopped on a one-time password (EOTP). The code is the same as 0.7.1. There is no 0.7.2 or 0.7.3: the release of 0.7.2 failed before tagging, and the tag of 0.7.3 was deleted.

### Added

- **Publish to npm** workflow (Actions, with a version), for maintainers: it publishes a released tag to npm as it is, when the npm step of its release failed, older tags included. A version older than npm's `latest` goes to the `previous` tag.

### Fixed

- Releases publish `@caelrik/ui` to npm without a one-time password: with npm trusted publishing (GitHub's OIDC token, no secret and no 2FA prompt) or an access token that bypasses two-factor authentication. When npm asks for a one-time password, the run says which token to create.

## [0.7.1] - 2026-11-23

The repository and its documentation follow the rename: they are now `kivudesign/caelrik` and <https://kivudesign.github.io/caelrik/>. The code and the names in it do not change.

### Changed

- The repository is now [kivudesign/caelrik](https://github.com/kivudesign/caelrik) (GitHub redirects the old address), and the documentation is at <https://kivudesign.github.io/caelrik/>: the links in the README, the guides, the package metadata (`composer.json`, `package.json`) and the theme schema follow, and the site is built for `/caelrik/`.

### Fixed

- The changelog page of the documentation renders again: the 0.7.0 migration table has `{{ caelrik_assets() }}`, which the site tried to run as code.

## [0.7.0] - 2026-11-23

Celerik UI is now **Caelrik UI**. This release only renames the project: the packages (`caelrik/ui` on Packagist, `@caelrik/ui` on npm), the PHP namespace, the bundle files and every `caelrik-` name in HTML, CSS and JavaScript. Nothing else changes; the table below lists each name to replace.

### Changed

- **Celerik UI is now Caelrik UI** ([#185](https://github.com/kivudesign/caelrik/issues/185)), a name of its own, apart from other companies and products. This is a breaking change, with no aliases: every name below changes at once.

  | Before | After |
  |---|---|
  | `composer require celerik/ui` | `composer require caelrik/ui` |
  | `npm install @celerikui/ui` | `npm install @caelrik/ui` |
  | `Celerik\Ui\…` (PHP namespace) | `Caelrik\Ui\…` |
  | `public/celerik.js`, `public/celerik.css`, `resources/scss/celerik.scss` | `caelrik.js`, `caelrik.css`, `caelrik.scss` |
  | CSS classes `celerik-*`, CSS custom properties `--celerik-*` | `caelrik-*`, `--caelrik-*` |
  | `data-celerik`, `data-celerik-options` and the other `data-celerik-*` attributes | `data-caelrik*` |
  | Events `celerik:*` (`celerik:ready`, `celerik:change`…) | `caelrik:*` |
  | `window.Celerik` | `window.Caelrik` |
  | Laravel: `CelerikServiceProvider`, `<x-celerik-assets />`, `<x-celerik />`, `vendor:publish --tag=celerik-assets` (and `celerik-elfinder`) | `CaelrikServiceProvider`, `<x-caelrik-assets />`, `<x-caelrik />`, `--tag=caelrik-assets` (`caelrik-elfinder`) |
  | Symfony: `CelerikUiBundle`, `CelerikTwigExtension`, `{{ celerik_assets() }}`, `{{ celerik() }}` | `CaelrikUiBundle`, `CaelrikTwigExtension`, `{{ caelrik_assets() }}`, `{{ caelrik() }}` |
  | `vendor/bin/celerik-theme` | `vendor/bin/caelrik-theme` |

  To migrate, replace `Celerik\Ui` with `Caelrik\Ui` in PHP, and `celerik` with `caelrik` in your own CSS, JavaScript and templates where they use these names. `Assets::cdnUrl()` now points to `@caelrik/ui`, which starts at 0.7.0. The GitHub repository and the documentation site keep their addresses until the repository is renamed; GitHub redirects the old ones then. The old packages stay published at 0.6.0.

## [0.6.0] - 2026-11-23

Phase 8 (Visualization, media and specialized editors): gauges and sparklines, a Gantt chart, a map, an org chart and flowchart diagrams; QR codes and barcodes; a PDF viewer and a media player; and form fields for signatures, Markdown, code and picture editing. The charts, diagrams and codes are drawn by PHP as SVG with text alternatives; PDF.js, Plyr, CodeMirror, marked and DOMPurify are loaded only by pages that use them. It also fixes `Url::safe()`, which let `javascript:0` and `data:1` through, and `Html::tag()` closing `<track>`. Code fields need the page's nonce under a strict Content Security Policy (see the CSP guide).

### Added

- **Image editor** (`Field::file()->imageEditor($ratios, $maxSize)`, native, 9 KB, loaded only by forms that use it): once a picture is chosen, crop it (free or in shapes such as 1:1 or 16:9), rotate and flip it, and the edited picture, at most `$maxSize` pixels, replaces the chosen file in the input. The crop area moves with the pointer (drag it or a corner), with the arrow keys (Shift resizes), or by its position and size in number fields; a status says the size sent. The camera's orientation is applied; the type and name are kept. No CSP change (`createImageBitmap`); without JavaScript the file is sent as chosen. Filerobot Image Editor was evaluated and not used: a beta that bundles React, Konva and styled-components (injected styles), with no keyboard or screen reader way.
- **Code field** (`Field::code()`, with CodeMirror 6, loaded only by forms that use it): line numbers, syntax colors (as classes, 4.5:1 in light and dark mode), brackets, folding, search and Undo, for `language()` javascript, typescript, jsx, php, html, css, json, sql, python, markdown or xml (each grammar loaded on its own). The editor's text is a multi-line text box named by the label, with the field's description, required and error states; an error moves focus to it. Tab moves to the next field (no keyboard trap; Ctrl+] and Ctrl+[ indent), or indents with `tabIndents()` (Escape then Tab leaves), and the text under the editor says which. The textarea keeps the text for validation, submit and reset; without JavaScript it is a plain textarea. Under a CSP, CodeMirror's stylesheet takes the nonce of `<meta name="csp-nonce">`.
- **Markdown field** (`Field::markdown()`): the native textarea stays the field, with a WAI-ARIA toolbar (bold, italic, heading, link, lists, quote, code; one tab stop and the arrow keys; Ctrl+B, Ctrl+I, Ctrl+K) whose buttons style the selection or remove the style, through the browser's editing so Undo works; and Write and Preview tabs, the preview rendered by marked and sanitized by DOMPurify (loaded only by forms with a Markdown field). A field with an error goes back to Write; without JavaScript it is a plain textarea. It submits the Markdown text. EasyMDE was not used: its CodeMirror 5 editor is hard to use with a screen reader.
- **Media player** (`MediaPlayer`, with Plyr 3.8, loaded only by pages that use it): a native `<video>` or `<audio>` element (the browser's player without JavaScript) with sources, a poster, captions, subtitles and audio descriptions (WebVTT), given Plyr's accessible controls (named buttons, seek and volume sliders, keys when focused, controls that stay visible). A figure named by its label; `transcript()` writes the words under the player, each time a button that plays the media from there, the line being spoken marked while it plays. Plyr's icons are bundled (never its CDN); `options(['i18n' => …])` translates Plyr. It never autoplays.
- **PDF viewer** (`PdfViewer`, with PDF.js 6, loaded only by pages that use it): a region named by the document's title, its pages drawn near the visible area, each a group ("Page 2 of 12") with a text layer that screen readers read and the browser's search finds; previous and next, a page number, zoom by steps or by a select ("Fit width" follows the viewer's width), announced page changes, and a download link always there, which is also the fallback without JavaScript and when a document cannot be opened. Works under a strict Content Security Policy (no eval, no inline styles); pages stay white in dark mode. The PDF.js worker is built as a `.js` file, which every server sends as JavaScript.
- **Signature field** (`Field::signature()`): a pad to sign on with a mouse, a finger or a pen (pointer events, smoothed lines, sharp on any screen), and a name input, the way for keyboards and screen readers, whose name is drawn on the pad as handwriting. Either way it submits a 600 × 200 PNG as a data URL; `Field::signatureImage()` checks that it is a PNG and returns its bytes. A required signature needs a drawing or a name; Clear empties it; the pad is named "empty" or "signed"; it stays light with dark ink in dark mode and forced colors. Without JavaScript the typed name is submitted as text. No dependency (Components.md suggested signature_pad).
- **QR code** (`QrCode`) and **barcode** (`Barcode`), drawn by PHP as SVG (no JavaScript, no inline styles, no dependency). The QR code encoder (`Support\QrMatrix`) covers versions 1 to 40, levels L, M, Q and H, numeric, alphanumeric and UTF-8 text, and picks the smallest version and the best mask; barcodes are Code 128 (digits packed two by two) and EAN-13 (the check digit added or checked). Each is an image named by its label, with its value written under it (a link when the QR code holds a web address); codes stay dark on a light tile in dark mode and in forced colors. Every version and level is decoded by an independent reader (ZXing) in the tests.
- **Diagram** (`Diagram`): a flowchart drawn by PHP as an SVG (no JavaScript, no inline styles): boxes, terminals and decisions in six colors, wrapped texts, arrows with labels, downwards or to the right. Steps are placed in ranks; loops are dashed and drawn around the side; an arrow that skips ranks gets its own lane; each rank is ordered to cross fewer arrows. The drawing is an image named by its caption, and "Steps as text" lists every step, its start or end, and where each arrow leads, with links between steps. Mermaid was not used: its `<style>` elements break a strict Content Security Policy.
- **Org chart** (`OrgChart`): people in nested lists, named by the chart, drawn as a tree by CSS (borders for the lines, no inline styles, no JavaScript needed), and as an indented list in a narrow container; wide charts scroll sideways in a named region. People come from `node()` or `fromRows()` (database rows), with a job title, a picture or initials, and a link. `collapsible()` and `expandLevels()` add a button on each manager ("Ada Lovelace's team, 3 people", `aria-expanded`) that shows or hides their team. Unknown managers and loops are reported.
- **Map** (`Map`, with Leaflet): markers with popups, and the same places written as a list under the map, the text alternative, with "Show on map" buttons that bring a marker into view, open its popup and move focus to it. The map is a named region whose keys are described; markers are buttons named after their place; Escape closes a popup wherever focus is in the map, and the zoom and close buttons answer Space. Popups are built from text. Wheel zoom is off unless `scrollZoom()`, animations stop for reduced motion, and Leaflet's controls, popups and attribution follow the page's colors, with darkened tiles in dark mode. OpenStreetMap tiles by default, or `tiles()`.
- **Gantt chart** (`Gantt`): a table of tasks, named by its label, with each task's start and end (`<time>` elements), progress and the tasks it depends on; its last column is the timeline. Each row draws its bar as an SVG sized by attributes, so bars line up with their rows without inline styles. Milestones are diamonds and say "Milestone"; the scale is by day (weekends shaded), week or month; a line marks today. With JavaScript, decorative arrows join each task to the tasks that wait for it, and the first scroll brings today into view. The timeline scrolls sideways in a named, keyboard-scrollable region, with the task names kept in view.
- **Gauges and sparklines**:
  - `Gauge`: a value on a scale, as a semicircle or a bar (`linear()`), drawn by PHP as an SVG. A meter (`role="meter"`) named by its label, whose value text gives the value, its band and the target ("72%, High, target 90%"); colored bands whose name is written next to the value; a target mark; `range()`, `format()`, `decimals()`, sizes; colors kept at 3:1, and system colors in forced-colors mode.
  - `Sparkline`: a line, area or bar chart the size of a word, for text, table cells and record views; an image named after its values' range, or `decorative()` next to the written values. `Stat::sparkline()` now draws with it.

### Fixed

- `Support\Html::tag()` closed `<track>` (and `<wbr>`, `<area>`, `<base>`, `<embed>`), which are void elements.
- `Support\Url::safe()` and the image and link checks of `Card`, `ListView`, `TreeView` and `UserMenu` (now using it) let through a scheme followed only by digits, such as `javascript:0` or `data:1`, which PHP's `parse_url()` reads as a host and a port; they also refused relative paths with a colon, such as `/a:1`. The scheme is now read as browsers read it.

## [0.5.0] - 2026-11-20

Phase 7 (Display and feedback): a record view; stat tiles with trends and sparklines, and dashboard widgets; badges, avatars, chips, tooltips, popovers, progress bars and circles, loaders and skeletons; a timeline and a carousel. It also fixes charts that stopped growing with their container.

### Added

- **Timeline and carousel**:
  - `Timeline`: a named ordered list of events, each with a title, a date in a `<time>` element or a text, a description, a colored marker (with a short text such as "✓"), a link, and a current step (`aria-current="step"` and a ring); `alternate()` uses both sides of the line on wide screens. Plain HTML.
  - `Carousel`: the WAI-ARIA carousel, with picture slides (cropped to a ratio, captioned, lazy after the first) or HTML slides; Previous, Next and a 24px button per slide; the new slide announced; touch swipe; the height of the tallest slide. `autoplay()` comes with a Stop button first, pauses for the pointer and focus, stops once the user picks a slide and does not start for reduced motion (WCAG 2.2.2). Without JavaScript the slides are shown one under the other.

- **Display elements**:
  - `Badge`: a status or count in an AA color, with a text for screen readers only ("3 unread messages").
  - `Avatar`: a picture or initials on a color from the name, named after the person, with a status dot told apart by its shape (online, away, busy, offline); `decorative()` next to a written name.
  - `Chip`: plain; removable (a 24px Remove button that takes its hidden field away, moves focus to the next chip, announces it and fires a cancelable `celerik:remove`); or a filter checkbox posted with its form.
  - `Tooltip`: the WAI-ARIA tooltip, meeting WCAG 1.4.13 (hoverable, Escape hides it without moving focus, persistent); it describes its control and flips or slides to stay on screen.
  - `Popover`: a native disclosure with a titled panel; Escape, focus and clicks elsewhere close it.
  - `Progress`: a native `<progress>` bar or an SVG progressbar circle, determinate or not, with colors kept at 3:1, without inline styles.
  - `Loader` and `Skeleton`: status regions saying what is loading; their animations stop or slow for reduced motion.

- **Stat tiles and dashboards**:
  - `Stat`: a label, a value, a trend against a previous period said in words ("Up 12.5% vs last month", green or red as `goodWhen()` says), a description, a link covering the tile, and a sparkline: an SVG drawn by PHP, named after its values, with colors kept at 3:1 contrast.
  - `Stats`: a named list of stat tiles in 1 to 6 columns.
  - Dashboard widgets: charts, grids and stats in a `TileLayout`; a chart redraws when its tile is resized, and a stat in a tile has no second border.

- **Record view** (`RecordView`, Filament's infolists): a read-only layout of a record's fields, by sections, each a heading and a description list in 1 to 4 columns (one on small screens). The record is an array, an ArrayAccess (an Eloquent model) or an object, read with dot notation. `RecordView\Entry` shows text, e-mail and phone links, safe URLs, dates in `<time>`, formatted numbers, yes or no, colored badges, lists and pictures, with `format()`, `placeholder()`, `help()` and `span()`; empty values show a dash read as "Not set".

### Fixed

- A chart without a fixed height grows again when its container gets wider (a wider window, a widened tile). Its container now keeps the chart's shape with a CSS aspect ratio (2:1, square for round charts) and the chart fills it; Chart.js' own ratio capped the height at the container's, so the chart kept its first width.

## [0.4.0] - 2026-11-19

Phase 6 (Navigation and layout): an admin layout with navigation, breadcrumb and user menu; menu and split buttons, toolbars and context menus; accordion, card, splitter and tile layout. It also brings the Kanban task board, the last item of Phase 5.

### Added

- **Tile layout** (`TileLayout`, the Telerik TileLayout): dashboard tiles, titled regions spanning columns and rows of a grid (one column on small screens). With `reorderable()` and `resizable()`, each tile's Arrange button shows one-click tools (move earlier or later, narrower, wider, shorter, taller), arrow keys move it and Shift arrows resize it, and it can be dragged by its button or its corner. Tiles move in the page, so the reading order follows the screen; each change is announced, kept in the browser with `remember()` and fired as `celerik:change`.
- **Accordion, card and splitter**:
  - `Accordion` (the Telerik PanelBar): WAI-ARIA accordion headings and regions, one panel open at a time or `multiple()`, arrow keys between headings; every panel shown without JavaScript.
  - `Card`: title (a link covering the card, its actions above it), subtitle, text, picture, content and footer.
  - `Splitter`: panes side by side or stacked, resized from WAI-ARIA window splitter dividers with the keyboard (arrows, Home, End, Enter) or any pointer, sizes remembered on request and set without inline styles.

- **Menus and toolbar** (WAI-ARIA menu button and toolbar patterns):
  - `MenuButton`: a button that opens a menu of links, actions and dividers. Arrow keys, Home, End and type-ahead move; Escape returns focus; disabled items. Without JavaScript, a plain list.
  - `SplitButton`: a main action and a "More options" menu.
  - `Toolbar`: a named row of controls with one tab stop and arrow keys between them.
  - `ContextMenu`: a menu for the elements matching a selector, opened by a right click, Shift+F10 or the Menu key, its `{field}`s filled from the element's `data-*` values.
  - `Navigation::horizontal()`: a site's menu bar, its groups dropping down and closing with Escape or when focus leaves.

- **Admin layout**: `AdminLayout` frames an admin screen with a skip link, an app bar, a sidebar and the main content.
  - `Navigation`: links and groups (native disclosures). The current page has `aria-current="page"`, or its section `aria-current="true"`, and its group starts open.
  - `Breadcrumb`: a navigation landmark ending with the current page.
  - `UserMenu`: the user's name and picture or initials, links and actions such as Sign out, in a disclosure that Escape closes.
  - On small screens the sidebar is Bootstrap's offcanvas, opened by the app bar's menu button; without JavaScript it is shown above the content.

- **TaskBoard**: a Kanban board, `TaskBoard::make()->columns([...])->cards($tasks, column: 'status')->moveUrl('/tasks/{id}/move')`.
  - Cards move three ways: dragged (SortableJS), from the keyboard (Space, arrows, Space or Escape, each step announced), or with a Move form on each card that posts without JavaScript and moves cards without dragging (WCAG 2.5.7).
  - Column limits, counts in the column headings, card titles, descriptions, meta texts and links.
  - `TaskBoard::cardMove($_POST)` reads a move (a column of the board and a position); a refused move (`InvalidCardMove`, 422) puts the card back and says why.

### Changed

- The bundle includes SortableJS 1.15 (MIT), loaded only on pages with a task board.

## [0.3.0] - 2026-11-19

Phase 5 (Data): grid filters, actions, selection, columns to show or hide, empty states, totals and groups, inline editing; actions that open a form in a modal; ListView, TreeView and TreeList. It also brings the flat design and field border contrast prepared as 0.2.1, which was not published.

### Added

- **Grid column filters**: `Column::filter()` with `Filter::text()`, `Filter::select([...])`, `Filter::boolean()` and `Filter::dateRange()`. They appear in a filter bar above the table (a `search` landmark with a labelled field per column and a **Clear filters** button) and work client-side, and server-side through `respond()` with `ArrayDataSource`, `EloquentDataSource` and `DoctrineDataSource`. `Grid::labels()` translates the bar.
- **Actions** (`Celerik\Ui\Components\Action`): `Action::link()` and `Action::request()`, buttons usable anywhere.
  - A request action is a form that posts without JavaScript, with `_method` and the CSRF token.
  - With JavaScript, it asks for confirmation in an accessible alert dialog (`confirm()`), sends the request with `fetch`, shows the answer's `message` in a toast, and fires `celerik:action`.
- **Grid row actions**: `Grid::actions()` adds a last column with the actions for each row.
  - Each button is named with its label and the row's title, for example "Delete Ada Lovelace" (`Grid::rowTitle()`).
  - After a request succeeds, a server-side grid reloads its page, and a client-side grid removes a deleted row. Focus moves to the next row's button.
  - Exports leave the column out.
- **TreeList**: a table whose rows nest like a tree, `TreeList::make()->column(...)->rows($rows, 'id', 'parent_id')` or nested `children`.
  - A plain table without JavaScript; with it, a WAI-ARIA treegrid: rows open and close, one tab stop, arrow keys between rows and cells.
  - Expand all and Collapse all, row actions (a deleted row goes with its descendants), indentation by classes for a strict CSP.
- **TreeView**: a WAI-ARIA tree, `TreeView::make()->nodes([...])` or `fromRows($rows, 'id', 'parent_id', 'name')`.
  - Nested lists that work without JavaScript; with it, one tab stop, arrow keys, Home and End, type-ahead and `*`.
  - Nodes can be links, or radio buttons (`selectable()`) or checkboxes (`checkable()`, with mixed parents) posted with the form.
  - `hasChildren` nodes load their children from `url()` when they first open; `TreeView::children()` answers.
- **ListView**: a list of items with a pager, `ListView::make()->title('title')->link('/articles/{id}')->description('summary')->meta('author', 'published')`.
  - Client-side rows, or a server-side endpoint answered with `respond()`.
  - Search, a choice of sorts, a list or cards layout, pictures, actions (with forms) and an empty state.
  - The pager is a named `<nav>`; changing page moves focus to the list and the status says which items are shown.
- **Actions that open a form in a modal**: `Action::request(...)->form($form, 'Edit {name}', 'Save')`, on a page or in a grid's rows.
  - In a grid, the form opens with the row's values and a title for the row; the modal is written once for all rows.
  - The form's own checks run first, then its fields are sent to the action's URL with its method and CSRF token.
  - A 2xx answer closes the modal, shows its message and refreshes the grid; a 422 answer's `errors` are shown on their fields.
  - Focus starts in the first field and returns to the action's button.
- **Grid inline editing**: `Column::editable(Editor::text()|number()|select()|boolean()|date())` lets the user change a cell in place, and `Grid::inlineEdit($url)` says where changes are saved.
  - An edit button per cell, named after the column and the row, opens a labelled field: Enter or leaving it saves, Escape cancels, and focus returns to the button.
  - The browser checks the value with the editor's rules, and `Grid::cellEdit($_POST)` checks it again on the server: only editable columns, typed values. `InvalidCellEdit::toArray()` answers a refused value, which stays in the field with its message.
  - Client-side and server-side grids; client-side totals follow the change.
- **Grid column totals and row groups**: `Column::total('sum'|'avg'|'count'|'min'|'max', $decimals)` adds a total in the footer, and `Grid::groupBy($field)` groups the rows, with a heading row per group that names it, counts its rows and gives its totals.
  - Totals and group counts cover every row that passes the search and filters, not only the page.
  - Server-side, `respond()` asks the data source for them (`DataRequest::$totals` and `$groupBy`), and the Array, Eloquent and Doctrine sources compute them, in the database for the last two. Endpoints answer them in `meta.totals` and `meta.groups`.
  - Translatable labels and number separators (`decimal`, `thousands`).
- **Grid empty states**: `Grid::emptyState($title, $description, $action)` for a grid without rows. When search or filters match nothing, the grid says so, with a **Clear filters and search** button that moves focus back to the search box.
- **Columns the user can show or hide**: `Grid::columnToggle()` adds a Columns menu, a disclosure with a checkbox per column.
  - `Column::toggleable(false)` keeps a column always shown, and `Column::initiallyHidden()` starts one hidden.
  - The choice is kept in `localStorage` per grid, unless `remember: false`.
  - The last shown column cannot be hidden.
- **Grid row selection and bulk actions**: `Grid::selectable($key, $name)` adds a checkbox per row and a box for the page, and `Grid::bulkActions()` adds a bar with the number of rows selected and request actions for them.
  - The selection is kept across pages, filters and sorting.
  - A bulk action posts the selected keys (`ids[]`), and `{count}` in its confirmation is their number.
  - After it succeeds, a server-side grid reloads its page, and a client-side grid removes deleted rows.
  - Without JavaScript, the bulk form posts the checked rows of a client-side grid.
- `DataRequest::$conditions` (`contains`, `gte`, `lt`), read from `filter[...]` by `DataRequest::fromArray(..., filterTypes: [...])`, and `DataRequest::containsPattern()`. The response's `meta` lists them as `conditions`.

### Changed

- A grid without rows, or without matches, shows Celerik's empty states instead of DataTables' "No data available in table" and "No matching records found".
- Column filters find their column by name, so they keep working when a selection column comes first.
- `ArrayDataSource` matches a true/false value with a `1`/`0` filter, as a database does, as well as with "Yes"/"No".
- **The grid runs on DataTables 3** (with the Buttons extension 4) instead of 2. Raw options passed with `Grid::options()` follow DataTables 3. A server-side grid tells DataTables where its endpoint's row counts are (`ajax.dataSrc` on `meta`), as DataTables 3 makes its own requests rather than jQuery's.
- `<html>` gets a `celerik-js` class once the bundle runs, to show what needs JavaScript (such as actions that open a form).
- **A flat design for every component** (`resources/scss/_flat.scss`): 1px borders instead of drop shadows, and no bevels or gradients.
  - Toasts, searchable-select dropdowns and the calendar's popovers and event dialog have borders instead of shadows.
  - The calendar toolbar has outline buttons; the current view and the New event button are filled with the primary color. Weekday names and day numbers are plain text, underlined on hover and focus.
  - The file manager has a light, flat toolbar, sidebar and status bar, and borderless toolbar buttons.
  - The upload area is a plain dashed panel that follows dark mode.
  - Charts use a solid palette (`--celerik-chart-1` to `6`, with 3:1 and more on the page in light and dark mode), and take their text, grid lines and font from Bootstrap. Colors set in PHP still win.
- Field borders have a 3:1 contrast on the page (WCAG 1.4.11) without a custom theme: `--celerik-input-border` (#6c757d light, #8c959f dark) on inputs, selects, checkboxes, searchable selects, the rich text editor and one-time code boxes. Before, Bootstrap's #dee2e6 border (1.3:1) was used unless a custom theme set one.
- A theme's stylesheet no longer fills the calendar's buttons: the calendar follows `--bs-primary` and `--celerik-on-primary` through celerik.css.

## [0.2.0] - 2026-11-16

### Removed

- **The Material and Tailwind looks.** Celerik UI is now Bootstrap only, which keeps it simple to maintain: `celerik-material.css`, `celerik-tailwind.css`, their presets and their SCSS are gone, along with the ThemeBuilder's "Base look" and "Start from a preset" controls and the documentation's look picker. Your own colors, radius, font and shadow still work through a custom theme (`Theme::toCss()`, the ThemeBuilder, `celerik-theme`). To upgrade:
  - Remove `theme: 'material'` / `'tailwind'` from `Assets::tags()`, `<x-celerik-assets>` and `celerik_assets()`; they now throw an exception that explains the change. The `theme` parameter is deprecated: `bootstrap` is its only value.
  - In a saved `theme.json`, remove `"base"` (or keep `"base": "bootstrap"`); a `material` or `tailwind` base is refused with the same explanation. Themes no longer write `base`.
  - `Theme::BASES`, `Theme::base()`, `Theme::getBase()` and `ThemeBuilder::BASE_NAMES` are removed; `Theme::PRESETS` lists the presets (`bootstrap`). `ThemeBuilder::assetsUrl()` is deprecated and has no effect, and `labels()` ignores the `base`, `preset` and `loadPreset` keys.
  - `celerik-theme preset` takes `bootstrap` only, and `build` prints `Wrote <file>.`

### Changed

- A theme's stylesheet starts with `/* Celerik UI theme "Acme". Load it after celerik.css. */` and always binds Bootstrap's components to the theme colors.
- The SCSS entry is `resources/scss/celerik.scss` (it was `resources/scss/themes/bootstrap.scss`).

## [0.1.6] - 2026-11-16

### Added

- Key-value list: `Field::keyValue('headers')` edits pairs (metadata, HTTP headers, settings), a row per pair with Add and Remove. Rows submit as `headers[0][key]` and `headers[0][value]`; `Field::keyValues()` turns them into a `key => value` array, and `value()` takes one. A value needs a key and a key is used once (checked in the browser, the message in its row); `keySuggestions()` and translatable `keyValueLabels()`.
- One-time code field: `Field::otp('code')` is one input shown as a box per character, so phones and browsers can fill the code they received (`autocomplete="one-time-code"`), a pasted `123 456` fills every box, and screen readers hear one text field. `codeLength()` (4 to 10), `alphanumeric()`, and a clear default message.
- Tags input: `Field::tags('skills', ['PHP', 'Laravel'])` takes free-text tags (Enter, a comma or paste) and offers suggestions, local or `remote()`. Submits `skills[]`; `minTags()`, `maxTags()` and a translatable `addText()`. Case-insensitive duplicates are not added, and Enter does not submit the form while a tag is being typed.
- Rating field: `Field::rating('score')` shows 3 to 10 stars (`stars()`), which are native radio buttons: arrow keys, validation and old input work as for a radio group, and no JavaScript is needed. An optional rating has a "No rating" choice; `ratingLabels()` translates the texts.
- Form repeater: `Repeater::make('lines')->schema(...)` repeats a group of fields, submitted as `lines[0][product]`. Users add, remove and (with `reorderable()`) move rows; `min()`, `max()`, `defaultItems()`, `value()` and translatable `labels()`. Row keys are kept, so old input, errors such as `lines.3.qty` and the error summary find their row ([#97](https://github.com/kivudesign/caelrik/pull/97)).

### Development

- Releasing is running the Release workflow with the version: the entries under `[Unreleased]` become the version's section with the date and compare links, committed to `main` by the workflow. A section written beforehand is used as it is.

## [0.1.5] - 2026-11-13

### Added

- Form wizard: `Form::wizard()` shows the form's sections one at a time, with a step indicator and Back and Next buttons. Next checks the step's fields first, Enter means Next, and after a failed submit (browser or server) the form shows the first step with an error. Its texts can be translated ([#95](https://github.com/kivudesign/caelrik/pull/95)).
- Form layout: `Section::make()` (a card with a heading, `collapsible()`) and `Section::fieldset()` group fields; `columns()` on a form or section lays them out in 1 to 6 columns from a breakpoint, and `columnSpan()` widens a field or section. A collapsed section opens by itself when a field inside it has an error ([#95](https://github.com/kivudesign/caelrik/pull/95)).
- Date and time fields: `Field::time()`, `Field::datetime()`, and `Field::dateRange($name, $label, 'date'|'time'|'datetime-local')`, two linked native inputs (`name[start]`, `name[end]`) whose end must be on or after the start ([#94](https://github.com/kivudesign/caelrik/pull/94)).
- Searchable selects ([Tom Select](https://tom-select.js.org)): `Field::select()->searchable()`, `->multiple()` (tags), and `->remote($url)` to load choices from an endpoint as the user types, answered by `$field->respond($source, $_GET)` with any data source ([#92](https://github.com/kivudesign/caelrik/pull/92)).
- Form fields: `Field::radio()` and `Field::checkboxes()` (groups in a fieldset, `inline()`), `Field::switch()`, `Field::range()` (shows its value) and `Field::color()`; `step()` for number, range, date and time fields ([#91](https://github.com/kivudesign/caelrik/pull/91)).

### Changed

- The roadmap aims at Telerik UI's breadth with Filament's depth for admin screens, in phases by family of components. Celerik UI stays free and open source, with no paid or premium editions ([#93](https://github.com/kivudesign/caelrik/pull/93)).

### Fixed

- Client-side validation rejected every time and date-time field with a `min()` or `max()`: Parsley compared them as numbers. Bounds now compare numbers as numbers and ISO dates and times as text, and `17:00:00` equals `17:00` ([#94](https://github.com/kivudesign/caelrik/pull/94)).
- Server errors reported on one item of a field that submits an array (Laravel: `tags.1`, `languages.0`, `photos.0`) were not shown; they now show under the field and in the error summary ([#94](https://github.com/kivudesign/caelrik/pull/94)).

### Development

- Release notes are grouped by kind of change, pull requests are labeled from their title, and a release needs its CHANGELOG section ([#88](https://github.com/kivudesign/caelrik/pull/88)).

## [0.1.3] - 2026-11-12

### Added

- jQuery 4 support: the peer dependency accepts `^3.7.1 || ^4.0.0`, and the tests run on jQuery 4 ([#83](https://github.com/kivudesign/caelrik/pull/83)).

### Changed

- Docs and examples load `jquery@4.0.0` from the CDN ([#83](https://github.com/kivudesign/caelrik/pull/83)).
- The roadmap details Phase 4, forms ([#81](https://github.com/kivudesign/caelrik/pull/81)).

### Development

- Lockfiles are committed, and CI installs from them. A CI job also tests the lowest dependency versions `composer.json` allows ([#63](https://github.com/kivudesign/caelrik/pull/63)).
- Dependabot opens weekly update pull requests for npm, Composer and GitHub Actions ([#63](https://github.com/kivudesign/caelrik/pull/63)).
- Faster browser tests: they wait for animations to finish instead of fixed delays, and run on 4 workers on CI ([#82](https://github.com/kivudesign/caelrik/pull/82)).

## [0.1.1] - 2026-11-11

### Fixed

- Scheduler: day numbers on today's cell were below 4.5:1 contrast. They now use the body text color ([#59](https://github.com/kivudesign/caelrik/pull/59)).

### Development

- GitHub Actions run on Node.js 24 ([#61](https://github.com/kivudesign/caelrik/pull/61)).

## [0.1.0] - 2026-11-11

The first release with the full component set, the prebuilt bundle and the npm package. Version 0.0.2 was published the same day with the same content.

### Added

- **Scheduler** (FullCalendar), with Eloquent and Doctrine event sources ([#19](https://github.com/kivudesign/caelrik/pull/19)).
- **File uploads** (FilePond) and a **rich text editor** (Quill) for forms ([#20](https://github.com/kivudesign/caelrik/pull/20)).
- **Modal**, **Tabs** and **Notification** components ([#21](https://github.com/kivudesign/caelrik/pull/21)).
- **File Manager** (elFinder), with a locked-down configuration ([#22](https://github.com/kivudesign/caelrik/pull/22)).
- Material and Tailwind-inspired themes, dark mode on every theme ([#23](https://github.com/kivudesign/caelrik/pull/23)).
- Accessibility conformance statement and a screen-reader test plan ([#34](https://github.com/kivudesign/caelrik/pull/34)).
- **ThemeBuilder**: theme tokens, `Theme` in PHP, the builder component and the `celerik-theme` CLI ([#45](https://github.com/kivudesign/caelrik/pull/45)).
- Documentation site with live demos, guides and the API reference, on GitHub Pages ([#55](https://github.com/kivudesign/caelrik/pull/55)).
- The bundle is built at release time and published to npm as `@celerikui/ui`, served by jsDelivr (`Assets::cdnUrl()`) ([#56](https://github.com/kivudesign/caelrik/pull/56), [#57](https://github.com/kivudesign/caelrik/pull/57)).

### Changed

- The bundle is split into chunks: each page loads only the code of the components it uses ([#18](https://github.com/kivudesign/caelrik/pull/18)).

### Fixed

- `LIKE` wildcards (`%`, `_`) in Grid search terms are escaped ([#18](https://github.com/kivudesign/caelrik/pull/18)).
- Contrast fixes in dark mode ([#23](https://github.com/kivudesign/caelrik/pull/23)).

## [0.0.1] - 2026-11-04

The Phase 1 MVP ([#11](https://github.com/kivudesign/caelrik/pull/11)).

### Added

- Core: the component contract, registry, assets helper and data layer (`DataRequest`, `DataResult`, `ArrayDataSource`).
- **Grid** (DataTables), **Chart** (Chart.js) and **Form** (Parsley.js and Inputmask) components.
- Laravel adapter (Blade components, Eloquent) and Symfony adapter (bundle, Twig, Doctrine).
- Bootstrap SCSS theme and JS wrappers.
- Examples for plain PHP, Laravel and Symfony.

[Unreleased]: https://github.com/kivudesign/caelrik/compare/v0.8.8...HEAD
[0.8.8]: https://github.com/kivudesign/caelrik/compare/v0.8.7...v0.8.8
[0.8.7]: https://github.com/kivudesign/caelrik/compare/v0.8.6...v0.8.7
[0.8.6]: https://github.com/kivudesign/caelrik/compare/v0.8.5...v0.8.6
[0.8.5]: https://github.com/kivudesign/caelrik/compare/v0.8.3...v0.8.5
[0.8.3]: https://github.com/kivudesign/caelrik/compare/v0.8.2...v0.8.3
[0.8.2]: https://github.com/kivudesign/caelrik/compare/v0.8.1...v0.8.2
[0.8.1]: https://github.com/kivudesign/caelrik/compare/v0.8.0...v0.8.1
[0.8.0]: https://github.com/kivudesign/caelrik/compare/v0.7.4...v0.8.0
[0.7.4]: https://github.com/kivudesign/caelrik/compare/v0.7.1...v0.7.4
[0.7.1]: https://github.com/kivudesign/caelrik/compare/v0.7.0...v0.7.1
[0.7.0]: https://github.com/kivudesign/caelrik/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/kivudesign/caelrik/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/kivudesign/caelrik/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/kivudesign/caelrik/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/kivudesign/caelrik/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/kivudesign/caelrik/compare/v0.1.6...v0.2.0
[0.1.6]: https://github.com/kivudesign/caelrik/compare/v0.1.5...v0.1.6
[0.1.5]: https://github.com/kivudesign/caelrik/compare/v0.1.3...v0.1.5
[0.1.3]: https://github.com/kivudesign/caelrik/compare/v0.1.1...v0.1.3
[0.1.1]: https://github.com/kivudesign/caelrik/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/kivudesign/caelrik/compare/v0.0.1...v0.1.0
[0.0.1]: https://github.com/kivudesign/caelrik/releases/tag/v0.0.1
