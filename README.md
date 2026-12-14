<img src="site/public/logo.svg" alt="" width="72" height="72">

# Caelrik UI

[![CI](https://github.com/kivudesign/caelrik/actions/workflows/ci.yml/badge.svg)](https://github.com/kivudesign/caelrik/actions/workflows/ci.yml)
[![Documentation](https://img.shields.io/badge/docs-kivudesign.github.io%2Fcaelrik-0a58ca)](https://kivudesign.github.io/caelrik/)

An open-source, Bootstrap-based UI component suite for PHP, inspired by Telerik UI. It works with plain PHP and has optional adapters for **Laravel 11+** and **Symfony 7**.

Components are written in PHP and render accessible, escaped HTML. A small JS bundle then enhances them with proven open-source libraries: DataTables, Apache ECharts, Parsley.js, Inputmask, FullCalendar, Quill, FilePond, Notyf and elFinder. Each library (and its stylesheet) is loaded only on pages that use it.

> **Status: Phase 5 (data) in progress.** Grid, Chart, Form (with uploads, a rich text editor, selects, tags, dates, ratings, one-time codes, key-value lists, signatures, Markdown, code, an image editor for uploads, repeaters and wizards), Scheduler, Modal, Tabs, Notification, File Manager and ThemeBuilder are available, accessible to WCAG 2.2 AA and documented. The [roadmap](ROADMAP.md) lists the components still to come, toward Telerik UI's breadth.

**Documentation: <https://kivudesign.github.io/caelrik/>**, with getting started guides for plain PHP, Laravel and Symfony, every component with a live demo, the theming and security guides, and the API reference.

## Quick look

```php
use Caelrik\Ui\Components\Grid;
use Caelrik\Ui\Adapters\Laravel\EloquentDataSource;

$grid = Grid::make('users')
    ->caption('Registered users')
    ->url('/users/data')                // server-side paging, sorting, search
    ->column('name')
    ->column('email', 'E-mail')
    ->export('copy', 'csv', 'print');

// In the /users/data controller, using the same Grid definition:
return response()->json($grid->respond(new EloquentDataSource(User::query()), $request->query()));
```

```blade
<x-caelrik-assets />
<x-caelrik :component="$grid" />
```

## Installation

```bash
composer require caelrik/ui
```

Load Bootstrap 5.3 (CSS, and `bootstrap.bundle.js` for Modal and Tabs) and jQuery 3.7 or 4, then the Caelrik bundle:

| Setup | Publish assets | Assets tag | Render |
|---|---|---|---|
| Laravel | `php artisan vendor:publish --tag=caelrik-assets` | `<x-caelrik-assets />` | `<x-caelrik :component="$grid" />` |
| Symfony | add `CaelrikUiBundle` to `config/bundles.php`, then `php bin/console assets:install` | `{{ caelrik_assets() }}` | `{{ caelrik(grid) }}` |
| Plain PHP | serve the package's `public/` folder | `<?= Assets::tags('/assets') ?>` | `<?= $grid ?>` |

Then check the setup: `php artisan caelrik:check`, `php bin/console caelrik:check` or `vendor/bin/caelrik-check` say what is missing (an extension, assets not published or left from an older version, CSRF settings) and how to fix it.

Releases include the built bundle (`public/`), so no Node.js is needed to install. To skip publishing the assets, load them from the jsDelivr CDN instead: `Assets::tags(Assets::cdnUrl())` (or `<x-caelrik-assets :base-url="Caelrik\Ui\Assets::cdnUrl()" />`). Projects with a JavaScript bundler can also install the bundle from npm: `npm install @caelrik/ui`, then `import '@caelrik/ui'` and `import '@caelrik/ui/caelrik.css'`.

## Components

Data grids, charts, forms (uploads, a rich text editor, selects, dates, wizards), a scheduler, a Gantt chart, a file manager, modals, tabs and notifications, and more: navigation, cards, dashboards, maps, diagrams.

Each one, with a live demo and its methods: **[Components](https://kivudesign.github.io/caelrik/components/)**.

## How it compares

|  | Caelrik UI | Telerik UI for PHP | Filament | React, Vue or Angular suites | Libraries wired by hand |
|---|---|---|---|---|---|
| **License** | MIT, free; no paid edition | Commercial | MIT, free | Mostly MIT; some advanced parts paid | Each its own |
| **Server** | Any PHP; Laravel and Symfony adapters | Any PHP | Laravel only | Any, through an API you write | Any |
| **You write** | PHP | PHP, which writes Kendo UI's JavaScript widgets | PHP, with Livewire | JavaScript or TypeScript | JavaScript, glue for each library |
| **Styling** | Bootstrap 5.3 | Kendo UI themes | Tailwind CSS | The suite's own | Each library's own |
| **Build step** | None | None | None to use; Vite for a custom theme | Required | Depends |
| **Without JavaScript** | Every component renders working HTML | Widgets need JavaScript | Needs JavaScript | Needs JavaScript, unless rendered on the server | Depends |
| **Made for** | PHP pages rendered on the server: admin, business screens, dashboards | Wide catalogue for business apps | Admin panels in Laravel | Single-page apps | One need at a time |
| **Maturity** | Before 1.0, one main maintainer | Years, with a company's support | Large community | Large communities | Varies |

As of December 2026; check each project for its current state.

### Advantages

- **One definition in PHP**: the component that renders a grid or a chart also answers its data requests (`respond()`).
- **No build step**: `composer require`, or the CDN; Node.js is not needed.
- **HTML first**: components render real HTML that works before the script runs, or without it.
- **Accessible and secure by default**: WCAG 2.2 AA with the WAI-ARIA patterns; text escaped unless you pass trusted HTML; CSRF tokens on requests; no inline script or style, so a strict CSP works.
- **Any PHP application**: plain PHP, Blade or Twig, with no framework required.
- **Proven libraries**, each loaded only on the pages that use it.
- **Yours to adapt**: every text through `labels()`, the look through Bootstrap's variables and the Theme builder.

### Limitations

- **Before 1.0**: a minor version can change the API; the [changelog](CHANGELOG.md) lists what to change.
- **One main maintainer**, so far. Contributions are welcome: see [CONTRIBUTING](CONTRIBUTING.md).
- **Bootstrap 5.3 only**: a Tailwind application would carry two styles.
- **jQuery on every page**, for now: only form validation and the File Manager need it ([#343](https://github.com/kivudesign/caelrik/issues/343)).
- **Many libraries to keep up to date**, two of them without recent releases: Parsley.js ([#342](https://github.com/kivudesign/caelrik/issues/342)) and Notyf ([#344](https://github.com/kivudesign/caelrik/issues/344)).
- **Not for single-page apps**: an interface written in React, Vue or Angular is better served by its framework's suite.
- **Breadth still growing**: the [roadmap](ROADMAP.md) lists the components to come; some are not yet as deep as a commercial suite's.

## Themes

Caelrik UI is **Bootstrap 5.3**, in light and dark mode (`<html data-bs-theme="dark">`): load `caelrik.css` after Bootstrap with `<x-caelrik-assets />`, `{{ caelrik_assets() }}` or `Assets::tags($url)`. Every component is checked for WCAG 2.2 AA contrast in both modes, automatically and in a browser with axe-core. (The Material and Tailwind looks of 0.1.x were removed in 0.2.0; see [THEMING.md](THEMING.md).)

To make your own, start from a look and change its design tokens (ten colors per mode, radius, font, shadow):

- the **ThemeBuilder** component edits them with a live preview of your components and a WCAG contrast report, and exports the stylesheet or the theme JSON;
- `Theme::preset('bootstrap')->color('light', 'primary', '#0b5394')->toCss()` does the same in PHP;
- `vendor/bin/caelrik-theme build theme.json public/css/acme.css` builds it in CI, and refuses a theme that fails a contrast check.

Load the result with `customTheme` (`<x-caelrik-assets custom-theme="/css/acme.css" />`). See [THEMING.md](THEMING.md); for changes tokens cannot make, override the CSS custom properties or the SCSS variables.

## Examples

- [`examples/plain`](examples/plain): no framework, with light and dark mode (`?mode=dark`) and the ThemeBuilder. Run `php -S localhost:8000 examples/plain/index.php`.
- [`examples/laravel`](examples/laravel): Eloquent grid, chart, validated form, scheduler, an article form with rich text and uploads, a tabs/modal/notifications page, and a file manager.
- [`examples/symfony`](examples/symfony): Doctrine grid, chart, validated form, scheduler, an article form with rich text and uploads, a tabs/modal/notifications page, and a file manager.

## Development

```bash
composer install && npm install
npm run build        # public/: the bundle is built, not committed (releases add it to their tag)
composer test        # PHPUnit
npm test             # Jest + axe-core (renders PHP fixtures first)
npm run test:a11y    # Playwright + axe-core in a real browser, light and dark (after npm run build)
composer lint        # PSR-12
npm run lint         # ESLint
```

The documentation site is built from `site/` (`npm run docs:dev`, `npm run docs:build`); its demos are rendered by PHP and its API reference is generated from the code.

See [CONTRIBUTING.md](CONTRIBUTING.md) and [TESTING.md](TESTING.md).

## Content Security Policy

Components emit no inline scripts, so a strict policy works. Pass a nonce to the assets tag (`<x-caelrik-assets nonce="..." />`, `caelrik_assets(null, nonce)` or `Assets::tags($url, $nonce)`). It is also printed as `<meta name="csp-nonce">`, which FullCalendar uses for the styles it injects.

Tested policy:

```text
default-src 'self'; script-src 'self' 'nonce-…'; style-src 'self' 'nonce-…';
img-src 'self' data:; font-src 'self' data:; connect-src 'self'
```

`font-src data:` is needed for the Scheduler's toolbar icons. Add your CDN to `script-src` and `style-src` if Bootstrap and jQuery come from one.

The File Manager also needs `style-src-attr 'unsafe-inline'`: elFinder builds its interface with inline `style` attributes. That directive allows style attributes only (they cannot run code); scripts and `<style>` elements still require the nonce.

## Accessibility

Components target WCAG 2.2 AA in light and dark mode, and respect reduced motion and Windows High Contrast. Every pull request runs axe-core in a real browser, plus keyboard, forced-colors and target-size tests. See [ACCESSIBILITY.md](ACCESSIBILITY.md) for the status of each component, the known limits of the bundled libraries and the manual test plan.

## Documentation Pack

| Document | Purpose |
|---|---|
| [Documentation site](https://kivudesign.github.io/caelrik/) | Guides, components with live demos, API reference (source in `site/`) |
| [ROADMAP.md](ROADMAP.md) | Phased delivery plan |
| [Components.md](Components.md) | Telerik → open-source component mapping, licenses, phases |
| [CONTRIBUTING.md](CONTRIBUTING.md) | How to contribute, project rules, adding a component |
| [TESTING.md](TESTING.md) | Test suites and how to run them |
| [ACCESSIBILITY.md](ACCESSIBILITY.md) | Conformance target, per-component status, manual test plan |
| [THEMING.md](THEMING.md) | Theme tokens, ThemeBuilder, `Theme` in PHP, the `caelrik-theme` command |
| [SECURITY.md](SECURITY.md) | Reporting vulnerabilities |
| [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) | Licenses of bundled libraries |
| [AI.md](AI.md) | Notes for AI-assisted development |
| [structure.md](structure.md) | Repository layout |

## License

- Core: [MIT](LICENSE.md).
- Bundled libraries keep their own licenses: see [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).
- Caelrik UI is, and will stay, free and open source: there are no paid or premium editions.

Telerik is a trademark of Progress Software Corporation. Caelrik UI is an independent project, not affiliated with or endorsed by Progress.
