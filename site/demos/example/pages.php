<?php

/**
 * The menu of the example app on the documentation site (site/public/example/, written by
 * site/demos/build.php): every demo, grouped by kind as in the documentation's sidebar, with
 * the title and icon of the plain PHP example's menu (examples/plain/pages.php).
 *
 * name of the demo (site/demos/<name>.php) => [title, icon, group, documentation page]
 *
 * @return array<string, array{string, string, string, string}>
 */

declare(strict_types=1);

return [
    // Data
    'grid' => ['Grid', 'table', 'Data', 'grid'],
    'grid-edit' => ['Grid: editing', 'pencil-square', 'Data', 'grid#inline-editing'],
    'grid-totals' => ['Grid: groups, totals', 'calculator', 'Data', 'grid#totals-and-groups'],
    'listview' => ['List view', 'card-list', 'Data', 'listview'],
    'treeview' => ['Tree view', 'diagram-2', 'Data', 'treeview'],
    'treelist' => ['Tree list', 'list-nested', 'Data', 'treelist'],
    'recordview' => ['Record view', 'person-vcard', 'Data', 'recordview'],
    // Charts
    'chart' => ['Chart', 'bar-chart-line', 'Charts', 'chart#data'],
    'chart-more' => ['Chart options', 'sliders', 'Charts', 'chart#more-chart-types'],
    'chart-gauge' => ['Live gauge', 'speedometer2', 'Charts', 'chart#gauges-and-live-data'],
    'stats' => ['Stats and tiles', 'graph-up-arrow', 'Charts', 'stats'],
    'gauge' => ['Gauges, sparklines', 'speedometer', 'Charts', 'gauge'],
    'diagram' => ['Diagram', 'bezier2', 'Charts', 'diagram'],
    'orgchart' => ['Org chart', 'diagram-3', 'Charts', 'orgchart'],
    'map' => ['Map', 'geo-alt', 'Charts', 'map'],
    // Planning
    'scheduler' => ['Calendar', 'calendar3', 'Planning', 'scheduler'],
    'gantt' => ['Gantt chart', 'bar-chart-steps', 'Planning', 'gantt'],
    'timeline' => ['Timeline', 'clock-history', 'Planning', 'timeline'],
    'taskboard' => ['Task board', 'kanban', 'Planning', 'taskboard'],
    // Forms
    'form' => ['Fields and validation', 'input-cursor-text', 'Forms', 'form#fields'],
    'form-choices' => ['Choices', 'ui-radios', 'Forms', 'form#choices-switches-sliders-colors-and-ratings'],
    'form-select' => ['Select and tags', 'menu-button-wide', 'Forms', 'form#searchable-and-multiple-selects'],
    'form-dates' => ['Dates and times', 'calendar-date', 'Forms', 'form#dates-times-and-ranges'],
    'form-layout' => ['Layout and sections', 'layout-split', 'Forms', 'form#layout'],
    'form-wizard' => ['Wizard', 'signpost-split', 'Forms', 'form#wizard'],
    'form-repeater' => ['Repeater', 'plus-square', 'Forms', 'form#repeater'],
    'form-key-value' => ['Key and value', 'braces', 'Forms', 'form#key-value-lists'],
    'form-otp' => ['One-time code', 'shield-lock', 'Forms', 'form#one-time-codes'],
    'form-signature' => ['Signature', 'vector-pen', 'Forms', 'form#signatures'],
    // Editors
    'editor' => ['Rich text', 'type', 'Editors', 'editor'],
    'form-markdown' => ['Markdown', 'markdown', 'Editors', 'form#markdown'],
    'form-code' => ['Code', 'code-slash', 'Editors', 'form#code'],
    'form-image' => ['Image editor', 'crop', 'Editors', 'upload#editing-a-picture'],
    // Documents
    'file-manager' => ['File manager', 'folder2-open', 'Documents', 'file-manager'],
    'pdfviewer' => ['PDF viewer', 'file-earmark-pdf', 'Documents', 'pdfviewer'],
    'mediaplayer' => ['Media player', 'play-btn', 'Documents', 'mediaplayer'],
    'qrcode' => ['QR codes, barcodes', 'qr-code', 'Documents', 'qrcode'],
    // Layout
    'admin-layout' => ['Admin layout', 'layout-sidebar', 'Layout', 'admin-layout'],
    'containers' => ['Accordion, card, splitter', 'layout-three-columns', 'Layout', 'containers'],
    'tilelayout' => ['Tile layout', 'grid-1x2', 'Layout', 'tilelayout'],
    'tabs' => ['Tabs', 'segmented-nav', 'Layout', 'tabs'],
    'menus' => ['Menus and toolbar', 'menu-down', 'Layout', 'menus'],
    'actions' => ['Actions', 'hand-index', 'Layout', 'actions'],
    'carousel' => ['Carousel', 'images', 'Layout', 'carousel'],
    // Feedback
    'modal' => ['Modal', 'window-stack', 'Feedback', 'modal'],
    'notification' => ['Notifications', 'bell', 'Feedback', 'notification'],
    'display' => ['Badges, tooltips, progress', 'tags', 'Feedback', 'display'],
    // Theming
    'theme-builder' => ['Theme builder', 'palette', 'Theming', 'theme-builder'],
];
