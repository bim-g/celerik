# Plain PHP example

An admin application made only of Caelrik UI components, without any framework: a sidebar menu, a dashboard, and a page for each component.

```bash
composer install
npm install && npm run build
php -S localhost:8000 examples/plain/index.php
```

Open <http://localhost:8000>.

## Files

| File | What it does |
|---|---|
| `index.php` | The front controller: serves the bundle (`/assets/`), the stylesheet and the endpoints, then the page. Its `$pages` list is the menu. |
| `layout.php` | The admin layout around every page: `AdminLayout`, the sidebar `Navigation` (icons, groups), the light and dark switch, the `UserMenu` and the `Breadcrumb`. |
| `pages/*.php` | One page each: it returns the sentence under its title and its content, in `Card`s. |
| `example.css` | The example's own look (page background, cards, sidebar, dashboard tiles), on Bootstrap's CSS variables. |
| `people.php` | 250 sample people for the grid and the charts. |
| `calendar.php`, `article.php`, `contact.php`, `ui.php`, `files.php`, `theme-builder.php` | Each component's endpoints, and the component its page shows. |

## Pages

- **Dashboard** (`/`): `Stats` with a sparkline, the chart of people per city, the calendar's events, and a card for each page.
- **Grid** (`/grid`): `/people.json` is the Grid endpoint. It accepts DataTables parameters and the simple format, for example `/people.json?page=2&per_page=5&sort=-name&search=paris`.
- **Charts** (`/charts`): a line, a doughnut and a bar chart.
- **Calendar** (`/calendar`): the Scheduler loads `/events.json?start=…&end=…` and posts changes as JSON to `/events/create`, `/events/update` and `/events/delete` with the `X-CSRF-TOKEN` header (see `calendar.php`). Events are kept in the session, in the server's time zone.
- **Contact form** (`/forms`): the form posts to `/contact`. Server-side errors are shown with Bootstrap feedback, and the CSRF token is checked with `hash_equals`.
- **Editor and uploads** (`/article`): the article form uploads files to `/upload/cover` and `/upload/attachments` (FilePond: POST returns an id, DELETE reverts). On submit, `/article` claims the ids, sanitizes the editor HTML with `EditorHtml::sanitize()`, and shows the result. Files are stored in the system temp directory, outside the web root.
- **File manager** (`/files`): elFinder on a folder in the system temp directory. The connector is `/files/connector`, and elFinder's assets are served from `vendor/studio-42/elfinder` under `/elfinder/`. This demo only authorizes requests from this computer.
- **Tabs and modals** (`/interface`): the tabs remember the selected tab in the URL hash. The newsletter form lives in a Modal: on a validation error the page reopens the modal (`open()`); on success it redirects and shows a Notification from the session flash.
- **Theme builder** (`/theme-builder`): previews the contact form, the grid, the tabs and the chart (only from this computer). Save keeps the theme in the session; the user menu switches the example to it (`?custom=1`, `/custom-theme.css` is `Theme::toCss()`).

## Light and dark mode

The switch in the app bar adds `?mode=dark` or `?mode=light`; the choice is kept in the session for the next pages.

Bootstrap and jQuery come from a CDN here. Caelrik's own bundle is served from `public/` under `/assets/`.
