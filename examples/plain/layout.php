<?php

/**
 * The example's admin layout, included by index.php: AdminLayout with a sidebar Navigation
 * (the pages of pages.php, in groups, with their icons), a light and dark switch in the app
 * bar, a UserMenu and a Breadcrumb, around the page.
 *
 * A page file (pages/<file>.php) returns ['lead' => string, 'content' => string|Stringable]:
 * the sentence under the title, and the page itself. A page of demos shows each component a
 * documentation demo (site/demos/<name>.php) returns, in a Card.
 */

declare(strict_types=1);

use Caelrik\Ui\Assets;
use Caelrik\Ui\Components\AdminLayout;
use Caelrik\Ui\Components\Breadcrumb;
use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Components\Navigation;
use Caelrik\Ui\Components\UserMenu;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;
use Caelrik\Ui\Support\RawHtml;

/** @var array<string, array{title: string, icon: string, group: ?string, page?: string, demos?: list<string>, lead?: string, docs?: string}> $pages */
/** @var string|null $current */
/** @var string $mode */
/** @var string|null $customTheme */
/** @var Caelrik\Ui\Components\Notification $notification */

const GROUP_ICONS = [
    'Data' => 'database',
    'Charts' => 'pie-chart',
    'Planning' => 'calendar-week',
    'Forms' => 'ui-checks',
    'Editors' => 'pencil',
    'Documents' => 'files',
    'Layout' => 'columns-gap',
    'Feedback' => 'chat-square-text',
];
const DOCS = 'https://kivudesign.github.io/caelrik/components/';

// The components a documentation demo (site/demos/<name>.php) returns, as a list. The demo runs
// in a scope of its own, so its variables ($notification…) do not replace the layout's.
$pageDemoComponents = static function (string $name): array {
    $result = require dirname(__DIR__, 2) . '/site/demos/' . $name . '.php';

    return is_array($result) ? array_values($result) : [$result];
};

// The sidebar: the pages in order, the ones of a group under it (a group is built when added,
// so its pages are gathered first). The group of the current page starts open.
$groups = [];
foreach ($pages as $url => $entry) {
    if ($entry['group'] !== null) {
        $groups[$entry['group']][$url] = $entry;
    }
}
$navigation = Navigation::make('example-menu')->label('Main');
foreach ($pages as $url => $entry) {
    if ($entry['group'] === null) {
        $navigation->item($entry['title'], $url, icon: $entry['icon']);
    } elseif (array_key_first($groups[$entry['group']]) === $url) {
        $navigation->group($entry['group'], static function (Navigation $nav) use ($groups, $entry): void {
            foreach ($groups[$entry['group']] as $url => $item) {
                $nav->item($item['title'], $url, icon: $item['icon']);
            }
        }, icon: GROUP_ICONS[$entry['group']]);
    }
}
$navigation->current($current);

// The page itself: a page of this example, or demos of the documentation in cards. Page
// files share this scope: the layout's own names start with "page".
if ($current === null) {
    $pageEntry = ['title' => 'Page not found', 'group' => null];
    $page = [
        'lead' => 'There is no page at this address.',
        'content' => Html::raw('<p><a href="/">Back to the dashboard</a></p>'),
    ];
} elseif (isset($pages[$current]['page'])) {
    $pageEntry = $pages[$current];
    $page = require __DIR__ . '/pages/' . $pageEntry['page'] . '.php';
} else {
    $pageEntry = $pages[$current];
    $pageCards = '';
    foreach ($pageEntry['demos'] ?? [] as $pageDemo) {
        $pageResult = $pageDemoComponents($pageDemo);
        // A demo that lays its components out with HTML of its own (a row opened in one item,
        // closed in another) is one piece: it goes in one card.
        if (array_filter($pageResult, static fn (mixed $item): bool => $item instanceof RawHtml) !== []) {
            $pageResult = [Html::raw(implode('', array_map(Html::content(...), $pageResult)))];
        }
        foreach ($pageResult as $pageIndex => $pageComponent) {
            $pageCards .= Card::make('example-' . $pageDemo . '-' . $pageIndex)->addClass('mb-4')->body($pageComponent);
        }
    }
    $page = ['lead' => $pageEntry['lead'] ?? '', 'content' => Html::raw($pageCards)];
}
$pageTitle = $pageEntry['title'];

// Under the title: what the page shows, its documentation, and where its code is.
$pageLead = Html::escape($page['lead']);
if (isset($pageEntry['docs'])) {
    $pageSource = isset($pageEntry['demos'])
        ? 'site/demos/' . implode('.php, site/demos/', $pageEntry['demos']) . '.php'
        : 'examples/plain/pages/' . $pageEntry['page'] . '.php';
    $pageLead .= Html::tag(
        'span',
        ['class' => 'example-lead-links'],
        Html::tag('a', ['href' => DOCS . $pageEntry['docs']], Icon::make('book') . 'Documentation')
            . Html::tag('span', [], Icon::make('code-slash') . Html::tag('code', [], Html::escape($pageSource))),
    );
}

$breadcrumb = Breadcrumb::make()->item('Home', '/', icon: 'house');
if ($current !== '/') {
    if ($pageEntry['group'] !== null) {
        $breadcrumb->item($pageEntry['group']);
    }
    $breadcrumb->item($pageTitle);
}

// The app bar: light and dark mode, kept for the next pages (index.php).
$here = $current ?? '/';
$modes = '';
foreach (['light' => ['sun', 'Light mode'], 'dark' => ['moon-stars', 'Dark mode']] as $value => [$icon, $label]) {
    $modes .= Html::tag('a', [
        'class' => 'btn btn-sm ' . ($value === $mode ? 'btn-secondary' : 'btn-outline-secondary'),
        'href' => $here . '?mode=' . $value,
        'aria-current' => $value === $mode ? 'true' : null,
        'title' => $label,
    ], Icon::make($icon) . Html::tag('span', ['class' => 'visually-hidden'], $label));
}
$modeSwitch = Html::raw(Html::tag(
    'div',
    ['class' => 'btn-group', 'role' => 'group', 'aria-label' => 'Color mode'],
    $modes,
));

$userMenu = UserMenu::make('example-account')->user('Ada Lovelace', 'Administrator')
    ->link('Theme builder', '/theme-builder', icon: 'palette');
if (isset($_SESSION['theme'])) {
    $userMenu = $customTheme === null
        ? $userMenu->link('Use the saved theme', $here . '?custom=1', icon: 'brush')
        : $userMenu->link('Use the default theme', $here . '?custom=0', icon: 'arrow-counterclockwise');
}
$userMenu = $userMenu->divider()
    ->link('Documentation', 'https://kivudesign.github.io/caelrik/', icon: 'book')
    ->link('Source on GitHub', 'https://github.com/kivudesign/caelrik', icon: 'github');

$layout = AdminLayout::make('example')
    ->brand('Caelrik UI', '/', logo: '/logo.svg')
    ->navigation($navigation)
    ->appBar($modeSwitch)
    ->userMenu($userMenu)
    ->breadcrumb($breadcrumb)
    ->title($pageTitle)
    ->content(Html::raw(Html::tag('p', ['class' => 'example-lead'], $pageLead) . Html::content($page['content'])));

?>
<!doctype html>
<html lang="en" data-bs-theme="<?= $mode ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::escape($pageTitle) ?> — Caelrik UI example</title>
    <link rel="icon" href="/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jquery@4.0.0/dist/jquery.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <?= Assets::tags('/assets', customTheme: $customTheme) ?>
    <link rel="stylesheet" href="/example.css">
</head>
<body>
<?= $layout ?>
<?= $notification ?>
</body>
</html>
