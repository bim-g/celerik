<?php

/**
 * The example app of the documentation site, included by site/demos/build.php: every demo in
 * the plain PHP example's admin layout, as static pages (site/public/example/<name>.html), so
 * a demo opened from the documentation shows how the components fit in an application.
 *
 *   index.html     an overview, with a card for each group of the menu
 *   <name>.html    a demo in cards, under its title, with its documentation and its code
 *
 * The menu is example/pages.php; the look is examples/plain/example.css. The pages follow
 * ?mode=dark like the demos (demo-runtime.js keeps it on the links).
 *
 * @var string                                    $public   site/public
 * @var string                                    $root     the repository
 * @var array<string, list<mixed>>                $results  the components of each demo
 * @var Closure(string, string, string): string   $page     a demo page: title, body, extra head
 */

declare(strict_types=1);

use Caelrik\Ui\Components\AdminLayout;
use Caelrik\Ui\Components\Breadcrumb;
use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Components\Navigation;
use Caelrik\Ui\Components\UserMenu;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;
use Caelrik\Ui\Support\RawHtml;

/** @var array<string, array{string, string, string, string}> $examplePages */
$examplePages = require __DIR__ . '/pages.php';
$missing = array_diff(array_keys($results), array_keys($examplePages));
if ($missing !== []) {
    fwrite(STDERR, 'Add these demos to site/demos/example/pages.php: ' . implode(', ', $missing) . "\n");
    exit(1);
}

$exampleGroups = [
    'Data' => ['database', 'Records in tables, lists and trees.'],
    'Charts' => ['pie-chart', 'Numbers and structures, drawn.'],
    'Planning' => ['calendar-week', 'Time, and work moving forward.'],
    'Forms' => ['ui-checks', 'Every kind of field, and the forms around them.'],
    'Editors' => ['pencil', 'Rich content, written and uploaded.'],
    'Documents' => ['files', 'Files, PDFs, media and codes.'],
    'Layout' => ['columns-gap', 'How a page is arranged and moved through.'],
    'Feedback' => ['chat-square-text', 'What the page tells you.'],
    'Theming' => ['palette', 'Your colors, fonts and corners.'],
];
$repository = 'https://github.com/kivudesign/caelrik';

if (!is_dir($public . '/example')) {
    mkdir($public . '/example', 0755, true);
}
copy($root . '/examples/plain/example.css', $public . '/demo-assets/example.css');

// The page around a demo (null: the overview), as the plain PHP example's layout.php.
$exampleLayout = static function (
    ?string $current,
    string $title,
    string $lead,
    string $content,
) use (
    $examplePages,
    $exampleGroups,
    $repository,
): string {
    $navigation = Navigation::make('example-menu')->label('Main')->item('Overview', 'index.html', icon: 'speedometer2');
    foreach ($exampleGroups as $group => [$icon]) {
        $navigation->group($group, static function (Navigation $nav) use ($examplePages, $group): void {
            foreach ($examplePages as $name => [$itemTitle, $itemIcon, $itemGroup]) {
                if ($itemGroup === $group) {
                    $nav->item($itemTitle, $name . '.html', icon: $itemIcon);
                }
            }
        }, icon: $icon);
    }
    $navigation->current($current === null ? 'index.html' : $current . '.html');

    $breadcrumb = Breadcrumb::make()->item('Overview', 'index.html', icon: 'house');
    if ($current !== null) {
        $breadcrumb->item($examplePages[$current][2])->item($title);
    }

    // Light and dark mode: demo-runtime.js marks the current one.
    $modes = '';
    foreach (['light' => ['sun', 'Light mode'], 'dark' => ['moon-stars', 'Dark mode']] as $mode => [$icon, $label]) {
        $modes .= Html::tag('a', [
            'class' => 'btn btn-sm btn-outline-secondary',
            'href' => ($current ?? 'index') . '.html?mode=' . $mode,
            'data-example-mode' => $mode,
            'title' => $label,
        ], Icon::make($icon) . Html::tag('span', ['class' => 'visually-hidden'], $label));
    }

    return (string) AdminLayout::make('example')
        ->brand('Caelrik UI', 'index.html', logo: '../logo.svg')
        ->navigation($navigation)
        ->appBar(Html::raw(Html::tag('div', [
            'class' => 'btn-group',
            'role' => 'group',
            'aria-label' => 'Color mode',
        ], $modes)))
        ->userMenu(UserMenu::make('example-account')->user('Ada Lovelace', 'Administrator')
            ->link('Documentation', '../', icon: 'book')
            ->link('Source on GitHub', $repository, icon: 'github'))
        ->breadcrumb($breadcrumb)
        ->title($title)
        ->content(Html::raw(Html::tag('p', ['class' => 'example-lead'], $lead) . $content));
};

$exampleHead = '<link rel="stylesheet" href="../demo-assets/example.css">' . "\n";

// A page for each demo.
foreach ($results as $name => $components) {
    [$title, , $group, $docs] = $examplePages[$name];
    // A demo that lays its components out with HTML of its own is one piece, in one card.
    if (array_filter($components, static fn (mixed $item): bool => $item instanceof RawHtml) !== []) {
        $components = [Html::raw(implode('', array_map(Html::content(...), $components)))];
    }
    // The Admin layout demo is a whole page (it fills its window): in a frame, so the app's
    // own menu stays around it and leads back.
    if (count($components) === 1 && $components[0] instanceof AdminLayout) {
        $components = [Html::raw(Html::tag('iframe', [
            'class' => 'example-frame',
            'src' => '../demos/' . $name . '.html',
            'title' => $title . ' demo',
            'loading' => 'lazy',
        ], ''))];
    }
    $cards = '';
    foreach ($components as $index => $component) {
        $cards .= Card::make('example-' . $name . '-' . $index)->addClass('mb-4')->body($component);
    }
    $lead = Html::escape('The ' . strtolower($group) . ' demo of the documentation, in an application. '
        . 'Nothing is saved: there is no server.')
        . Html::tag(
            'span',
            ['class' => 'example-lead-links'],
            Html::tag('a', ['href' => '../components/' . $docs], Icon::make('book') . 'Documentation')
                . Html::tag('a', [
                    'href' => $repository . '/blob/main/site/demos/' . $name . '.php',
                ], Icon::make('code-slash') . Html::tag('code', [], 'site/demos/' . $name . '.php')),
        );
    file_put_contents(
        $public . '/example/' . $name . '.html',
        $page($title, $exampleLayout($name, $title, $lead, $cards), $exampleHead),
    );
}

// The overview: a card for each group, with a link to each of its pages.
$tiles = '';
foreach ($exampleGroups as $group => [$icon, $description]) {
    $links = '';
    foreach ($examplePages as $name => [$itemTitle, , $itemGroup]) {
        if ($itemGroup === $group) {
            $links .= Html::tag('li', [], Html::tag('a', ['href' => $name . '.html'], Html::escape($itemTitle)));
        }
    }
    $tiles .= Html::tag('div', ['class' => 'col'], (string) Card::make('tile-' . strtolower($group))
        ->addClass('h-100 example-tile')
        ->title($group, 2)
        ->body(Html::raw(
            Html::tag('span', ['class' => 'example-tile-icon'], (string) Icon::make($icon))
            . Html::tag('p', ['class' => 'card-text'], Html::escape($description))
            . Html::tag('ul', ['class' => 'example-tile-links list-unstyled mb-0'], $links),
        )));
}
$overviewLead = Html::escape('Every demo of the documentation in an admin application, as in the plain PHP '
    . 'example. These pages are static: to try the endpoints too (a grid loaded from the server, a calendar '
    . 'that saves, uploads), run the example: ')
    . Html::tag('a', ['href' => $repository . '/tree/main/examples/plain'], 'examples/plain') . '.';
file_put_contents($public . '/example/index.html', $page(
    'Overview',
    $exampleLayout(
        null,
        'Overview',
        $overviewLead,
        Html::tag('div', ['class' => 'row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3'], $tiles),
    ),
    $exampleHead,
));

echo 'Wrote ' . (count($results) + 1) . " pages to site/public/example\n";
