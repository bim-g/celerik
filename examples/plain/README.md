# Plain PHP example

An admin application made only of Caelrik UI components, without any framework: a sidebar menu grouped by kind of component, a dashboard, and a page for every component and its options (50 pages).

```bash
composer install
npm install && npm run build
php -S localhost:8000 examples/plain/index.php
```

Open <http://localhost:8000>.

## Files

| File | What it does |
|---|---|
| `index.php` | The front controller: serves the bundle (`/assets/`), the stylesheet and the endpoints, then the page. |
| `pages.php` | The menu: every page, in its group, with its icon, its sentence and its documentation page. |
| `layout.php` | The admin layout around every page: `AdminLayout`, the sidebar `Navigation` (icons, groups), the light and dark switch, the `UserMenu` and the `Breadcrumb`. |
| `pages/*.php` | The example's own pages, with real endpoints: it returns the sentence under its title and its content, in `Card`s. |
| `../../site/demos/*.php` | The documentation's demos, shown by the other pages: the same code as on the documentation site, each component in a `Card`. Their requests (`/demo-api/…`) are answered with a message, and nothing is saved. |
| `example.css` | The example's own look (page background, cards, sidebar, dashboard tiles), on Bootstrap's CSS variables. |
| `people.php` | 250 sample people for the grid and the charts. |
| `calendar.php`, `diagram.php`, `article.php`, `contact.php`, `ui.php`, `files.php`, `theme-builder.php` | Each component's endpoints, and the component its page shows. |

## Pages

The menu groups the components by kind:

- **Data**: Grid (server-side, actions and selection, editing, groups and totals), List view, Tree view, Tree list, Record view.
- **Charts**: every chart type, chart options (themes, a funnel, zooming), stats and tiles, gauges and sparklines, diagram, org chart, map.
- **Planning**: Calendar, Gantt chart, Timeline, Task board.
- **Forms**: contact form, fields and validation, choices, select and tags, dates and times, layout and sections, wizard, repeater, key and value, one-time code, signature.
- **Editors**: editor and uploads, rich text, Markdown, code, image editor.
- **Documents**: File manager, PDF viewer, Media player, QR codes and barcodes.
- **Layout**: accordion, card and splitter, tile layout, tabs, menus and toolbar, actions, carousel.
- **Feedback**: modal (each kind of dialog, and a form checked by the server), notifications (a button for each kind), badges, tooltips and progress.
- **Theme builder**.

Each page links to its documentation and names the file its code is in.

The example's own pages have real endpoints:

- **Dashboard** (`/`): `Stats` with a sparkline, the chart of people per city, the calendar's events, and a card for each page.
- **Grid** (`/grid`): `/people.json` is the Grid endpoint. It accepts DataTables parameters and the simple format, for example `/people.json?page=2&per_page=5&sort=-name&search=paris`.
- **Chart types** (`/charts`): every chart type, the bar chart from the people of the grid.
- **Diagram** (`/diagram`): an editable leave request flow, then the documentation's diagrams. Its steps are kept in the session as rows (`examples/plain/diagram.php`). **Add a step**, **Change** (click a step, or its pencil in Steps as text) and **Delete** post forms to `/workflow/steps` and `/workflow/steps/{id}` (`_method` `PATCH` or `DELETE`, the CSRF token in `_token`); `newStep()` and `stepChange()` check them. Each change redirects back to `/diagram`, which draws the diagram again. A refused change answers the script with a 422 and its message, and a page sent without JavaScript with a notification. **Start again** brings the sample back.
- **Calendar** (`/calendar`): the Scheduler loads `/events.json?start=…&end=…` and posts changes as JSON to `/events/create`, `/events/update` and `/events/delete` with the `X-CSRF-TOKEN` header (see `calendar.php`). Events are kept in the session, in the server's time zone.
- **Contact form** (`/forms`): the form posts to `/contact`. Server-side errors are shown with Bootstrap feedback, and the CSRF token is checked with `hash_equals`.
- **Editor and uploads** (`/article`): the article form uploads files to `/upload/cover` and `/upload/attachments` (FilePond: POST returns an id, DELETE reverts). On submit, `/article` claims the ids, sanitizes the editor HTML with `EditorHtml::sanitize()`, and shows the result. Files are stored in the system temp directory, outside the web root.
- **File manager** (`/files`): elFinder on a folder in the system temp directory. The connector is `/files/connector`, and elFinder's assets are served from `vendor/studio-42/elfinder` under `/elfinder/`. This demo only authorizes requests from this computer.
- **Tabs** (`/tabs`): tabs with icons remember the selected tab in the URL hash.
- **Modal** (`/modal`): a button for each kind of dialog. The newsletter form lives in a Modal: on a validation error the page reopens the modal (`open()`); on success it redirects and shows a Notification from the session flash.
- **Theme builder** (`/theme-builder`): previews the contact form, the grid, the tabs and the chart (only from this computer). Save keeps the theme in the session; the user menu switches the example to it (`?custom=1`, `/custom-theme.css` is `Theme::toCss()`).

## Light and dark mode

The switch in the app bar adds `?mode=dark` or `?mode=light`; the choice is kept in the session for the next pages.

Bootstrap and jQuery come from a CDN here. Caelrik's own bundle is served from `public/` under `/assets/`.
