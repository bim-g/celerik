<?php

/**
 * The example's pages, in the order of the menu, grouped by kind of component.
 *
 * A page is either:
 *   'page' => 'grid'           a page of this example (pages/grid.php), with real endpoints;
 *   'demos' => ['form-dates']  one or more demos of the documentation (site/demos/*.php), the
 *                              same code as on the documentation site. Their requests to
 *                              /demo-api/ are answered by index.php, and nothing is saved.
 *
 * 'lead' is the sentence under the title (a page's own file gives its own), 'docs' its page
 * on the documentation site, with the section's anchor when the page shows one of its parts.
 *
 * @return array<string, array{title: string, icon: string, group: ?string, page?: string, demos?: list<string>,
 *       lead?: string, docs?: string}>
 */

declare(strict_types=1);

return [
    '/' => ['title' => 'Dashboard', 'icon' => 'speedometer2', 'group' => null, 'page' => 'dashboard'],

    // Data: records in tables, lists and trees.
    '/grid' => [
        'title' => 'Grid', 'icon' => 'table', 'group' => 'Data', 'page' => 'grid',
        'docs' => 'grid#loading-rows-by-ajax',
    ],
    '/grid-actions' => [
        'title' => 'Grid: actions, selection', 'icon' => 'ui-checks-grid', 'group' => 'Data', 'demos' => ['grid'],
        'docs' => 'grid#row-actions',
        'lead' => 'Rows in the page: column filters, row actions that ask first, selected rows sent to a bulk action, '
            . 'and the columns menu.',
    ],
    '/grid-editing' => [
        'title' => 'Grid: editing', 'icon' => 'pencil-square', 'group' => 'Data', 'demos' => ['grid-edit'],
        'docs' => 'grid#inline-editing',
        'lead' => 'Cells edited in place, and new rows typed at the top of the grid, each sent to its endpoint.',
    ],
    '/grid-totals' => [
        'title' => 'Grid: groups, totals', 'icon' => 'calculator', 'group' => 'Data', 'demos' => ['grid-totals'],
        'docs' => 'grid#totals-and-groups',
        'lead' => 'Rows grouped by a column, with a total for each group and for the grid.',
    ],
    '/list-view' => [
        'title' => 'List view', 'icon' => 'card-list', 'group' => 'Data', 'demos' => ['listview'], 'docs' => 'listview',
        'lead' => 'Records as cards or rows, from a template: searched, sorted and paged like a grid.',
    ],
    '/tree-view' => [
        'title' => 'Tree view', 'icon' => 'diagram-2', 'group' => 'Data', 'demos' => ['treeview'], 'docs' => 'treeview',
        'lead' => 'Nested items that open and close, chosen with the arrow keys, with check boxes.',
    ],
    '/tree-list' => [
        'title' => 'Tree list', 'icon' => 'list-nested', 'group' => 'Data', 'demos' => ['treelist'],
        'docs' => 'treelist',
        'lead' => 'A table whose rows have children: a tree with columns, sorted and searched.',
    ],
    '/record-view' => [
        'title' => 'Record view', 'icon' => 'person-vcard', 'group' => 'Data', 'demos' => ['recordview'],
        'docs' => 'recordview',
        'lead' => 'One record, read only: its fields in sections, formatted by type.',
    ],

    // Charts and visuals: numbers and structures drawn.
    '/charts' => [
        'title' => 'Chart types', 'icon' => 'bar-chart-line', 'group' => 'Charts', 'page' => 'charts',
        'docs' => 'chart#data',
    ],
    '/charts-more' => [
        'title' => 'Chart options', 'icon' => 'sliders', 'group' => 'Charts', 'demos' => ['chart-more'],
        'docs' => 'chart#more-chart-types',
        'lead' => 'An ECharts theme for each mode, a chart type from its options (a funnel), and zooming with an '
            . 'average line on a long series.',
    ],
    '/stats' => [
        'title' => 'Stats and tiles', 'icon' => 'graph-up-arrow', 'group' => 'Charts', 'demos' => ['stats'],
        'docs' => 'stats',
        'lead' => 'Key figures with their trend and sparkline, and a dashboard of tiles you can move and resize.',
    ],
    '/gauges' => [
        'title' => 'Gauges, sparklines', 'icon' => 'speedometer', 'group' => 'Charts', 'page' => 'gauges',
        'docs' => 'gauge',
    ],
    '/diagram' => [
        'title' => 'Diagram', 'icon' => 'bezier2', 'group' => 'Charts', 'demos' => ['diagram'], 'docs' => 'diagram',
        'lead' => 'Flowcharts and sequence diagrams written as text (Mermaid), drawn in the browser.',
    ],
    '/org-chart' => [
        'title' => 'Org chart', 'icon' => 'diagram-3', 'group' => 'Charts', 'demos' => ['orgchart'],
        'docs' => 'orgchart',
        'lead' => 'People and who they report to, with branches that open and close.',
    ],
    '/map' => [
        'title' => 'Map', 'icon' => 'geo-alt', 'group' => 'Charts', 'demos' => ['map'], 'docs' => 'map',
        'lead' => 'Places on an OpenStreetMap map, each with its popup, and a list of them for screen readers.',
    ],

    // Planning: time, and work moving forward.
    '/calendar' => [
        'title' => 'Calendar', 'icon' => 'calendar3', 'group' => 'Planning', 'page' => 'calendar',
        'docs' => 'scheduler',
    ],
    '/gantt' => [
        'title' => 'Gantt chart', 'icon' => 'bar-chart-steps', 'group' => 'Planning', 'demos' => ['gantt'],
        'docs' => 'gantt',
        'lead' => 'Tasks on a timeline, with their progress, milestones and dependencies.',
    ],
    '/timeline' => [
        'title' => 'Timeline', 'icon' => 'clock-history', 'group' => 'Planning', 'demos' => ['timeline'],
        'docs' => 'timeline',
        'lead' => 'What happened, in order: an order\'s steps, a record\'s history.',
    ],
    '/task-board' => [
        'title' => 'Task board', 'icon' => 'kanban', 'group' => 'Planning', 'demos' => ['taskboard'],
        'docs' => 'taskboard',
        'lead' => 'Cards in columns, moved with the mouse or the keyboard; each move is sent to an endpoint.',
    ],

    // Forms: fields, and the forms around them.
    '/forms' => [
        'title' => 'Contact form', 'icon' => 'envelope', 'group' => 'Forms', 'page' => 'forms',
        'docs' => 'form#the-form',
    ],
    '/form-fields' => [
        'title' => 'Fields and validation', 'icon' => 'input-cursor-text', 'group' => 'Forms', 'demos' => ['form'],
        'docs' => 'form#fields',
        'lead' => 'Text, e-mail, phone with a mask, password, a list and a check box, with a summary of the errors.',
    ],
    '/form-choices' => [
        'title' => 'Choices', 'icon' => 'ui-radios', 'group' => 'Forms', 'demos' => ['form-choices'],
        'docs' => 'form#choices-switches-sliders-colors-and-ratings',
        'lead' => 'Radio buttons, check boxes, switches, a range and a rating.',
    ],
    '/form-select' => [
        'title' => 'Select and tags', 'icon' => 'menu-button-wide', 'group' => 'Forms', 'demos' => ['form-select'],
        'docs' => 'form#searchable-and-multiple-selects',
        'lead' => 'Lists you can search, choose several from, or type new tags in.',
    ],
    '/form-dates' => [
        'title' => 'Dates and times', 'icon' => 'calendar-date', 'group' => 'Forms', 'demos' => ['form-dates'],
        'docs' => 'form#dates-times-and-ranges',
        'lead' => 'Dates, times and ranges, with the browser\'s own pickers.',
    ],
    '/form-layout' => [
        'title' => 'Layout and sections', 'icon' => 'layout-split', 'group' => 'Forms', 'demos' => ['form-layout'],
        'docs' => 'form#layout',
        'lead' => 'Fields side by side in a grid, in sections, and fields shown only when another has a value.',
    ],
    '/form-wizard' => [
        'title' => 'Wizard', 'icon' => 'signpost-split', 'group' => 'Forms', 'demos' => ['form-wizard'],
        'docs' => 'form#wizard',
        'lead' => 'A long form in steps, each checked before the next.',
    ],
    '/form-repeater' => [
        'title' => 'Repeater', 'icon' => 'plus-square', 'group' => 'Forms', 'demos' => ['form-repeater'],
        'docs' => 'form#repeater',
        'lead' => 'A group of fields added, removed and reordered: an invoice\'s lines.',
    ],
    '/form-key-value' => [
        'title' => 'Key and value', 'icon' => 'braces', 'group' => 'Forms', 'demos' => ['form-key-value'],
        'docs' => 'form#key-value-lists',
        'lead' => 'Pairs typed as rows: headers, settings, labels.',
    ],
    '/form-otp' => [
        'title' => 'One-time code', 'icon' => 'shield-lock', 'group' => 'Forms', 'demos' => ['form-otp'],
        'docs' => 'form#one-time-codes',
        'lead' => 'A code typed or pasted in one box per digit.',
    ],
    '/form-signature' => [
        'title' => 'Signature', 'icon' => 'vector-pen', 'group' => 'Forms', 'demos' => ['form-signature'],
        'docs' => 'form#signatures',
        'lead' => 'A signature drawn with the mouse, a finger or a pen, sent as an image.',
    ],

    // Editors: rich content, written and uploaded.
    '/article' => [
        'title' => 'Editor and uploads', 'icon' => 'file-earmark-richtext', 'group' => 'Editors', 'page' => 'article',
        'docs' => 'editor',
    ],
    '/editor' => [
        'title' => 'Rich text', 'icon' => 'type', 'group' => 'Editors', 'demos' => ['editor'], 'docs' => 'editor',
        'lead' => 'Headings, lists, links and quotes, with a toolbar you choose. Sanitize its HTML on the server.',
    ],
    '/markdown' => [
        'title' => 'Markdown', 'icon' => 'markdown', 'group' => 'Editors', 'demos' => ['form-markdown'],
        'docs' => 'form#markdown',
        'lead' => 'Markdown with a preview beside it.',
    ],
    '/code' => [
        'title' => 'Code', 'icon' => 'code-slash', 'group' => 'Editors', 'demos' => ['form-code'],
        'docs' => 'form#code',
        'lead' => 'Code with its colors, line numbers and errors underlined.',
    ],
    '/image-editor' => [
        'title' => 'Image editor', 'icon' => 'crop', 'group' => 'Editors', 'demos' => ['form-image'],
        'docs' => 'upload#editing-a-picture',
        'lead' => 'A picture cropped, rotated and resized in the page before it is sent.',
    ],

    // Documents and media.
    '/files' => [
        'title' => 'File manager', 'icon' => 'folder2-open', 'group' => 'Documents', 'page' => 'files',
        'docs' => 'file-manager',
    ],
    '/pdf-viewer' => [
        'title' => 'PDF viewer', 'icon' => 'file-earmark-pdf', 'group' => 'Documents', 'demos' => ['pdfviewer'],
        'docs' => 'pdfviewer',
        'lead' => 'A PDF in the page: pages, zoom, search and download, with selectable text.',
    ],
    '/media-player' => [
        'title' => 'Media player', 'icon' => 'play-btn', 'group' => 'Documents', 'demos' => ['mediaplayer'],
        'docs' => 'mediaplayer',
        'lead' => 'Video and audio with captions, controlled from the keyboard.',
    ],
    '/codes' => [
        'title' => 'QR codes, barcodes', 'icon' => 'qr-code', 'group' => 'Documents', 'demos' => ['qrcode'],
        'docs' => 'qrcode',
        'lead' => 'QR codes for a link or a Wi-Fi network, and barcodes (EAN-13, Code 128), drawn in PHP as SVG.',
    ],

    // Layout and navigation: how a page is arranged and moved through.
    '/containers' => [
        'title' => 'Accordion, card, splitter', 'icon' => 'layout-three-columns', 'group' => 'Layout',
        'demos' => ['containers'], 'docs' => 'containers',
        'lead' => 'Sections that open and close, cards, and panes you resize.',
    ],
    '/tile-layout' => [
        'title' => 'Tile layout', 'icon' => 'grid-1x2', 'group' => 'Layout', 'demos' => ['tilelayout'],
        'docs' => 'tilelayout',
        'lead' => 'Tiles on a grid, moved and resized with the mouse or the keyboard, and remembered.',
    ],
    '/tabs' => [
        'title' => 'Tabs', 'icon' => 'segmented-nav', 'group' => 'Layout', 'demos' => ['tabs'], 'docs' => 'tabs',
        'lead' => 'Panels behind tabs, chosen with the arrow keys.',
    ],
    '/menus' => [
        'title' => 'Menus and toolbar', 'icon' => 'menu-down', 'group' => 'Layout', 'demos' => ['menus'],
        'docs' => 'menus',
        'lead' => 'A toolbar with a menu button and a split button, moved through with the arrow keys.',
    ],
    '/actions' => [
        'title' => 'Actions', 'icon' => 'hand-index', 'group' => 'Layout', 'demos' => ['actions'], 'docs' => 'actions',
        'lead' => 'Buttons that open a page, send a request after a confirmation, or open a form in a modal.',
    ],
    '/carousel' => [
        'title' => 'Carousel', 'icon' => 'images', 'group' => 'Layout', 'demos' => ['carousel'], 'docs' => 'carousel',
        'lead' => 'Slides with their controls, paused by the user, and still when motion is reduced.',
    ],

    // Feedback and overlays: what the page tells you.
    '/interface' => ['title' => 'Modal with a form', 'icon' => 'window-stack', 'group' => 'Feedback',
        'page' => 'interface',
        'docs' => 'modal'],
    '/modal' => [
        'title' => 'Modal', 'icon' => 'window', 'group' => 'Feedback', 'demos' => ['modal'], 'docs' => 'modal',
        'lead' => 'A dialog that keeps focus inside, closes with Escape and returns focus to its button.',
    ],
    '/notifications' => [
        'title' => 'Notifications', 'icon' => 'bell', 'group' => 'Feedback', 'demos' => ['notification'],
        'docs' => 'notification',
        'lead' => 'Messages read by screen readers; errors stay until they are dismissed.',
    ],
    '/display' => [
        'title' => 'Badges, tooltips, progress', 'icon' => 'tags', 'group' => 'Feedback', 'demos' => ['display'],
        'docs' => 'display',
        'lead' => 'Badges, avatars, chips, tooltips, a popover, progress bars and circles, a loader and a skeleton.',
    ],

    '/theme-builder' => [
        'title' => 'Theme builder', 'icon' => 'palette', 'group' => null, 'page' => 'theme-builder',
        'docs' => 'theme-builder',
    ],
];
