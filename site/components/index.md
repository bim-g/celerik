# Components

Every component is a PHP class with a fluent API. It renders accessible Bootstrap 5.3 markup, and the JavaScript bundle enhances it on the client. The demos below are the real components, rendered by PHP when this site is built; the site's dark mode applies to them too.

| Component | PHP class | Library |
|---|---|---|
| [Grid](./grid) | `Caelrik\Ui\Components\Grid` | DataTables 3 |
| [List view](./listview) | `Caelrik\Ui\Components\ListView` | – |
| [Tree view](./treeview) | `Caelrik\Ui\Components\TreeView` | – |
| [Tree list](./treelist) | `Caelrik\Ui\Components\TreeList` | – |
| [Task board](./taskboard) | `Caelrik\Ui\Components\TaskBoard` | SortableJS 1 |
| [Actions](./actions) | `Caelrik\Ui\Components\Action` | – |
| [Chart](./chart) | `Caelrik\Ui\Components\Chart` | Apache ECharts 6 |
| [Form and fields](./form) | `Caelrik\Ui\Components\Form`, `Form\Field` | Parsley.js, Inputmask |
| [Searchable selects and tags](./form#searchable-and-multiple-selects) | `Field::select()->searchable()`, `Field::tags()` | Tom Select 2 |
| [Form layout and wizard](./form#layout) | `Form\Section`, `Form::columns()`, `Form::wizard()` | – |
| [Repeater](./form#repeater) | `Form\Repeater` | – |
| [Rich text editor](./editor) | `Field::editor()` | Quill 2 |
| [File upload](./upload) | `Field::file()` | FilePond 4 |
| [Scheduler](./scheduler) | `Caelrik\Ui\Components\Scheduler` | FullCalendar 6 |
| [Admin layout](./admin-layout), navigation, breadcrumb, user menu | `AdminLayout`, `Navigation`, `Breadcrumb`, `UserMenu` | Bootstrap 5 (offcanvas) |
| [Menus and toolbar](./menus) | `MenuButton`, `SplitButton`, `Toolbar`, `ContextMenu` | – |
| [Accordion, card, splitter](./containers) | `Accordion`, `Card`, `Splitter` | Bootstrap 5 |
| [Tile layout](./tilelayout) | `TileLayout` | Bootstrap 5 |
| [Stats and dashboards](./stats) | `Stat`, `Stats` | – |
| [Badges, avatars, chips, tooltips, progress](./display) | `Badge`, `Avatar`, `Chip`, `Tooltip`, `Popover`, `Progress`, `Loader`, `Skeleton` | Bootstrap 5 |
| [Timeline](./timeline) | `Timeline` | – |
| [Carousel](./carousel) | `Carousel` | – |
| [Gauges and sparklines](./gauge) | `Gauge`, `Sparkline` | – |
| [Gantt chart](./gantt) | `Gantt` | – |
| [Map](./map) | `Map` | Leaflet 1.9 |
| [Org chart](./orgchart) | `OrgChart` | – |
| [Diagram](./diagram) | `Diagram` | – |
| [QR code and barcode](./qrcode) | `QrCode`, `Barcode` | – |
| [PDF viewer](./pdfviewer) | `PdfViewer` | PDF.js 6 |
| [Media player](./mediaplayer) | `MediaPlayer` | Plyr 3 |
| [Record view](./recordview) | `RecordView`, `RecordView\Entry` | – |
| [Modal](./modal) | `Caelrik\Ui\Components\Modal` | Bootstrap 5 |
| [Tabs](./tabs) | `Caelrik\Ui\Components\Tabs` | Bootstrap 5 |
| [Notification](./notification) | `Caelrik\Ui\Components\Notification` | Notyf 3 |
| [File manager](./file-manager) | `Caelrik\Ui\Components\FileManager` | elFinder 2.1 |
| [Theme builder](./theme-builder) | `Caelrik\Ui\Components\ThemeBuilder` | – |

## Grid

<Demo name="grid" :min-height="420" />

## List view

<Demo name="listview" :min-height="620" />

## Tree view

<Demo name="treeview" :min-height="380" />

## Tree list

<Demo name="treelist" :min-height="460" />

## Task board

<Demo name="taskboard" :min-height="520" />

## Chart

<Demo name="chart" :min-height="360" />

## Form

<Demo name="form" :min-height="560" />

The [Form page](./form) has a demo for each kind of field:

| Fields | Section |
|---|---|
| Text, e-mail, password, phone (with a mask), number, textarea, hidden | [Fields](./form#fields) |
| Date, time and date-time, date and time ranges | [Dates, times and ranges](./form#dates-times-and-ranges) |
| Searchable, multiple and remote selects | [Searchable and multiple selects](./form#searchable-and-multiple-selects) |
| Tags (free text and suggestions) | [Tags](./form#tags) |
| One-time code (OTP) | [One-time codes](./form#one-time-codes) |
| Key-value list | [Key-value lists](./form#key-value-lists) |
| Radio group, checkbox group, switch, range, color, star rating | [Choices, switches, sliders, colors and ratings](./form#choices-switches-sliders-colors-and-ratings) |
| Rich text, files | [Rich text editor](./editor), [File upload](./upload) |
| Sections, columns, a multi-step wizard, repeatable rows | [Layout](./form#layout), [Wizard](./form#wizard), [Repeater](./form#repeater) |

## Tabs

<Demo name="tabs" />

## Modal

<Demo name="modal" :min-height="520" />

## Notification

<Demo name="notification" :min-height="320" />

## Scheduler

<Demo name="scheduler" :min-height="640" />
