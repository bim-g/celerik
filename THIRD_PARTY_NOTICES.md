# Third-Party Notices

Caelrik UI is MIT licensed (see [LICENSE.md](LICENSE.md)). The built bundle in `public/` (included in every release, and in the `@caelrik/ui` npm package) includes the following libraries, each under its own license:

| Library | Version | License | Bundled in |
|---|---|---|---|
| [DataTables](https://datatables.net) (`datatables.net`, `datatables.net-bs5`) | 3.x | MIT | `chunks/grid-*.js`, `caelrik.css` |
| [DataTables Buttons](https://datatables.net/extensions/buttons/) (`datatables.net-buttons`, `-bs5`) | 4.x | MIT | `chunks/grid-*.js`, `caelrik.css` |
| [Apache ECharts](https://echarts.apache.org) (`echarts`: its core, the chart types and components Caelrik uses, and its themes) | 6.x | Apache-2.0 | `chunks/chart-*.js`, `chunks/chart-extras-*.js`, one chunk per theme (`chunks/vintage-*.js`…) |
| [ZRender](https://github.com/ecomfe/zrender) (ECharts dependency) | 6.x | BSD-3-Clause | `chunks/chart-*.js` |
| [tslib](https://github.com/microsoft/tslib) (ECharts dependency) | 2.x | 0BSD | `chunks/chart-*.js` |
| [Parsley.js](https://parsleyjs.org) | 2.9 | MIT | `chunks/form-*.js` |
| [Inputmask](https://github.com/RobinHerbots/Inputmask) | 5.x | MIT | `chunks/form-*.js` |
| [Tom Select](https://tom-select.js.org) (base build and its `remove_button` plugin) | 2.x | Apache-2.0 | `chunks/select-*.js`, `chunks/select-*.css` |
| [@orchidjs/sifter](https://github.com/orchidjs/sifter), [@orchidjs/unicode-variants](https://github.com/orchidjs/unicode-variants) (Tom Select dependencies) | 1.x | Apache-2.0 | `chunks/select-*.js` |
| [FullCalendar](https://fullcalendar.io) (`core`, `daygrid`, `timegrid`, `list`, `interaction`) | 6.x | MIT | `chunks/scheduler-*.js` |
| [Preact](https://preactjs.com) (FullCalendar dependency) | 10.x | MIT | `chunks/scheduler-*.js` |
| [FilePond](https://pqina.nl/filepond/) and its `file-validate-type`, `file-validate-size`, `image-preview` plugins | 4.x | MIT | `chunks/upload-*.js`, `chunks/upload-*.css` |
| [Quill](https://quilljs.com) | 2.x | BSD-3-Clause | `chunks/editor-*.js`, `chunks/editor-*.css` |
| [Parchment](https://github.com/slab/parchment) (Quill dependency) | 3.x | BSD-3-Clause | `chunks/editor-*.js` |
| [quill-delta](https://github.com/slab/delta), [eventemitter3](https://github.com/primus/eventemitter3), [lodash-es](https://lodash.com) (Quill dependencies) | – | MIT | `chunks/editor-*.js` |
| [SortableJS](https://sortablejs.github.io/Sortable/) | 1.15 | MIT | `chunks/taskboard-*.js` |
| [Notyf](https://carlosroso.com/notyf/) | 3.x | MIT | `chunks/notification-*.js`, `chunks/notification-*.css` |
| [Leaflet](https://leafletjs.com) | 1.9 | BSD-2-Clause | `chunks/map-*.js`, `chunks/map-*.css` (its images inlined) |
| [PDF.js](https://mozilla.github.io/pdf.js/) (`pdfjs-dist`: the library, its worker and the rules of its text layer) | 6.x | Apache-2.0 | `chunks/pdfviewer-*.js`, `chunks/pdf.worker.min-*.js`, `caelrik.css` |
| [Plyr](https://plyr.io) (its script, stylesheet and icons) | 3.8 | MIT | `chunks/mediaplayer-*.js`, `chunks/mediaplayer-*.css`, `chunks/plyr-*.svg` |
| [marked](https://marked.js.org) | 18.x | MIT | `chunks/form-markdown-*.js` |
| [DOMPurify](https://github.com/cure53/DOMPurify) | 3.x | Apache-2.0 (or MPL-2.0) | `chunks/form-markdown-*.js` |
| [CodeMirror](https://codemirror.net) (`codemirror`, `@codemirror/*`: view, state, language, commands, search, autocomplete, lint and the javascript, php, html, css, json, sql, python, markdown and xml languages) and [Lezer](https://lezer.codemirror.net) (`@lezer/*`), with `style-mod`, `w3c-keyname` and `crelt` | 6.x | MIT | `chunks/form-code-*.js` and the language chunks |
| [jQuery UI](https://jqueryui.com) (for elFinder: its script and the layout rules of its widgets, not its theme) | 1.14 | MIT | `chunks/filemanager-*.js`, `chunks/filemanager-*.css` |
| [Bootstrap Icons](https://icons.getbootstrap.com) (the File Manager's icons, as data URIs) | 1.13 | MIT | `chunks/filemanager-*.css` |

## Peer dependencies (not bundled, loaded by the application)

| Library | Version | License |
|---|---|---|
| [Bootstrap](https://getbootstrap.com) (CSS; `bootstrap.bundle.js` for Modal and Tabs) | 5.3 | MIT |
| [jQuery](https://jquery.com) | 3.7 or 4 | MIT |
| [elFinder](https://github.com/Studio-42/elFinder) (`studio-42/elfinder`, for the File Manager: connector, JS, CSS, images) | 2.1 | BSD-3-Clause |

## PHP dependencies (installed by Composer)

| Library | Version | License | Used for |
|---|---|---|---|
| [Bootstrap Icons](https://icons.getbootstrap.com) (`twbs/bootstrap-icons`) | 1.13 | MIT | Components' icons (`Icon`, `->icon()`): its SVG files, written inline into the HTML |

### Apache ECharts NOTICE

```
Apache ECharts
Copyright 2017-2026 The Apache Software Foundation

This product includes software developed at
The Apache Software Foundation (https://www.apache.org/).
```

The chunks that bundle ECharts and ZRender (`chunks/chart-*.js`, `chunks/chart-extras-*.js`) start with this notice and their licenses, kept by the build (`build/echarts-themes.mjs`).

Full license texts are in each package under `node_modules/<package>/LICENSE` after `npm install`. They must be kept with any redistribution of the files in `public/`.

Update this file whenever a library is added to the bundle. Only MIT, Apache 2.0, BSD or ISC libraries may be bundled (see [Components.md](Components.md#licensing-notes)).
