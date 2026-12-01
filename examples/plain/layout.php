<?php

/**
 * The example's admin layout, included by index.php: AdminLayout with a sidebar Navigation
 * (one entry per page, with its icon), a light and dark switch in the app bar, a UserMenu and
 * a Breadcrumb, around the page's content from pages/<file>.php.
 *
 * A page file returns ['lead' => string, 'content' => string|Stringable]: the sentence under
 * the title, and the page itself.
 */

declare(strict_types=1);

use Caelrik\Ui\Assets;
use Caelrik\Ui\Components\AdminLayout;
use Caelrik\Ui\Components\Breadcrumb;
use Caelrik\Ui\Components\Navigation;
use Caelrik\Ui\Components\UserMenu;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;

/** @var array<string, array{string, string, string, ?string}> $pages */
/** @var string|null $current */
/** @var string $mode */
/** @var string|null $customTheme */
/** @var Caelrik\Ui\Components\Notification $notification */

const GROUP_ICONS = ['Data' => 'database', 'Forms' => 'input-cursor-text'];

// The sidebar: the pages in order, the ones of a group under it (a group is built when added,
// so its pages are gathered first).
$groups = [];
foreach ($pages as $url => [$title, $icon, , $group]) {
    if ($group !== null) {
        $groups[$group][] = [$title, $url, $icon];
    }
}
$navigation = Navigation::make('main')->label('Main');
foreach ($pages as $url => [$title, $icon, , $group]) {
    if ($group === null) {
        $navigation->item($title, $url, icon: $icon);
    } elseif ($groups[$group][0][1] === $url) {
        $navigation->group($group, static function (Navigation $nav) use ($groups, $group): void {
            foreach ($groups[$group] as [$title, $url, $icon]) {
                $nav->item($title, $url, icon: $icon);
            }
        }, icon: GROUP_ICONS[$group]);
    }
}
$navigation->current($current);

// The page itself. Page files share this scope: the layout's own names start with "page".
if ($current === null) {
    [$pageTitle, $pageGroup] = ['Page not found', null];
    $page = [
        'lead' => 'There is no page at this address.',
        'content' => Html::raw('<p><a href="/">Back to the dashboard</a></p>'),
    ];
} else {
    [$pageTitle, , $pageFile, $pageGroup] = $pages[$current];
    $page = require __DIR__ . '/pages/' . $pageFile . '.php';
}

$breadcrumb = Breadcrumb::make()->item('Home', '/', icon: 'house');
if ($current !== '/') {
    if ($pageGroup !== null) {
        $breadcrumb->item($pageGroup);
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

$userMenu = UserMenu::make('account')->user('Ada Lovelace', 'Administrator')
    ->link('Theme builder', '/theme-builder', icon: 'palette');
if (isset($_SESSION['theme'])) {
    $userMenu = $customTheme === null
        ? $userMenu->link('Use the saved theme', $here . '?custom=1', icon: 'brush')
        : $userMenu->link('Use the default theme', $here . '?custom=0', icon: 'arrow-counterclockwise');
}
$userMenu = $userMenu->divider()
    ->link('Documentation', 'https://kivudesign.github.io/caelrik/', icon: 'book')
    ->link('Source on GitHub', 'https://github.com/kivudesign/caelrik', icon: 'github');

$layout = AdminLayout::make('app')
    ->brand('Caelrik UI', '/')
    ->navigation($navigation)
    ->appBar($modeSwitch)
    ->userMenu($userMenu)
    ->breadcrumb($breadcrumb)
    ->title($pageTitle)
    ->content(Html::raw(
        Html::tag('p', ['class' => 'example-lead'], Html::escape($page['lead'])) . Html::content($page['content']),
    ));

?>
<!doctype html>
<html lang="en" data-bs-theme="<?= $mode ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::escape($pageTitle) ?> — Caelrik UI example</title>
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
