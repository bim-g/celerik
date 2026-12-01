# Components

Every component is a PHP class with a fluent API. It renders accessible Bootstrap 5.3 markup, and the JavaScript bundle enhances it on the client. The demos below are the real components, rendered by PHP when this site is built; the site's dark mode applies to them too.

The components are grouped by kind, as in the sidebar and in the plain PHP example's menu.

## Data

Records in tables, lists and trees.

| Component | PHP class | Library |
|---|---|---|
| [Grid](./grid) | `Caelrik\Ui\Components\Grid` | DataTables 3 |
| [List view](./listview) | `Caelrik\Ui\Components\ListView` | – |
| [Tree view](./treeview) | `Caelrik\Ui\Components\TreeView` | – |
| [Tree list](./treelist) | `Caelrik\Ui\Components\TreeList` | – |
| [Record view](./recordview) | `RecordView`, `RecordView\Entry` | – |

### Grid

<Demo name="grid" :min-height="420" />

### List view

<Demo name="listview" :min-height="620" />

### Tree view

<Demo name="treeview" :min-height="380" />

### Tree list

<Demo name="treelist" :min-height="460" />

## Charts

Numbers and structures, drawn.

| Component | PHP class | Library |
|---|---|---|
| [Chart](./chart) | `Caelrik\Ui\Components\Chart` | Apache ECharts 6 |
| [Stats and dashboards](./stats) | `Stat`, `Stats` | – |
| [Gauges and sparklines](./gauge) | `Gauge`, `Sparkline` | – |
| [Diagram](./diagram) | `Diagram` | – |
| [Org chart](./orgchart) | `OrgChart` | – |
| [Map](./map) | `Map` | Leaflet 1.9 |

### Chart

<Demo name="chart" :min-height="360" />

## Planning

Time, and work moving forward.

| Component | PHP class | Library |
|---|---|---|
| [Scheduler](./scheduler) | `Caelrik\Ui\Components\Scheduler` | FullCalendar 6 |
| [Gantt chart](./gantt) | `Gantt` | – |
| [Timeline](./timeline) | `Timeline` | – |
| [Task board](./taskboard) | `Caelrik\Ui\Components\TaskBoard` | SortableJS 1 |

### Scheduler

<Demo name="scheduler" :min-height="640" />

### Task board

<Demo name="taskboard" :min-height="520" />

## Forms

Every kind of field, and the forms around them.

| Component | PHP class | Library |
|---|---|---|
| [Form and fields](./form) | `Caelrik\Ui\Components\Form`, `Form\Field` | Parsley.js, Inputmask |
| [Searchable selects and tags](./form#searchable-and-multiple-selects) | `Field::select()->searchable()`, `Field::tags()` | Tom Select 2 |
| [Form layout and wizard](./form#layout) | `Form\Section`, `Form::columns()`, `Form::wizard()` | – |
| [Repeater](./form#repeater) | `Form\Repeater` | – |
| [File upload](./upload) | `Field::file()` | FilePond 4 |

### Form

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
| Signature | [Signatures](./form#signatures) |
| Files, and a picture edited before it is sent | [File upload](./upload), [Editing a picture](./upload#editing-a-picture) |
| Sections, columns, a multi-step wizard, repeatable rows | [Layout](./form#layout), [Wizard](./form#wizard), [Repeater](./form#repeater) |

## Editors

Rich content, written and uploaded.

| Component | PHP class | Library |
|---|---|---|
| [Rich text editor](./editor) | `Field::editor()` | Quill 2 |
| [Markdown](./form#markdown) | `Field::markdown()` | marked, DOMPurify |
| [Code](./form#code) | `Field::code()` | CodeMirror 6 |
| [Image editor](./upload#editing-a-picture) | `Field::file()->imageEditor()` | – |

## Documents

Files, PDFs, media and codes.

| Component | PHP class | Library |
|---|---|---|
| [File manager](./file-manager) | `Caelrik\Ui\Components\FileManager` | elFinder 2.1 |
| [PDF viewer](./pdfviewer) | `PdfViewer` | PDF.js 6 |
| [Media player](./mediaplayer) | `MediaPlayer` | Plyr 3 |
| [QR code and barcode](./qrcode) | `QrCode`, `Barcode` | – |

## Layout

How a page is arranged and moved through.

| Component | PHP class | Library |
|---|---|---|
| [Admin layout](./admin-layout), navigation, breadcrumb, user menu | `AdminLayout`, `Navigation`, `Breadcrumb`, `UserMenu` | Bootstrap 5 (offcanvas) |
| [Accordion, card, splitter](./containers) | `Accordion`, `Card`, `Splitter` | Bootstrap 5 |
| [Tile layout](./tilelayout) | `TileLayout` | Bootstrap 5 |
| [Tabs](./tabs) | `Caelrik\Ui\Components\Tabs` | Bootstrap 5 |
| [Menus and toolbar](./menus) | `MenuButton`, `SplitButton`, `Toolbar`, `ContextMenu` | – |
| [Actions](./actions) | `Caelrik\Ui\Components\Action` | – |
| [Carousel](./carousel) | `Carousel` | – |

### Tabs

<Demo name="tabs" />

## Feedback

What the page tells you.

| Component | PHP class | Library |
|---|---|---|
| [Modal](./modal) | `Caelrik\Ui\Components\Modal` | Bootstrap 5 |
| [Notification](./notification) | `Caelrik\Ui\Components\Notification` | Notyf 3 |
| [Badges, avatars, chips, tooltips, progress](./display) | `Badge`, `Avatar`, `Chip`, `Tooltip`, `Popover`, `Progress`, `Loader`, `Skeleton` | Bootstrap 5 |

### Modal

<Demo name="modal" :min-height="520" />

### Notification

<Demo name="notification" :min-height="320" />

## Theming

Your colors, fonts and corners, previewed on the components.

| Component | PHP class | Library |
|---|---|---|
| [Theme builder](./theme-builder) | `Caelrik\Ui\Components\ThemeBuilder` | – |
